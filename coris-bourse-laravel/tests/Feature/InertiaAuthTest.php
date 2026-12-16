<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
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

    public function test_staff_can_log_in_without_a_totp_code(): void
    {
        $staff = $this->createUser([
            'email' => 'admin@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'identifier' => $staff->email,
            'password' => 'MotDePasse!2345',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_registration_starts_activation_checkout_before_dashboard_access(): void
    {
        config([
            'coris.saspay.enabled' => true,
            'coris.saspay.xof_confirmed' => true,
            'coris.saspay.secret_key' => 'sk_test_local',
            'coris.saspay.base_url' => 'https://sandbox-api.saspay.me/api/v1',
        ]);
        Http::fake([
            'sandbox-api.saspay.me/*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 'checkout-session-123',
                    'checkout_url' => 'https://checkout.saspay.me/session/123',
                    'status' => 'PENDING',
                ],
            ]),
        ]);

        $response = $this->withHeaders(['X-Inertia' => 'true'])->post('/register', [
            'full_name' => 'Awa Traoré',
            'email' => 'awa.traore@example.test',
            'phone' => '+2250700000000',
            'country_code' => 'CI',
            'locale' => 'fr',
            'password' => 'MotDePasse!2345',
            'password_confirmation' => 'MotDePasse!2345',
            'terms_accepted' => true,
        ]);

        $response
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout.saspay.me/session/123');

        $user = User::query()->where('email', 'awa.traore@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('activation_pending', $user->status->value);
        $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('deposits', [
            'user_id' => $user->id,
            'purpose' => 'activation',
            'amount_xof' => 100000,
            'currency' => 'XOF',
        ]);

    }

    public function test_pending_investor_login_redirects_to_activation_instead_of_dashboard(): void
    {
        $investor = $this->createUser([
            'email' => 'pending@example.test',
            'role' => 'investor',
            'status' => 'activation_pending',
        ]);

        $this->post('/login', [
            'identifier' => $investor->email,
            'password' => 'MotDePasse!2345',
        ])->assertRedirect('/investor/activation');

        $this->assertAuthenticatedAs($investor);
    }

    public function test_registration_keeps_account_in_activation_when_payment_provider_is_unavailable(): void
    {
        config([
            'coris.saspay.enabled' => false,
            'coris.saspay.xof_confirmed' => false,
        ]);

        $this->post('/register', [
            'full_name' => 'Awa Traoré',
            'email' => 'awa.offline@example.test',
            'phone' => '+2250700000000',
            'country_code' => 'CI',
            'locale' => 'fr',
            'password' => 'MotDePasse!2345',
            'password_confirmation' => 'MotDePasse!2345',
            'terms_accepted' => true,
        ])->assertRedirect('/investor/activation');

        $user = User::query()->where('email', 'awa.offline@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('created', $user->status->value);
        $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_registration_uses_a_clear_message_when_terms_are_not_accepted(): void
    {
        $this->from('/register')
            ->post('/register', [
                'full_name' => 'Awa Traoré',
                'email' => 'awa.traore@example.test',
                'phone' => '+2250700000000',
                'country_code' => 'CI',
                'locale' => 'fr',
                'password' => 'MotDePasse!2345',
                'password_confirmation' => 'MotDePasse!2345',
                'terms_accepted' => false,
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'terms_accepted' => 'Vous devez accepter les conditions et la politique de confidentialité pour créer un compte.',
            ]);
    }

    public function test_google_buttons_are_enabled_on_both_auth_forms_when_socialite_is_configured(): void
    {
        config([
            'services.google.client_id' => 'google-client',
            'services.google.client_secret' => 'google-secret',
        ]);

        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('googleEnabled', true),
        );

        $this->get('/register')->assertInertia(
            fn (Assert $page) => $page
                ->component('Auth/Register')
                ->where('googleEnabled', true),
        );
    }

    public function test_google_callback_creates_a_login_ready_investor(): void
    {
        config([
            'services.google.client_id' => 'google-client',
            'services.google.client_secret' => 'google-secret',
        ]);

        $googleUser = \Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-user-123');
        $googleUser->shouldReceive('getEmail')->andReturn('awa@example.test');
        $googleUser->shouldReceive('getName')->andReturn('Awa Traoré');
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('/investor/activation');

        $user = User::query()->where('email', 'awa@example.test')->firstOrFail();
        $this->assertSame('investor', $user->role->value);
        $this->assertSame('created', $user->status->value);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->phone_e164);
        $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertAuthenticatedAs($user);

        $this->get('/investor/activation')->assertInertia(
            fn (Assert $page) => $page->component('Portal/Activation')
                ->where('auth.activation.phone_required', true),
        );
    }

    public function test_password_reset_uses_an_email_link_instead_of_an_otp(): void
    {
        Notification::fake();
        $user = $this->createUser(['email' => 'awa@example.test']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $notification = Notification::sent($user, ResetPasswordNotification::class)->first();
        $this->assertNotNull($notification);

        $this->get(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]))->assertOk();

        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'NouveauMotDePasse!9876',
            'password_confirmation' => 'NouveauMotDePasse!9876',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NouveauMotDePasse!9876', (string) $user->refresh()->password));
    }
}
