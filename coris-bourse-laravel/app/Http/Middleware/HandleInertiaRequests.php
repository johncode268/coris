<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Services\AuthService;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => (string) config('app.name', 'CORIS BOURSE'),
                'environment' => (string) config('coris.environment'),
            ],
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $user->role?->value,
                    'canonical_role' => $user->role?->canonical(),
                    'status' => $user->status?->value,
                    'home' => $user->role?->home(),
                    'is_staff' => $user->isStaff(),
                    'permissions' => app(RbacService::class)->permissionsFor($user),
                ],
                'activation' => fn () => $user !== null && $user->role === Role::Investor
                    ? app(AuthService::class)->activationState($user)
                    : null,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
                'success' => fn () => $request->session()->get('success'),
            ],
            'csrf' => fn () => $request->session()->token(),
        ];
    }
}
