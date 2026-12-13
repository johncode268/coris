<?php

namespace App\Services;

use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LedgerService
{
    /**
     * Crée une transaction en partie double. Chaque ligne contient soit un
     * débit, soit un crédit, et la somme des deux côtés doit être identique.
     *
     * @param  array<int, array{account: string, owner?: User|null, debit?: int, credit?: int, description: string}>  $lines
     */
    public function post(
        array $lines,
        string $description,
        string $sourceType,
        ?int $sourceId,
        ?User $actor = null,
        string $currency = 'XOF',
        ?string $idempotencyKey = null,
        ?string $publicReference = null,
    ): LedgerTransaction {
        $currency = strtoupper($currency);
        $idempotencyKey ??= hash('sha256', implode('|', [
            $sourceType, (string) $sourceId, $description, $currency,
        ]));

        $totalDebit = array_sum(array_map(fn ($line) => (int) ($line['debit'] ?? 0), $lines));
        $totalCredit = array_sum(array_map(fn ($line) => (int) ($line['credit'] ?? 0), $lines));

        if ($totalDebit <= 0 || $totalDebit !== $totalCredit) {
            throw new InvalidArgumentException('La transaction comptable n’est pas équilibrée.');
        }

        return DB::transaction(function () use (
            $lines, $description, $sourceType, $sourceId, $actor,
            $currency, $idempotencyKey, $publicReference
        ) {
            $existing = LedgerTransaction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            $transaction = LedgerTransaction::query()->create([
                'public_reference' => $publicReference ?? (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'description' => $description,
                'currency' => $currency,
                'actor_user_id' => $actor?->id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'posted_at' => now(),
            ]);

            foreach ($lines as $line) {
                $debit = (int) ($line['debit'] ?? 0);
                $credit = (int) ($line['credit'] ?? 0);

                if (($debit > 0 && $credit > 0) || ($debit <= 0 && $credit <= 0)) {
                    throw new InvalidArgumentException('Chaque ligne doit porter un seul côté.');
                }

                $owner = $line['owner'] ?? null;
                $account = $this->account(
                    ownerType: $owner ? 'user' : 'system',
                    code: $line['account'],
                    currency: $currency,
                    user: $owner,
                );

                LedgerEntry::query()->create([
                    'transaction_id' => $transaction->id,
                    'ledger_account_id' => $account->id,
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'entry_description' => $line['description'],
                ]);
            }

            return $transaction;
        });
    }

    public function account(string $ownerType, string $code, string $currency, ?User $user = null): LedgerAccount
    {
        return LedgerAccount::query()->firstOrCreate(
            [
                'owner_type' => $ownerType,
                'user_id' => $user?->id,
                'account_code' => $code,
                'currency' => strtoupper($currency),
            ],
        );
    }

    public function balance(LedgerAccount $account): int
    {
        $totals = LedgerEntry::query()
            ->where('ledger_account_id', $account->id)
            ->selectRaw('COALESCE(SUM(debit_amount), 0) as debit, COALESCE(SUM(credit_amount), 0) as credit')
            ->first();

        return (int) $totals->debit - (int) $totals->credit;
    }
}
