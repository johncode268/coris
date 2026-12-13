<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
            'totp_code' => ['nullable', 'string', 'max:6'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{ok: bool, limited?: bool, requires_totp?: bool, totp_setup_required?: bool, user?: User}
     */
    public function authenticate(): array
    {
        return app(AuthService::class)->authenticate(
            $this,
            (string) $this->input('identifier'),
            (string) $this->input('password'),
            (string) ($this->input('totp_code') ?? ''),
        );
    }
}
