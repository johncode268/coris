<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\ContactService;
use App\Services\RateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dépôt public d'une demande de contact. Aucune authentification requise,
 * mais la demande est limitée par IP et persistée avant notification.
 */
class ContactController extends Controller
{
    use ApiResponds;

    public function __construct(
        private readonly ContactService $contacts,
        private readonly RateLimitService $rateLimit,
        private readonly AuditService $audit,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone_e164' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
            'category' => ['required', 'string', 'in:information,reclamation,technique,autre'],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'locale' => ['nullable', 'string', 'in:fr,en'],
        ]);

        $ip = (string) ($request->ip() ?? 'unknown');

        if (! $this->rateLimit->allow('public_contact', $ip, 5, 3600, false)) {
            return response()->json([
                'error' => 'contact_rate_limited',
                'message' => 'Trop de demandes envoyées. Réessaie plus tard.',
            ], 429);
        }

        try {
            $contact = $this->contacts->submit($data, $this->audit->ipHash());
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'contact_failed',
                'message' => 'La demande n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Votre demande a été enregistrée. Nos équipes vous répondront sur l’adresse indiquée.',
            'reference' => $contact->public_reference,
        ], 201);
    }
}
