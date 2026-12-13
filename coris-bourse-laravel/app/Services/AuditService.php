<?php

namespace App\Services;

use App\Models\AuditChainState;
use App\Models\AuditLog;
use App\Support\Crypto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use RuntimeException;

class AuditService
{
    /**
     * Ajoute un événement dans la chaîne d'audit append-only.
     *
     * La ligne d'état est verrouillée pendant la transaction afin que deux
     * écritures concurrentes ne puissent pas produire deux têtes de chaîne.
     */
    public function record(
        string $action,
        string $targetType,
        string|int|null $targetId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $actorId = null,
        ?string $actorRole = null,
    ): AuditLog {
        return DB::transaction(function () use ($action, $targetType, $targetId, $before, $after, $actorId, $actorRole) {
            $state = AuditChainState::query()
                ->where('singleton_id', 1)
                ->lockForUpdate()
                ->first();

            if (! $state) {
                throw new RuntimeException('L’état de la chaîne d’audit est absent.');
            }

            $tail = AuditLog::query()->orderByDesc('id')->value('event_hash');
            $stateHash = $state->last_event_hash;

            if ($stateHash !== $tail) {
                throw new RuntimeException('La tête de la chaîne d’audit est incohérente.');
            }

            $occurredAt = now()->utc()->format('Y-m-d H:i:s');
            $ipHash = $this->ipHash();

            $payload = [
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId === null ? null : (string) $targetId,
                'actor_id' => $actorId,
                'actor_role' => $actorRole,
                'before' => $before,
                'after' => $after,
                'ip_hash' => $ipHash,
                'occurred_at' => $occurredAt,
                'previous_hash' => $tail,
            ];

            $canonical = json_encode(
                $payload,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            $eventHash = hash('sha256', ($tail ?? '')."\n".$canonical);

            $log = AuditLog::query()->create([
                'actor_user_id' => $actorId,
                'actor_role' => $actorRole,
                'action' => substr($action, 0, 100),
                'target_type' => substr($targetType, 0, 80),
                'target_id' => $targetId === null ? null : substr((string) $targetId, 0, 100),
                'before_state' => $before,
                'after_state' => $after,
                'ip_address' => Request::ip(),
                'ip_hash' => $ipHash,
                'chain_payload' => $canonical,
                'previous_hash' => $tail,
                'event_hash' => $eventHash,
                'occurred_at' => now()->utc(),
            ]);

            $state->forceFill([
                'last_event_hash' => $eventHash,
                'updated_at' => now(),
            ])->save();

            return $log;
        });
    }

    public function verifyChain(): bool
    {
        $previous = null;

        foreach (AuditLog::query()->orderBy('id')->cursor() as $log) {
            if ($log->previous_hash !== $previous || ! is_string($log->chain_payload)) {
                return false;
            }

            $expected = hash('sha256', ($previous ?? '')."\n".$log->chain_payload);

            if (! hash_equals($expected, (string) $log->event_hash)) {
                return false;
            }

            $previous = $log->event_hash;
        }

        return AuditChainState::query()->where('singleton_id', 1)->value('last_event_hash') === $previous;
    }

    public function ipHash(): ?string
    {
        $ip = Request::ip();

        if (! $ip) {
            return null;
        }

        $packed = @inet_pton($ip);

        return $packed === false ? null : hash_hmac('sha256', $packed, Crypto::key());
    }
}
