<?php

namespace App\Http\Controllers\Api;

use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycController
{
    use ApiResponds;

    public function __construct(private readonly KycService $kyc) {}

    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'legal_full_name' => ['required', 'string', 'min:3', 'max:160'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today'],
            'country_code' => ['required', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'document_type' => ['required', 'string', 'min:2', 'max:40'],
            'document_number' => ['required', 'string', 'min:4', 'max:100'],
            'document' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $this->kyc->submit($request->user(), [
                'legal_full_name' => trim($data['legal_full_name']),
                'date_of_birth' => $data['date_of_birth'],
                'country_code' => strtoupper($data['country_code']),
                'document_type' => trim($data['document_type']),
                'document_number' => trim($data['document_number']),
            ], $request->file('document'));
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'kyc_submission_failed',
                'message' => 'Le dossier n’a pas pu être enregistré.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Dossier transmis pour examen. Le compte restera en attente jusqu’à une décision KYC.',
        ], 201);
    }

    public function decide(Request $request): JsonResponse
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'string', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = trim((string) ($data['reason'] ?? ''));

        if ($data['decision'] === 'reject' && mb_strlen($reason) < 8) {
            return response()->json([
                'error' => 'invalid_kyc_decision',
                'message' => 'Une décision et, pour un rejet, un motif d’au moins 8 caractères sont requis.',
            ], 422);
        }

        try {
            $this->kyc->decide($request->user(), (int) $data['submission_id'], $data['decision'], $reason);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'kyc_decision_failed',
                'message' => 'La décision n’a pas pu être enregistrée.',
            ], 503);
        }

        return response()->json([
            'ok' => true,
            'message' => $data['decision'] === 'approve'
                ? 'KYC approuvé et compte activé. Le dépôt est comptabilisé comme recette du gérant, sans crédit du portefeuille client.'
                : 'KYC rejeté avec motif. Une nouvelle soumission exige un nouveau dépôt Saspay confirmé.',
        ]);
    }

    public function document(Request $request)
    {
        $data = $request->validate(['id' => ['required', 'integer', 'min:1']]);

        try {
            $document = $this->kyc->document($request->user(), (int) $data['id']);
        } catch (\Throwable $error) {
            if ($response = $this->errorFrom($error)) {
                return $response;
            }

            report($error);

            return response()->json([
                'error' => 'document_unavailable',
                'message' => 'Le document protégé ne peut pas être ouvert.',
            ], 503);
        }

        return response($document['bytes'], 200, [
            'Content-Type' => $document['mime'],
            'Content-Length' => (string) strlen($document['bytes']),
            'Content-Disposition' => 'inline; filename="'.$document['filename'].'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
