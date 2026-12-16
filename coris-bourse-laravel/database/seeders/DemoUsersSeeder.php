<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Account;
use App\Models\User;
use App\Rules\StrongPassword;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoUsersSeeder extends Seeder
{
    /** @var array<string, array{email: string, password: string}> */
    private const LOCAL_ACCOUNTS = [
        'investor' => ['email' => 'investor.test@example.test', 'password' => 'InvestorTest!2026'],
        'back_office' => ['email' => 'backoffice.test@example.test', 'password' => 'BackOfficeTest!2026'],
        'admin' => ['email' => 'admin.test@example.test', 'password' => 'AdminTest!2026'],
        'super_admin' => ['email' => 'superadmin.test@example.test', 'password' => 'SuperAdminTest!2026'],
    ];

    public function run(): void
    {
        $production = app()->environment('production');

        if ($production && ! (bool) config('coris.test_users.enabled')) {
            return;
        }

        $accounts = $production
            ? config('coris.test_users.accounts', [])
            : self::LOCAL_ACCOUNTS;

        $this->validateAccounts($accounts);

        DB::transaction(function () use ($accounts) {
            foreach ($accounts as $role => $credentials) {
                $email = strtolower(trim($credentials['email']));
                $password = $credentials['password'];
                $user = User::query()->where('email', $email)->first();

                if ($user !== null) {
                    if ($user->role?->value !== $role || ! Hash::check($password, (string) $user->password)) {
                        throw new RuntimeException("Le compte {$email} existe déjà avec un rôle ou des identifiants différents; il n’a pas été modifié.");
                    }

                    continue;
                }

                $user = User::query()->create([
                    'full_name' => 'Compte de test '.Role::from($role)->canonical(),
                    'email' => $email,
                    'phone_e164' => $role === Role::Investor->value ? '+2250700000000' : null,
                    'country_code' => 'CI',
                    'preferred_language' => 'fr',
                    'password' => Hash::make($password),
                    'role' => $role,
                    'status' => $role === Role::Investor->value ? 'created' : 'active',
                ]);

                if ($role === Role::Investor->value) {
                    Account::query()->create([
                        'user_id' => $user->id,
                        'status' => 'pending',
                    ]);
                }
            }
        });
    }

    /**
     * @param  array<string, array{email: ?string, password: ?string}>  $accounts
     */
    private function validateAccounts(array $accounts): void
    {
        $roles = array_keys(self::LOCAL_ACCOUNTS);

        if (array_keys($accounts) !== $roles) {
            throw new RuntimeException('Les identifiants distincts des quatre rôles sont obligatoires pour le seeder de production.');
        }

        $emails = [];
        $passwords = [];

        foreach ($accounts as $role => $credentials) {
            $email = strtolower(trim((string) ($credentials['email'] ?? '')));
            $password = (string) ($credentials['password'] ?? '');

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false
                || ! StrongPassword::acceptable($password)) {
                throw new RuntimeException("L’adresse e-mail ou le mot de passe du rôle {$role} est manquant ou invalide.");
            }

            $emails[] = $email;
            $passwords[] = $password;
        }

        if (count(array_unique($emails)) !== count($roles)
            || count(array_unique($passwords)) !== count($roles)) {
            throw new RuntimeException('Chaque rôle doit avoir une adresse e-mail et un mot de passe uniques.');
        }
    }
}
