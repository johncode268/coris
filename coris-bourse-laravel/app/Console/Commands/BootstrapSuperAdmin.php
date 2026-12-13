<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\AuditService;
use App\Support\Crypto;
use App\Support\Totp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'coris:bootstrap-super-admin
        {--email= : Adresse e-mail du premier super-administrateur}
        {--name= : Nom complet}
        {--password= : Mot de passe (sinon généré et affiché une seule fois)}
        {--country=CI : Code pays ISO à deux lettres}';

    protected $description = 'Crée le premier super-administrateur, une seule fois, avec confirmation explicite.';

    public function handle(AuditService $audit): int
    {
        if (! app()->environment(['local', 'production'])) {
            $this->error('Cette commande ne peut pas être exécutée dans cet environnement.');

            return self::FAILURE;
        }

        if ((string) config('coris.staff.bootstrap_confirmation') !== 'CREATE_FIRST_SUPER_ADMIN') {
            $this->error('Définis CORIS_BOOTSTRAP_SUPER_ADMIN_CONFIRM=CREATE_FIRST_SUPER_ADMIN pour autoriser cette opération.');

            return self::FAILURE;
        }

        if (User::query()->where('role', Role::SuperAdmin->value)->exists()) {
            $this->error('Un super-administrateur existe déjà. Aucun compte n’a été créé.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Adresse e-mail'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Nom complet')));
        $password = (string) ($this->option('password') ?: $this->secret('Mot de passe (laisser vide pour en générer un)'));
        $country = strtoupper(trim((string) $this->option('country')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        if (mb_strlen($name) < 3 || mb_strlen($name) > 160) {
            $this->error('Le nom doit contenir entre 3 et 160 caractères.');

            return self::FAILURE;
        }

        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            $this->error('Le code pays doit contenir deux lettres.');

            return self::FAILURE;
        }

        $generatedPassword = false;

        if ($password === '') {
            $password = rtrim(strtr(base64_encode(random_bytes(30)), '+/', 'AZ'), '=').'7!';
            $generatedPassword = true;
        }

        if (! StrongPassword::acceptable($password)) {
            $this->error('Le mot de passe doit contenir 12 à 128 caractères et ne pas être courant.');

            return self::FAILURE;
        }

        $totpSecret = Totp::generateSecret();

        try {
            $user = DB::transaction(function () use ($name, $email, $country, $password, $totpSecret, $audit) {
                $user = User::query()->create([
                    'full_name' => $name,
                    'email' => $email,
                    'country_code' => $country,
                    'preferred_language' => 'fr',
                    'password' => Hash::make($password),
                    'role' => Role::SuperAdmin,
                    'status' => 'active',
                    'totp_secret_ciphertext' => Crypto::encrypt($totpSecret),
                    'totp_enabled' => true,
                    'totp_confirmed_at' => now(),
                    'contact_verified_at' => now(),
                ]);

                $audit->record(
                    'staff.super_admin_bootstrapped',
                    'user',
                    $user->id,
                    null,
                    ['email' => $email, 'totp_enabled' => true],
                    null,
                    'system',
                );

                return $user;
            });
        } catch (\Throwable $error) {
            report($error);
            $this->error('La création a échoué. Aucun compte n’a été créé.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Super-administrateur créé : '.$user->email);

        if ($generatedPassword) {
            $this->warn('Mot de passe initial (affiché une seule fois) : '.$password);
        }

        $this->warn('Secret TOTP (affiché une seule fois) : '.$totpSecret);
        $this->line('URI TOTP : '.Totp::provisioningUri($totpSecret, $user->email));
        $this->newLine();
        $this->comment('Transmets ces valeurs par un canal privé, puis retire la confirmation de l’environnement.');

        return self::SUCCESS;
    }
}
