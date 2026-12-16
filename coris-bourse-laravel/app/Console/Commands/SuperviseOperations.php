<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Models\NotificationJob;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Supervision active de la plateforme.
 *
 * Contrôle les dépendances qui conditionnent la disponibilité (stockage,
 * file de notifications, dépôts bloqués, intégrité de la chaîne d'audit). En
 * cas d'anomalie, une alerte est envoyée à l'adresse configurée ; sans
 * adresse, l'événement reste journalisé. Le code de sortie signale les
 * anomalies critiques au planificateur.
 */
class SuperviseOperations extends Command
{
    protected $signature = 'coris:supervise';

    protected $description = 'Contrôle la santé de la plateforme et alerte en cas d’anomalie.';

    public function handle(AuditService $audit): int
    {
        $checks = [
            $this->storageCheck(),
            $this->notificationBacklogCheck(),
            $this->failedNotificationCheck(),
            $this->staleDepositCheck(),
            $this->auditChainCheck($audit),
        ];

        $critical = array_filter($checks, fn (array $check) => $check['severity'] === 'critical');
        $warnings = array_filter($checks, fn (array $check) => $check['severity'] === 'warning');

        foreach ($checks as $check) {
            $line = $check['name'].' : '.$check['status'].' — '.$check['message'];

            match ($check['severity']) {
                'critical' => $this->error($line),
                'warning' => $this->warn($line),
                default => $this->info($line),
            };
        }

        if ($critical !== [] || $warnings !== []) {
            $this->notifyOperators($checks);
        }

        return $critical === [] ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function storageCheck(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        if ($free === false || $total === false || $total <= 0) {
            return $this->result('storage', 'unknown', 'warning', 'Espace disque illisible.');
        }

        $percent = ($free / $total) * 100;
        $minimum = (int) config('coris.alerts.storage_min_free_percent', 10);

        if ($percent < $minimum) {
            return $this->result('storage', 'critical', 'critical', sprintf('Espace libre %.1f %% sous le seuil de %d %%.', $percent, $minimum));
        }

        return $this->result('storage', 'ok', 'ok', sprintf('Espace libre %.1f %%.', $percent));
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function notificationBacklogCheck(): array
    {
        $minutes = max(1, (int) config('coris.alerts.notification_backlog_minutes', 30));

        $oldest = NotificationJob::query()
            ->where('status', 'queued')
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->count();

        if ($oldest > 0) {
            return $this->result('notifications', 'degraded', 'warning', $oldest.' notification(s) en file depuis plus de '.$minutes.' minutes.');
        }

        return $this->result('notifications', 'ok', 'ok', 'Aucun retard de notification.');
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function failedNotificationCheck(): array
    {
        $failed = NotificationJob::query()->where('status', 'failed')->count();

        if ($failed > 0) {
            return $this->result('notifications_failed', 'degraded', 'warning', $failed.' notification(s) en échec définitif.');
        }

        return $this->result('notifications_failed', 'ok', 'ok', 'Aucune notification en échec.');
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function staleDepositCheck(): array
    {
        $minutes = max(1, (int) config('coris.alerts.stale_deposit_minutes', 60));

        $stale = Deposit::query()
            ->whereIn('status', ['initiated', 'pending'])
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->count();

        if ($stale > 0) {
            return $this->result('deposits', 'degraded', 'warning', $stale.' dépôt(s) non confirmé(s) depuis plus de '.$minutes.' minutes.');
        }

        return $this->result('deposits', 'ok', 'ok', 'Aucun dépôt bloqué.');
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function auditChainCheck(AuditService $audit): array
    {
        try {
            $valid = $audit->verifyChain();
        } catch (Throwable) {
            $valid = false;
        }

        if (! $valid) {
            return $this->result('audit_chain', 'down', 'critical', 'La chaîne d’audit est incohérente.');
        }

        return $this->result('audit_chain', 'ok', 'ok', 'Chaîne d’audit valide.');
    }

    /** @return array{name: string, status: string, severity: string, message: string} */
    private function result(string $name, string $status, string $severity, string $message): array
    {
        return compact('name', 'status', 'severity', 'message');
    }

    /** @param array<int, array{name: string, status: string, severity: string, message: string}> $checks */
    private function notifyOperators(array $checks): void
    {
        $lines = array_map(
            fn (array $check) => '['.strtoupper($check['status']).'] '.$check['name'].' — '.$check['message'],
            $checks,
        );

        $body = "Supervision CORIS BOURSE\n\n".implode("\n", $lines);

        Log::warning('coris.supervision.alert', ['checks' => $checks]);

        $recipient = trim((string) config('coris.alerts.email'));

        if ($recipient === '') {
            return;
        }

        try {
            Mail::raw($body, fn ($message) => $message->to($recipient)->subject('CORIS BOURSE — alerte de supervision'));
        } catch (Throwable $error) {
            Log::error('coris.supervision.alert_mail_failed', ['error' => $error->getMessage()]);
        }
    }
}
