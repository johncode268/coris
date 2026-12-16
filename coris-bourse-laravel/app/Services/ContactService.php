<?php

namespace App\Services;

use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demandes de contact et réclamations.
 *
 * Le dépôt public est persisté avant toute notification : jamais d'envoi
 * direct depuis le navigateur, jamais de perte silencieuse. L'empreinte IP ne
 * sert qu'à limiter les doublons et n'est jamais exposée.
 */
class ContactService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /** @param array{full_name: string, email: string, phone_e164?: ?string, category: string, subject: string, message: string, locale?: string} $data */
    public function submit(array $data, ?string $ipHash): ContactRequest
    {
        $email = mb_strtolower(trim($data['email']));

        $duplicate = ContactRequest::query()
            ->where('email', $email)
            ->when($ipHash !== null, fn ($query) => $query->where('ip_hash', $ipHash))
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();

        if ($duplicate) {
            throw new ContactServiceException(
                'contact_duplicate',
                429,
                'Une demande identique vient d’être reçue. Patiente quelques minutes avant de réessayer.',
            );
        }

        $request = ContactRequest::query()->create([
            'public_reference' => (string) Str::uuid(),
            'full_name' => trim($data['full_name']),
            'email' => $email,
            'phone_e164' => $data['phone_e164'] ?? null,
            'category' => $data['category'],
            'subject' => trim($data['subject']),
            'message' => trim($data['message']),
            'status' => 'new',
            'locale' => $data['locale'] ?? 'fr',
            'ip_hash' => $ipHash,
        ]);

        $this->audit->record(
            'contact.received',
            'contact_request',
            $request->public_reference,
            null,
            ['category' => $request->category, 'status' => 'new'],
        );

        $this->notifyStaff($request);

        return $request;
    }

    public function updateStatus(User $actor, string $publicReference, string $status, ?string $resolution): ContactRequest
    {
        if (! in_array($status, ['acknowledged', 'resolved'], true)) {
            throw new ContactServiceException('contact_status_invalid', 422, 'Statut de traitement invalide.');
        }

        return DB::transaction(function () use ($actor, $publicReference, $status, $resolution) {
            $request = ContactRequest::query()
                ->where('public_reference', $publicReference)
                ->lockForUpdate()
                ->first();

            if (! $request) {
                throw new ContactServiceException('contact_not_found', 404, 'Cette demande est introuvable.');
            }

            $allowed = match ($request->status) {
                'new' => ['acknowledged', 'resolved'],
                'acknowledged' => ['resolved'],
                default => [],
            };

            if (! in_array($status, $allowed, true)) {
                throw new ContactServiceException('contact_status_transition_invalid', 409, 'Cette demande ne peut pas passer à cet état.');
            }

            $before = $request->status;

            $request->forceFill([
                'status' => $status,
                'handled_by' => $actor->id,
                'handled_at' => now(),
                'resolution' => $resolution === null || trim($resolution) === '' ? null : trim($resolution),
            ])->save();

            $this->audit->record(
                'contact.status_changed',
                'contact_request',
                $request->public_reference,
                ['status' => $before],
                ['status' => $status],
                $actor->id,
                $actor->role?->value,
            );

            return $request->refresh();
        });
    }

    private function notifyStaff(ContactRequest $request): void
    {
        $staff = User::query()
            ->whereIn('role', ['back_office', 'admin', 'super_admin'])
            ->where('status', 'active')
            ->orderBy('id')
            ->first();

        if (! $staff) {
            return;
        }

        try {
            $this->notifications->queue($staff, 'contact.received', [
                'public_reference' => $request->public_reference,
                'category' => $request->category,
                'subject' => $request->subject,
            ]);
        } catch (\Throwable $error) {
            report($error);
        }
    }
}
