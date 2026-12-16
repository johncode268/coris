<?php

namespace Tests\Feature;

use App\Models\Deposit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_callback_is_refused_while_provider_is_disabled(): void
    {
        config([
            'coris.saspay.enabled' => false,
            'coris.saspay.xof_confirmed' => false,
        ]);

        $this->postJson('/api/v1/payment/saspay-callback', [])
            ->assertStatus(503)
            ->assertJsonPath('error', 'payment_provider_unavailable');
    }

    public function test_payout_callback_stays_disabled(): void
    {
        $this->postJson('/api/v1/payment/saspay-payout-callback', [])
            ->assertStatus(503)
            ->assertJsonPath('error', 'payout_provider_unavailable');
    }

    public function test_verified_activation_webhook_uses_deposit_metadata_and_unlocks_investor(): void
    {
        config([
            'coris.saspay.enabled' => true,
            'coris.saspay.xof_confirmed' => true,
            'coris.saspay.secret_key' => 'sk_test_local',
            'coris.saspay.base_url' => 'https://sandbox-api.saspay.me/api/v1',
            'coris.saspay.webhook_secret' => 'test-webhook-secret',
        ]);
        Http::fake([
            'sandbox-api.saspay.me/*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 'transaction-123',
                    'status' => 'SUCCESS',
                    'requested_amount' => 100000,
                    'currency' => 'XOF',
                ],
            ]),
        ]);

        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'activation_pending',
        ]);
        $deposit = Deposit::query()->create([
            'user_id' => $investor->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'activation-webhook-'.$investor->id),
            'provider' => 'saspay',
            'provider_reference' => 'checkout-session-123',
            'country_code' => 'CI',
            'amount_xof' => 100000,
            'activation_required_xof' => 100000,
            'currency' => 'XOF',
            'purpose' => 'activation',
            'status' => 'pending',
        ]);

        $payload = [
            'event' => 'transaction.success',
            'data' => [
                'id' => 'transaction-123',
                'metadata' => ['deposit_reference' => $deposit->public_reference],
            ],
        ];
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$raw, 'test-webhook-secret');

        $this->call('POST', '/api/v1/payment/saspay-callback', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
            'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
        ], $raw)
            ->assertOk()
            ->assertJsonPath('status', 'confirmed');

        $this->assertSame('confirmed', $deposit->refresh()->status->value);
        $this->assertSame('active', $investor->refresh()->status->value);
        $this->actingAsWithActiveSession($investor)
            ->get('/investor/dashboard')
            ->assertOk();
    }
}
