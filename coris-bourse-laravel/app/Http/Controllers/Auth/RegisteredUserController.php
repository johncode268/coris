<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Controller;
use App\Services\Otp\OtpDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly RegistrationController $registration,
        private readonly OtpDispatcher $otp,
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
            'channels' => $this->availableChannels(),
            'status' => session('status'),
        ]);
    }

    /** @return list<array{value: string, label: string}> */
    private function availableChannels(): array
    {
        $labels = ['email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];
        $channels = [];

        foreach ($labels as $value => $label) {
            if ($this->otp->sender($value) !== null) {
                $channels[] = ['value' => $value, 'label' => $label];
            }
        }

        return $channels;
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
            ->route('otp.show')
            ->with('status', 'Un code de vérification vient d’être envoyé. Saisis-le pour activer ton compte.');
    }
}
