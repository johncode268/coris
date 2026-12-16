<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Deposit;
use App\Models\Fill;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * Import des données de l'application historique.
 *
 * Lecture seule par défaut ; `--confirm` est obligatoire pour écrire et doit
 * citer la sauvegarde réalisée. Un statut inconnu n'est jamais converti : la
 * ligne est signalée puis ignorée. Chaque ligne est idempotente grâce à
 * `legacy_id` ou à une clé naturelle déjà unique (e-mail, référence).
 */
class ImportLegacy extends Command
{
    protected $signature = 'coris:import-legacy
        {--source= : Dossier contenant users.csv, accounts.csv, deposits.csv, withdrawals.csv, orders.csv, fills.csv}
        {--confirm= : Sauvegarde réalisée (obligatoire pour écrire)}
        {--report= : Chemin du rapport JSON (sinon storage/app/legacy-reports/)}';

    protected $description = 'Importe les données historiques (lecture seule par défaut).';

    /** @var array<string, array<string, string>> */
    private const STATUS_MAPS = [
        'users' => [
            'created' => 'created',
            'pending' => 'contact_verified',
            'email_pending' => 'contact_verified',
            'otp_pending' => 'contact_verified',
            'active' => 'active',
            'approved' => 'active',
            'verified' => 'active',
            'kyc_pending' => 'kyc_submitted',
            'under_review' => 'kyc_submitted',
            'activation_required' => 'activation_pending',
            'awaiting_activation' => 'activation_pending',
            'suspended' => 'suspended',
            'blocked' => 'suspended',
            'disabled' => 'suspended',
        ],
        'deposits' => [
            'pending' => 'pending',
            'processing' => 'pending',
            'initiated' => 'pending',
            'success' => 'confirmed',
            'paid' => 'confirmed',
            'completed' => 'confirmed',
            'confirmed' => 'confirmed',
            'failed' => 'failed',
            'error' => 'failed',
            'cancelled' => 'cancelled',
            'expired' => 'expired',
            'refunded' => 'refunded',
            'reversed' => 'refunded',
        ],
        'withdrawals' => [
            'requested' => 'requested',
            'pending' => 'requested',
            'approved' => 'approved',
            'executing' => 'executing',
            'processing' => 'executing',
            'paid' => 'paid',
            'success' => 'paid',
            'completed' => 'paid',
            'failed' => 'failed',
            'error' => 'failed',
            'rejected' => 'rejected',
            'refused' => 'rejected',
            'reconciled' => 'reconciled',
        ],
        'orders' => [
            'new' => 'pending',
            'received' => 'pending',
            'open' => 'pending',
            'partial' => 'partially_filled',
            'partially_executed' => 'partially_filled',
            'executed' => 'filled',
            'filled' => 'filled',
            'done' => 'filled',
            'cancelled' => 'cancelled',
            'rejected' => 'rejected',
            'error' => 'failed',
        ],
    ];

    /** @var array<string, array{rows:int, imported:int, updated:int, skipped:int, warnings:int, errors:int, unknown:list<string>}> */
    private array $report = [];

    /** @var list<string> */
    private array $messages = [];

    public function handle(): int
    {
        $source = trim((string) $this->option('source'));

        if ($source === '' || ! is_dir($source)) {
            $this->error('Dossier source introuvable. Utilise --source=<dossier>.');

            return self::FAILURE;
        }

        $confirm = trim((string) $this->option('confirm'));
        $write = $confirm !== '';

        foreach (['users', 'accounts', 'deposits', 'withdrawals', 'orders', 'fills'] as $file) {
            $this->report[$file] = [
                'rows' => 0, 'imported' => 0, 'updated' => 0,
                'skipped' => 0, 'warnings' => 0, 'errors' => 0, 'unknown' => [],
            ];

            $path = $source.DIRECTORY_SEPARATOR.$file.'.csv';

            if (! is_file($path)) {
                $this->warn('Fichier absent, ignoré : '.$file.'.csv');

                continue;
            }

            $this->importFile($file, $path, $write);
        }

        $summary = $this->summarize();
        $this->info($summary);

        if (! $write) {
            $this->line('Mode lecture seule : relancer avec --confirm="sauvegarde <chemin>" pour écrire.');
        }

        $reportPath = $this->writeReport($source, $write, $confirm);

        if ($reportPath !== null) {
            $this->line('Rapport : '.$reportPath);
        }

        return $this->hasErrors() ? self::FAILURE : self::SUCCESS;
    }

