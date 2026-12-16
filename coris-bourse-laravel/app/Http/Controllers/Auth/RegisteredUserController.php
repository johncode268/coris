<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly RegistrationController $registration,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'countries' => [
                ['code' => 'BJ', 'name' => 'Bénin'],
                ['code' => 'BF', 'name' => 'Burkina Faso'],
                ['code' => 'CI', 'name' => 'Côte d’Ivoire'],
                ['code' => 'GW', 'name' => 'Guinée-Bissau'],
                ['code' => 'ML', 'name' => 'Mali'],
                ['code' => 'NE', 'name' => 'Niger'],
                ['code' => 'SN', 'name' => 'Sénégal'],
                ['code' => 'TG', 'name' => 'Togo'],
            ],
            'googleEnabled' => $this->googleEnabled(),
            'status' => session('status'),
        ]);
    }

    private function googleEnabled(): bool
    {
        return (string) config('services.google.client_id', '') !== ''
            && (string) config('services.google.client_secret', '') !== '';
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'password_confirmation' => ['required', 'same:password'],
        ]);

        $response = $this->registration->register($request);

        if ($response->getStatusCode() >= 400) {
            $payload = $response->getData(true);

            throw ValidationException::withMessages([
                'email' => (string) ($payload['message'] ?? 'L’inscription n’a pas pu être enregistrée.'),
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Votre compte est créé. Connectez-vous pour commencer son activation.');
    }
}
