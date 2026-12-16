<?php

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Services\Saspay\SaspayClient;
use App\Support\Crypto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KycService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly LedgerService $ledger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Dépôt d'activation Saspay confirmé, vérifié, au bon montant et encore
     * non rattaché à un dossier KYC.
     */
    public function eligibleActivationDeposit(User $user): ?Deposit
    {
        return Deposit::query()
            ->where('user_id', $user->id)
            ->where('provider', SaspayClient::PROVIDER)
            ->where('purpose', 'activation')
            ->where('status', 'confirmed')
            ->where('amount_xof', SettingsService::ACTIVATION_DEPOSIT_XOF)
            ->where('currency', 'XOF')
            ->whereNotNull('provider_verified_at')
            ->whereColumn('activation_required_xof', 'amount_xof')
            ->whereDoesntHave('kycSubmission')
            ->latest('id')
            ->first();
    }

    /**
     * @param  array{legal_full_name: string, date_of_birth: string, country_code: string, document_type: string, document_number: string}  $fields
     */
    public function submit(User $user, array $fields, UploadedFile $document): KycSubmission
    {
        if (! in_array($user->status?->value, ['activation_pending', 'active'], true)) {
            throw new KycServiceException('activation_deposit_required', 409, 'Le dépôt d’activation doit être confirmé avant la soumission du KYC.');
        }

        $activation = $this->eligibleActivationDeposit($user);

        if (! $activation) {
            throw new KycServiceException('activation_deposit_not_confirmed', 409, 'Aucun dépôt Saspay confirmé et non utilisé pour un dossier KYC n’a été trouvé.');
        }

        $mime = (string) $document->getMimeType();
        $allowed = (array) config('coris.kyc.allowed_mimes');
        $maxBytes = (int) config('coris.kyc.max_bytes', 10 * 1024 * 1024);

        if ($document->getSize() < 1 || $document->getSize() > $maxBytes) {
            throw new KycServiceException('invalid_kyc_file', 422, 'Choisis un document de 10 Mo maximum.');
        }

        if (! in_array($mime, $allowed, true)) {
            throw new KycServiceException('unsupported_kyc_file', 415, 'Formats autorisés : PDF, JPG ou PNG.');
        }

        $bytes = (string) file_get_contents($document->getRealPath());

        if ($bytes === '') {
            throw new KycServiceException('empty_kyc_file', 422, 'Le document ne peut pas être lu.');
        }

        $disk = Storage::disk((string) config('coris.kyc.disk', 'kyc'));
        $path = 'kyc/'.Str::uuid().'.bin';
        $disk->put($path, Crypto::encrypt($bytes));

        try {
            return DB::transaction(function () use ($user, $fields, $activation, $mime, $bytes, $path) {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $last = KycSubmission::query()
                    ->where('user_id', $lockedUser->id)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (! in_array($lockedUser->status?->value, ['activation_pending', 'active'], true)
                    || ($last && in_array($last->status, [KycStatus::Submitted, KycStatus::Approved], true))) {
                    throw new KycServiceException('kyc_state_changed', 409, 'Le dossier ne peut pas être soumis dans cet état.');
                }

                $lockedDeposit = Deposit::query()
                    ->whereKey($activation->id)
                    ->where('user_id', $lockedUser->id)
                    ->where('provider', SaspayClient::PROVIDER)
                    ->where('purpose', 'activation')
                    ->where('status', 'confirmed')
                    ->where('amount_xof', SettingsService::ACTIVATION_DEPOSIT_XOF)
                    ->where('currency', 'XOF')
                    ->whereNotNull('provider_verified_at')
                    ->whereColumn('activation_required_xof', 'amount_xof')
                    ->whereDoesntHave('kycSubmission')
                    ->lockForUpdate()
                    ->first();

                if (! $lockedDeposit) {
                    throw new KycServiceException('activation_deposit_already_used', 409, 'Ce dépôt a déjà été associé à un dossier KYC. Un nouveau dépôt confirmé est requis.');
                }

                $submission = KycSubmission::query()->create([
                    'user_id' => $lockedUser->id,
                    'activation_deposit_id' => $lockedDeposit->id,
                    'legal_full_name' => $fields['legal_full_name'],
                    'date_of_birth' => $fields['date_of_birth'],
                    'country_code' => $fields['country_code'],
                    'document_type' => $fields['document_type'],
                    'document_number_ciphertext' => Crypto::encrypt($fields['document_number']),
                    'document_last4' => substr($fields['document_number'], -4),
                    'document_mime' => $mime,
                    'private_document_path' => $path,
                    'document_sha256' => hash('sha256', $bytes),
                    'status' => KycStatus::Submitted,
                    'submitted_at' => now(),
                ]);

                $lockedUser->forceFill(['status' => 'kyc_submitted'])->save();

                $this->audit->record(
                    'kyc.submitted',
                    'kyc_submission',
                    $submission->id,
                    null,
                    ['status' => 'submitted', 'document_mime' => $mime],
                    $lockedUser->id,
                    Role::Investor->value,
                );

                return $submission;
            });
        } catch (\Throwable $error) {
            $disk->delete($path);

            throw $error;
        }
    }

    public function decide(User $actor, int $submissionId, string $decision, string $reason): void
    {
        DB::transaction(function () use ($actor, $submissionId, $decision, $reason) {
            $submission = KycSubmission::query()
                ->with('user')
                ->whereKey($submissionId)
                ->lockForUpdate()
                ->first();

            if (! $submission || $submission->status !== KycStatus::Submitted) {
                throw new KycServiceException('kyc_not_pending', 409, 'Ce dossier n’est plus en attente de décision.');
            }

            if ($submission->user->status?->value !== 'kyc_submitted') {
                throw new KycServiceException('activation_order_not_satisfied', 409, 'Le dépôt d’activation confirmé doit précéder l’approbation KYC.');
            }

            $verifiedDeposit = null;

            if ($decision === 'approve') {
                $verifiedDeposit = Deposit::query()
                    ->whereKey($submission->activation_deposit_id)
                    ->where('user_id', $submission->user_id)
                    ->where('provider', SaspayClient::PROVIDER)
                    ->where('purpose', 'activation')
                    ->where('status', 'confirmed')
                    ->where('amount_xof', SettingsService::ACTIVATION_DEPOSIT_XOF)
                    ->where('currency', 'XOF')
                    ->whereNotNull('provider_verified_at')
                    ->whereColumn('activation_required_xof', 'amount_xof')
                    ->lockForUpdate()
                    ->first();

                if (! $verifiedDeposit) {
                    throw new KycServiceException('activation_order_not_satisfied', 409, 'Le dépôt d’activation doit être confirmé et non remboursé pour approuver le dossier KYC.');
                }
            }

            $newStatus = $decision === 'approve' ? KycStatus::Approved : KycStatus::Rejected;

            $submission->forceFill([
                'status' => $newStatus,
                'rejection_reason' => $decision === 'reject' ? $reason : null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            if ($decision === 'approve') {
                $submission->user->forceFill(['status' => 'active'])->save();

                $account = Account::query()->where('user_id', $submission->user_id)->first();

                Account::query()->updateOrCreate(
                    ['user_id' => $submission->user_id],
                    ['status' => 'active', 'activated_at' => $account?->activated_at ?? now()],
                );
            } else {
                // Un compte déjà validé par son dépôt d'activation reste actif :
                // le refus KYC ne remet pas en cause l'ouverture de l'espace.
                $account = Account::query()->where('user_id', $submission->user_id)->first();
                $fallback = $account?->activated_at !== null ? 'active' : 'activation_pending';

                $submission->user->forceFill(['status' => $fallback])->save();
            }

            $this->audit->record(
                'kyc.'.$decision,
                'kyc_submission',
                $submission->id,
                ['status' => 'submitted'],
                ['status' => $newStatus->value, 'reason' => $decision === 'reject' ? $reason : null],
                $actor->id,
                $actor->role?->value,
            );

            if ($verifiedDeposit) {
                $this->recognizeActivationRevenue($verifiedDeposit, $actor);
            }

            $this->notifications->queue($submission->user, 'kyc.'.$decision, [
                'status' => $newStatus->value,
                'reason' => $decision === 'reject' ? $reason : null,
            ]);
        });
    }

    /**
     * Le dépôt confirmé devient une recette du gérant : débit de la créance
     * fournisseur, crédit de la recette. Aucun crédit au portefeuille client.
     */
    private function recognizeActivationRevenue(Deposit $deposit, User $actor): void
    {
        $idempotencyKey = hash('sha256', 'coris:activation_deposit_revenue:v1:'.$deposit->id);

        // La recette est normalement déjà reconnue dès la confirmation
        // fournisseur. Ce repli couvre les dossiers historiques et reste
        // strictement idempotent.
        if (LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            return;
        }

        $this->ledger->post(
            lines: [
                [
                    'account' => 'provider_receivable_xof',
                    'debit' => (int) $deposit->amount_xof,
                    'description' => 'Créance fournisseur du dépôt confirmé',
                ],
                [
                    'account' => 'manager_activation_revenue_xof',
                    'credit' => (int) $deposit->amount_xof,
                    'description' => 'Recette gérant; aucun crédit au portefeuille client',
                ],
            ],
            description: 'Recette du dépôt d’activation après approbation KYC',
            sourceType: 'activation_deposit_revenue',
            sourceId: $deposit->id,
            actor: $actor,
            currency: 'XOF',
            idempotencyKey: $idempotencyKey,
        );

        $this->audit->record(
            'finance.activation_revenue.recognized',
            'deposit',
            $deposit->public_reference,
            null,
            [
                'amount_xof' => (int) $deposit->amount_xof,
                'currency' => 'XOF',
                'client_wallet_credited' => false,
            ],
            $actor->id,
            $actor->role?->value,
        );
    }

    /**
     * @return array{bytes: string, mime: string, filename: string}
     */
    public function document(User $actor, int $submissionId): array
    {
        $submission = KycSubmission::query()->whereKey($submissionId)->first();

        if (! $submission) {
            throw new KycServiceException('document_not_found', 404, 'Document introuvable.');
        }

        try {
            $encrypted = Storage::disk((string) config('coris.kyc.disk', 'kyc'))
                ->get((string) $submission->private_document_path);
        } catch (\Throwable) {
            throw new KycServiceException('document_unavailable', 503, 'Le document protégé ne peut pas être ouvert.');
        }

        if (! is_string($encrypted) || $encrypted === '') {
            throw new KycServiceException('document_unavailable', 503, 'Le document protégé ne peut pas être ouvert.');
        }

        $bytes = Crypto::decrypt($encrypted);

        if ($bytes === '' || ! hash_equals((string) $submission->document_sha256, hash('sha256', $bytes))) {
            throw new KycServiceException('document_unavailable', 503, 'Le document protégé ne peut pas être ouvert.');
        }

        $this->audit->record(
            'kyc.document_viewed',
            'kyc_submission',
            $submission->id,
            null,
            ['user_id' => (int) $submission->user_id],
            $actor->id,
            $actor->role?->value,
        );

        return [
            'bytes' => $bytes,
            'mime' => (string) $submission->document_mime,
            'filename' => 'document-kyc-'.$submission->id,
        ];
    }
}
