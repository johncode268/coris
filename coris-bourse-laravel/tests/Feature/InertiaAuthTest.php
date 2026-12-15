<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Crypto;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InertiaAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_investor_can_log_in_through_the_inertia_form(): void
    {
        $investor = $this->createUser([
            'email' => 'investisseur@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'investor',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'identifier' => $investor->email,
            'password' => 'MotDePasse!2345',
        ]);

        $response->assertRedirect('/investor/dashboard');
        $this->assertAuthenticatedAs($investor);
    }

    public function test_email_login_is_case_insensitive(): void
    {
        $investor = $this->createUser([
            'email' => 'investisseur@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'investor',
            'status' => 'active',
        ]);

        // PostgreSQL compare les chaînes de façon sensible à la casse :
        // la normalisation doit être faite par l'application, pas par la base.
        $this->post('/login', [
            'identifier' => 'Investisseur@Example.Test',
            'password' => 'MotDePasse!2345',
        ])->assertRedirect('/investor/dashboard');

        $this->assertAuthenticatedAs($investor);
    }

    public function test_wrong_password_is_rejected_with_a_validation_error(): void
    {
        $investor = $this->createUser([
            'email' => 'investisseur@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'investor',
            'status' => 'active',
        ]);

        $this->from('/login')
            ->post('/login', [
                'identifier' => $investor->email,
                'password' => 'MauvaisMotDePasse!9999',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_staff_password_step_requires_a_totp_code(): void
    {
        $secret = Totp::generateSecret();

        $staff = $this->createUser([
            'email' => 'admin@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'admin',
            'status' => 'active',
            'totp_enabled' => true,
            'totp_secret_ciphertext' => Crypto::encrypt($secret),
        ]);

        $response = $this->post('/login', [
            'identifier' => $staff->email,
            'password' => 'MotDePasse!2345',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('login_requires_totp', true);
        $this->assertGuest();
    }

    public function test_registration_redirects_to_the_otp_step(): void
    {
        $response = $this->post('/register', [
            'full_name' => 'Awa Traoré',
            'email' => 'awa.traore@example.test',
            'phone' => '+2250700000000',
            'country_code' => 'CI',
            'channel' => 'email',
            'locale' => 'fr',
            'password' => 'MotDePasse!2345',
            'password_confirmation' => 'MotDePasse!2345',
            'terms_accepted' => true,
        ]);

        $response->assertRedirect('/otp');

        $user = User::query()->where('email', 'awa.traore@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('created', $user->status->value);
        $this->assertSame($user->id, session('pending_otp_user_id'));
    }
}
