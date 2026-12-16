<?php

namespace App\Console\Commands;

use App\Models\NotificationJob;
use App\Services\Messaging\MessageSenderFactory;
use App\Support\Crypto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoi des notifications en file d'attente.
 *
 * Seul le canal e-mail est pris en charge par défaut. Les canaux SMS et
 * WhatsApp restent en échec explicite tant qu'aucun fournisseur n'est
 * configuré : aucun envoi n'est simulé.
 */
class SendNotifications extends Command
{
    protected $signature = 'coris:send-notifications {--limit=50 : Nombre maximal de messages traités}';

    protected $description = 'Envoie les notifications e-mail en attente et journalise les échecs.';

    private const MAX_ATTEMPTS = 5;

    public function handle(MessageSenderFactory $senders): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));

        $jobs = NotificationJob::query()
            ->where('status', 'queued')
            ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($jobs->isEmpty()) {
            $this->info('Aucune notification à envoyer.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;
        $retried = 0;

        foreach ($jobs as $job) {
            $job->attempts = (int) $job->attempts + 1;

            try {
                $destination = Crypto::decrypt((string) $job->destination_ciphertext);

                if ($job->channel === 'email') {
                    if (filter_var($destination, FILTER_VALIDATE_EMAIL) === false) {
                        throw new \RuntimeException('invalid_destination');
                    }

                    Mail::raw(
                        $this->body($job),
                        fn ($message) => $message
                            ->to($destination)
                            ->subject($this->subject($job)),
                    );
                } elseif (in_array($job->channel, ['sms', 'whatsapp'], true)) {
                    if (preg_match('/^\+[1-9][0-9]{6,14}$/', $destination) !== 1) {
                        throw new \RuntimeException('invalid_destination');
                    }

                    $sender = $senders->make((string) $job->channel);

                    if ($sender === null) {
                        throw new \RuntimeException('channel_not_configured');
                    }

                    $sender->send($destination, $this->body($job), $this->subject($job));
                } else {
                    throw new \RuntimeException('channel_not_configured');
                }

                $job->forceFill([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'last_error' => null,
                    'next_attempt_at' => null,
                ])->save();

                $sent++;
            } catch (Throwable $error) {
                $job->last_error = mb_substr($error->getMessage(), 0, 500);

                if ($job->attempts >= self::MAX_ATTEMPTS) {
                    $job->status = 'failed';
                    $job->next_attempt_at = null;
                    $failed++;
                } else {
                    $job->next_attempt_at = now()->addMinutes(15);
                    $retried++;
                }

                $job->save();
            }
        }

        $this->info("Envoyées : {$sent} · reprogrammées : {$retried} · échouées : {$failed}");

        return self::SUCCESS;
    }

    private function subject(NotificationJob $job): string
    {
        return match ($job->template_key) {
            'deposit.confirmed' => 'Votre dépôt a été confirmé',
            'deposit.initiated' => 'Votre demande de dépôt a été enregistrée',
            'kyc.approved' => 'Votre vérification d’identité a été approuvée',
            'kyc.rejected' => 'Votre vérification d’identité a été rejetée',
            'withdrawal.booked' => 'Votre demande de retrait a été enregistrée',
            'withdrawal.rejected' => 'Votre demande de retrait a été refusée',
            'order.submitted' => 'Votre ordre a été transmis',
            'order.executed' => 'Votre ordre a été exécuté',
            'order.cancelled' => 'Votre ordre a été annulé',
            default => 'CORIS BOURSE — information',
        };
    }

    private function body(NotificationJob $job): string
    {
        $payload = (array) $job->payload;
        $reference = (string) ($payload['public_reference'] ?? '');
        $amount = isset($payload['amount_xof'])
            ? number_format((int) $payload['amount_xof'], 0, ',', ' ').' XOF'
            : null;

        $lines = match ($job->template_key) {
            'deposit.confirmed' => [
                'Votre dépôt a été confirmé par le prestataire de paiement.',
                $amount !== null ? 'Montant : '.$amount.'.' : null,
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'deposit.initiated' => [
                'Votre demande de dépôt a été enregistrée.',
                'Elle ne sera confirmée qu’après vérification auprès du prestataire.',
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'kyc.approved' => [
                'Votre dossier d’identité a été approuvé. Votre compte est actif.',
            ],
            'kyc.rejected' => [
                'Votre dossier d’identité a été rejeté.',
                isset($payload['reason']) ? 'Motif : '.$payload['reason'] : null,
                'Une nouvelle soumission exige un nouveau dépôt d’activation confirmé.',
            ],
            'withdrawal.booked' => [
                'Votre demande de retrait a été enregistrée pour examen.',
                'Aucun débit ni paiement n’a encore été exécuté.',
                $amount !== null ? 'Montant : '.$amount.'.' : null,
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'withdrawal.rejected' => [
                'Votre demande de retrait a été refusée.',
                isset($payload['reason']) ? 'Motif : '.$payload['reason'] : null,
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'order.submitted' => [
                'Votre ordre a été enregistré.',
                'Aucun prix d’exécution n’est garanti avant confirmation du partenaire.',
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'order.executed' => [
                'Votre ordre a été exécuté par notre partenaire de négociation.',
                isset($payload['quantity']) ? 'Quantité : '.$payload['quantity'].'.' : null,
                isset($payload['price_xof'])
                    ? 'Prix : '.number_format((int) $payload['price_xof'], 0, ',', ' ').' XOF.'
                    : null,
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            'order.cancelled' => [
                'Votre ordre a été annulé.',
                isset($payload['reason']) ? 'Motif : '.$payload['reason'] : null,
                $reference !== '' ? 'Référence : '.$reference.'.' : null,
            ],
            default => ['Vous avez une nouvelle information sur votre espace CORIS BOURSE.'],
        };

        $lines = array_values(array_filter($lines, fn ($line) => $line !== null && $line !== ''));

        return implode("\n\n", $lines)."\n\n— CORIS BOURSE";
    }
}
