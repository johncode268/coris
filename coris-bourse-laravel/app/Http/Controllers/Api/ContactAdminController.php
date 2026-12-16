<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactAdminController extends Controller
{
    use ApiResponds;

    public function __construct(private readonly ContactService $contacts) {}

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'uuid'],
            'status' => ['required', 'string', 'in:acknowledged,resolved'],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $contact = $this->contacts->updateStatus(
                $request->user(),
                (string) $data['reference'],
                (string) $data['status'],
                isset($data['resolution']) ? (string) $data['resolution'] : null,
            );
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'contact_status_failed',
                'message' => 'Le statut de la demande n’a pas pu être mis à jour.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Demande mise à jour.',
            'status' => $contact->status,
        ]);
    }
}
