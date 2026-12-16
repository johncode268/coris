<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Models\LedgerTransaction;
use App\Models\NotificationJob;
use App\Models\Withdrawal;
use App\Services\AuditService;
use App\Services\DepositService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Rapprochement opérationnel.
 *
 * Redemande au prestataire le statut des dépôts encore ouverts, puis signale
 * les situations qui exigent une intervention humaine. Aucun statut financier
 * n'est décidé localement : le rafraîchissement réutilise exactement la même
 * vérification serveur que le callback et l'écran client.
 */
class ReconcileOperations extends Command
{
    protected $signature = 'coris:reconcile {--limit=100 : Nombre maximal de dépôts réinterrogés}';

    protected $description = 'Rapproche les dépôts en attente et signale les anomalies opérationnelles.';

    public function handle(DepositService $deposits, AuditService $audit): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));

        $pending = Deposit::query()
            ->whereIn('status', ['initiated', 'pending'])
            ->whereNotNull('provider_reference')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $refreshed = 0;
        $failed = 0;

        foreach ($pending as $deposit) {
            try {
                if ($deposits->refreshFromProvider($deposit)) {
                    $refreshed++;
                }
            } catch (Throwable $error) {
                $failed++;
                $this->warn('Dépôt '.$deposit->public_reference.' : '.$error->getMessage());
            }
        }

        $staleWithdrawals = $this->staleWithdrawals();
        $failedNotifications = NotificationJob::query()->where('status', 'failed')->count();
        $unbalanced = $this->unbalancedTransactions();

        $this->info("Dépôts réinterrogés : {$pending->count()} · mis à jour : {$refreshed} · en échec : {$failed}");
        $this->line('Retraits à surveiller : '.$staleWithdrawals->count());
        $this->line('Notifications en échec : '.$failedNotifications);
        $this->line('Transactions déséquilibrées : '.$unbalanced->count());

        foreach ($staleWithdrawals as $withdrawal) {
            $this->warn('Retrait '.$withdrawal->public_reference.' ('.$withdrawal->status?->value.') en attente depuis '.$withdrawal->approved_at?->toIso8601String());
        }

        $audit->record(
            'ops.reconcile.completed',
            'system',
            null,
            null,
            [
                'deposits_scanned' => $pending->count(),
                'deposits_refreshed' => $refreshed,
                'deposits_failed' => $failed,
                'stale_withdrawals' => $staleWithdrawals->count(),
                'failed_notifications' => $failedNotifications,
                'unbalanced_transactions' => $unbalanced->count(),
            ],
        );

        if ($unbalanced->isNotEmpty()) {
            $this->error('Des transactions comptables ne sont pas équilibrées. Une investigation est requise.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, Withdrawal> */
    private function staleWithdrawals(): Collection
    {
        $hours = max(1, (int) config('coris.alerts.stale_withdrawal_hours', 48));

        return Withdrawal::query()
            ->whereIn('status', ['approved', 'executing'])
            ->whereNotNull('approved_at')
            ->where('approved_at', '<=', now()->subHours($hours))
            ->orderBy('approved_at')
            ->get();
    }

    /** @return Collection<int, LedgerTransaction> */
    private function unbalancedTransactions(): Collection
    {
        return LedgerTransaction::query()
            ->withSum('entries as debit_total', 'debit_amount')
            ->withSum('entries as credit_total', 'credit_amount')
            ->get()
            ->filter(fn (LedgerTransaction $transaction) => (int) $transaction->debit_total !== (int) $transaction->credit_total)
            ->values();
    }
}
