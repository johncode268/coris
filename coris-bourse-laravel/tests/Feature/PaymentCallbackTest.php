<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