    private function importFile(string $file, string $path, bool $write): void
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->report[$file]['errors']++;
            $this->messages[] = "{$file}: fichier illisible";

            return;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);
            $this->report[$file]['errors']++;
            $this->messages[] = "{$file}: fichier vide";

            return;
        }

        $columns = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
        $line = 0;

        while (($raw = fgetcsv($handle)) !== false) {
            $line++;

            if ($raw === [null] || $raw === []) {
                continue;
            }

            $this->report[$file]['rows']++;

            $row = array_combine(
                $columns,
                array_pad(array_slice($raw, 0, count($columns)), count($columns), null),
            );

            if ($row === false) {
                $this->recordError($file, $line, 'ligne illisible');

                continue;
            }

            try {
                $write
                    ? $this->persist($file, $row, $line)
                    : $this->validateRow($file, $row, $line);
            } catch (Throwable $error) {
                $this->recordError($file, $line, $error->getMessage());
            }
        }

        fclose($handle);
    }

    /** @param array<string, mixed> $row */
    private function persist(string $file, array $row, int $line): void
    {
        DB::transaction(function () use ($file, $row, $line) {
            match ($file) {
                'users' => $this->importUser($row, $line),
                'accounts' => $this->importAccount($row, $line),
                'deposits' => $this->importDeposit($row, $line),
                'withdrawals' => $this->importWithdrawal($row, $line),
                'orders' => $this->importOrder($row, $line),
                'fills' => $this->importFill($row, $line),
                default => null,
            };
        });
    }

    /** @param array<string, mixed> $row */
    private function validateRow(string $file, array $row, int $line): void
    {
        if (in_array($file, ['users', 'deposits', 'withdrawals', 'orders'], true)) {
            if ($this->status($file, $row, $line) === null) {
                return;
            }
        }

        if ($file === 'users' && trim((string) ($row['email'] ?? '')) === '') {
            $this->recordError($file, $line, 'e-mail manquant');

            return;
        }

        if ($file === 'fills' && trim((string) ($row['provider_fill_reference'] ?? '')) === '') {
            $this->recordError($file, $line, 'référence d’exécution manquante');

            return;
        }

        $this->report[$file]['imported']++;
    }

    /** @param array<string, mixed> $row */
    private function importUser(array $row, int $line): void
    {
        $legacyId = $this->required($row, 'legacy_id', $line);
        $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
        $status = $this->status('users', $row, $line);

        if ($status === null) {
            return;
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->recordError('users', $line, 'e-mail invalide');

            return;
        }

        if (User::query()->where('legacy_id', $legacyId)->exists()) {
            $this->skip('users');

            return;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->warnRow('users', "ligne {$line}: e-mail déjà présent, ligne ignorée");

            return;
        }

        $hash = trim((string) ($row['password_hash'] ?? ''));
        $hashed = $this->looksHashed($hash);
        $password = $hashed ? $hash : Hash::make(Str::random(40));

        User::query()->create([
            'legacy_id' => $legacyId,
            'full_name' => mb_substr(trim((string) ($row['full_name'] ?? 'Client historique')), 0, 160),
            'email' => $email,
            'username' => mb_substr(trim((string) ($row['username'] ?? Str::before($email, '@'))), 0, 60),
            'phone_e164' => $this->nullable($row, 'phone_e164'),
            'country_code' => strtoupper(substr((string) ($row['country_code'] ?? 'CI'), 0, 2)),
            'preferred_language' => in_array(($row['preferred_language'] ?? 'fr'), ['fr', 'en'], true) ? $row['preferred_language'] : 'fr',
            'password' => $password,
            'role' => 'investor',
            'status' => $status,
            'email_verified_at' => $this->date($row['email_verified_at'] ?? null),
            'contact_verified_at' => $this->date($row['contact_verified_at'] ?? null),
        ]);

        if ($hash === '' || ! $hashed) {
            $this->warnRow('users', "ligne {$line}: mot de passe réinitialisé (reconnexion obligatoire)");
        }

        $this->imported('users');
    }

    /** @param array<string, mixed> $row */
    private function importAccount(array $row, int $line): void
    {
        $user = $this->user($row, $line);

        if ($user === null) {
            return;
        }

        $account = Account::query()->firstOrNew(['user_id' => $user->id]);
        $account->fill([
            'status' => mb_substr(trim((string) ($row['status'] ?? 'active')), 0, 30),
            'activated_at' => $this->date($row['activated_at'] ?? null),
            'suspended_at' => $this->date($row['suspended_at'] ?? null),
        ])->save();

        $account->wasRecentlyCreated ? $this->imported('accounts') : $this->updated('accounts');
    }

    /** @param array<string, mixed> $row */
    private function importDeposit(array $row, int $line): void
    {
        $legacyId = $this->required($row, 'legacy_id', $line);
        $status = $this->status('deposits', $row, $line);

        if ($status === null) {
            return;
        }

        $user = $this->user($row, $line);

        if ($user === null) {
            return;
        }

        if (Deposit::query()->where('legacy_id', $legacyId)->exists()) {
            $this->skip('deposits');

            return;
        }

        $reference = trim((string) ($row['public_reference'] ?? ''));

        if ($reference === '') {
            $reference = (string) Str::uuid();
        }

        $providerReference = $this->nullable($row, 'provider_reference');

        if ($status === 'confirmed' && $providerReference === null) {
            $status = 'pending';
            $this->warnRow('deposits', "ligne {$line}: confirmé sans preuve, importé en pending");
        }

        Deposit::query()->create([
            'legacy_id' => $legacyId,
            'user_id' => $user->id,
            'public_reference' => $reference,
            'idempotency_key' => hash('sha256', 'legacy-deposit:'.$legacyId),
            'provider' => mb_substr((string) ($row['provider'] ?? 'legacy'), 0, 40),
            'provider_reference' => $providerReference,
            'provider_transaction_id' => $this->nullable($row, 'provider_transaction_id'),
            'country_code' => strtoupper(substr((string) ($row['country_code'] ?? 'CI'), 0, 2)),
            'operator_code' => $this->nullable($row, 'operator_code'),
            'amount_xof' => max(0, (int) ($row['amount_xof'] ?? 0)),
            'currency' => 'XOF',
            'purpose' => in_array(($row['purpose'] ?? 'general'), ['general', 'activation'], true) ? $row['purpose'] : 'general',
            'status' => $status,
            'confirmed_at' => $this->date($row['confirmed_at'] ?? null),
        ]);

        $this->imported('deposits');
    }

    /** @param array<string, mixed> $row */
    private function importWithdrawal(array $row, int $line): void
    {
        $legacyId = $this->required($row, 'legacy_id', $line);
        $status = $this->status('withdrawals', $row, $line);

        if ($status === null) {
            return;
        }

        $user = $this->user($row, $line);

        if ($user === null) {
            return;
        }

        if (Withdrawal::query()->where('legacy_id', $legacyId)->exists()) {
            $this->skip('withdrawals');

            return;
        }

        $reference = trim((string) ($row['public_reference'] ?? ''));
        $reference = $reference === '' ? (string) Str::uuid() : $reference;

        $amount = max(0, (int) ($row['amount_xof'] ?? 0));
        $fee = max(0, (int) ($row['fee_xof'] ?? 0));

        Withdrawal::query()->create([
            'legacy_id' => $legacyId,
            'user_id' => $user->id,
            'public_reference' => $reference,
            'idempotency_key' => hash('sha256', 'legacy-withdrawal:'.$legacyId),
            'provider' => mb_substr((string) ($row['provider'] ?? 'legacy'), 0, 40),
            'amount_xof' => $amount,
            'fee_xof' => $fee,
            'net_amount_xof' => max(0, $amount - $fee),
            'fee_bearer' => 'beneficiary',
            'destination_country' => strtoupper(substr((string) ($row['destination_country'] ?? 'CM'), 0, 2)),
            'destination_operator' => $this->nullable($row, 'destination_operator'),
            'destination_last4' => $this->nullable($row, 'destination_last4'),
            'provider_reference' => $this->nullable($row, 'provider_reference'),
            'status' => $status,
            'paid_at' => $this->date($row['paid_at'] ?? null),
        ]);

        $this->imported('withdrawals');
    }

    /** @param array<string, mixed> $row */
    private function importOrder(array $row, int $line): void
    {
        $legacyId = $this->required($row, 'legacy_id', $line);
        $status = $this->status('orders', $row, $line);

        if ($status === null) {
            return;
        }

        $user = $this->user($row, $line);

        if ($user === null) {
            return;
        }

        $instrument = Instrument::query()
            ->where('symbol', strtoupper(trim((string) ($row['symbol'] ?? ''))))
            ->where('market_code', 'BRVM')
            ->first();

        if ($instrument === null) {
            $this->recordError('orders', $line, 'instrument inconnu');

            return;
        }

        if (Order::query()->where('legacy_id', $legacyId)->exists()) {
            $this->skip('orders');

            return;
        }

        $side = strtolower(trim((string) ($row['side'] ?? '')));

        if (! in_array($side, ['buy', 'sell'], true)) {
            $this->recordError('orders', $line, 'sens invalide');

            return;
        }

        $type = strtolower(trim((string) ($row['order_type'] ?? 'market')));
        $type = in_array($type, ['market', 'limit'], true) ? $type : 'market';

        $reference = trim((string) ($row['public_reference'] ?? ''));
        $reference = $reference === '' ? (string) Str::uuid() : $reference;

        Order::query()->create([
            'legacy_id' => $legacyId,
            'user_id' => $user->id,
            'instrument_id' => $instrument->id,
            'public_reference' => $reference,
            'idempotency_key' => hash('sha256', 'legacy-order:'.$legacyId),
            'side' => $side,
            'order_type' => $type,
            'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
            'limit_price_xof' => $type === 'limit' ? max(1, (int) ($row['limit_price_xof'] ?? 0)) : null,
            'reference_price_xof' => max(1, (int) ($row['reference_price_xof'] ?? 1)),
            'estimated_fee_xof' => max(0, (int) ($row['estimated_fee_xof'] ?? 0)),
            'status' => $status,
            'broker_reference' => $this->nullable($row, 'broker_reference'),
        ]);

        $this->imported('orders');
    }

    /** @param array<string, mixed> $row */
    private function importFill(array $row, int $line): void
    {
        $fillReference = trim((string) ($row['provider_fill_reference'] ?? ''));

        if ($fillReference === '') {
            $this->recordError('fills', $line, 'référence d’exécution manquante');

            return;
        }

        if (Fill::query()->where('provider_fill_reference', $fillReference)->exists()) {
            $this->skip('fills');

            return;
        }

        $orderReference = trim((string) ($row['order_public_reference'] ?? ''));
        $orderLegacyId = trim((string) ($row['order_legacy_id'] ?? ''));

        $order = Order::query()
            ->when($orderLegacyId !== '', fn ($query) => $query->where('legacy_id', $orderLegacyId))
            ->when($orderLegacyId === '', fn ($query) => $query->where('public_reference', $orderReference))
            ->first();

        if ($order === null) {
            $this->recordError('fills', $line, 'ordre introuvable');

            return;
        }

        Fill::query()->create([
            'order_id' => $order->id,
            'provider_fill_reference' => $fillReference,
            'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
            'price_xof' => max(1, (int) ($row['price_xof'] ?? 1)),
            'fee_xof' => max(0, (int) ($row['fee_xof'] ?? 0)),
            'executed_at' => $this->date($row['executed_at'] ?? null) ?? now(),
        ]);

        $this->imported('fills');
    }

    /** @param array<string, mixed> $row */
    private function user(array $row, int $line): ?User
    {
        $legacyId = trim((string) ($row['user_legacy_id'] ?? ''));

        if ($legacyId === '') {
            $this->recordError('users', $line, 'user_legacy_id manquant');

            return null;
        }

        $user = User::query()->where('legacy_id', $legacyId)->first();

        if ($user === null) {
            $this->recordError('users', $line, 'utilisateur introuvable ('.$legacyId.')');

            return null;
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function status(string $file, array $row, int $line): ?string
    {
        $raw = strtolower(trim((string) ($row['status'] ?? '')));

        if ($raw === '') {
            return null;
        }

        $mapped = self::STATUS_MAPS[$file][$raw] ?? null;

        if ($mapped === null) {
            if (! in_array($raw, $this->report[$file]['unknown'], true)) {
                $this->report[$file]['unknown'][] = $raw;
            }

            $this->skip($file);
            $this->warnRow($file, "ligne {$line}: statut inconnu « {$raw} », ligne ignorée");

            return null;
        }

        return $mapped;
    }

    /** @param array<string, mixed> $row */
    private function required(array $row, string $key, int $line): string
    {
        $value = trim((string) ($row[$key] ?? ''));

        if ($value === '') {
            throw new \RuntimeException("colonne {$key} obligatoire");
        }

        return $value;
    }

    /** @param array<string, mixed> $row */
    private function nullable(array $row, string $key): ?string
    {
        $value = trim((string) ($row[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private function looksHashed(string $hash): bool
    {
        return str_starts_with($hash, '$2') || str_starts_with($hash, '$argon');
    }

    private function date(mixed $value): ?Carbon
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function imported(string $file): void
    {
        $this->report[$file]['imported']++;
    }

    private function updated(string $file): void
    {
        $this->report[$file]['updated']++;
    }

    private function skip(string $file): void
    {
        $this->report[$file]['skipped']++;
    }

    private function recordError(string $file, int $line, string $reason): void
    {
        $this->report[$file]['errors']++;
        $this->messages[] = "{$file} ligne {$line}: {$reason}";
    }

    private function warnRow(string $file, string $message): void
    {
        $this->report[$file]['warnings']++;
        $this->messages[] = "{$file} {$message}";
    }

    private function summarize(): string
    {
        $parts = [];

        foreach ($this->report as $file => $counts) {
            $parts[] = sprintf(
                '%s: %d lue(s), %d importée(s), %d mise(s) à jour, %d ignorée(s), %d erreur(s)',
                $file,
                $counts['rows'],
                $counts['imported'],
                $counts['updated'],
                $counts['skipped'],
                $counts['errors'],
            );
        }

        return implode(' · ', $parts);
    }

    private function hasErrors(): bool
    {
        foreach ($this->report as $counts) {
            if ($counts['errors'] > 0) {
                return true;
            }
        }

        return false;
    }

    private function writeReport(string $source, bool $write, string $confirmation): ?string
    {
        $path = trim((string) $this->option('report'));

        if ($path === '') {
            $directory = storage_path('app/legacy-reports');

            if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
                return null;
            }

            $path = $directory.DIRECTORY_SEPARATOR.'import-'.now()->format('Ymd-His').'.json';
        }

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'source' => $source,
            'mode' => $write ? 'confirm' : 'dry-run',
            'confirmation' => $write ? $confirmation : null,
            'files' => $this->report,
            'messages' => array_slice($this->messages, 0, 500),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false || @file_put_contents($path, $json) === false) {
            return null;
        }

        return $path;
    }
}
