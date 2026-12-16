<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivationPaymentService;
use App\Services\AuthService;
use App\Services\PaymentServiceException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly RegistrationController $registration,
    ) {}

    public function create(): InertiaResponse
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

    public function store(
        Request $request,
        AuthService $auth,
        ActivationPaymentService $activationPayment,
    ): Response {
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

        $email = strtolower(trim((string) $request->input('email')));
        $user = User::query()->where('email', $email)->firstOrFail();

        $auth->loginUser($request, $user);

        try {
            $payment = $activationPayment->start($user, (string) Str::uuid());
        } catch (PaymentServiceException $error) {
            return redirect()
                ->route('investor.activation')
                ->with('error', $error->getMessage());
        }

        if (is_string($payment['checkout_url']) && $payment['checkout_url'] !== '') {
            return Inertia::location($payment['checkout_url']);
        }

        return redirect()
            ->route('investor.activation')
            ->with('status', 'Votre dépôt est préparé. Vous pourrez reprendre le paiement depuis cette page.');
    }
}
