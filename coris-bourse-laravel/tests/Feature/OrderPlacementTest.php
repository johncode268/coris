<?php

namespace Tests\Feature;

use App\Models\Fill;
use App\Models\Instrument;
use App\Models\KycSubmission;
use App\Models\MarketQuote;
use App\Models\Order;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPlacementTest extends TestCase
{
    use RefreshDatabase;

    private function approvedInvestor(): User
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        KycSubmission::query()->create([
            'user_id' => $investor->id,
            'legal_full_name' => 'Utilisateur Test',
            'date_of_birth' => '1990-01-01',
            'country_code' => 'CI',
            'document_type' => 'passport',
            'document_number_ciphertext' => 'ciphertext',
            'document_last4' => '1234',
            'document_mime' => 'application/pdf',
            'private_document_path' => 'kyc/test.bin',
            'document_sha256' => str_repeat('c', 64),
            'status' => 'approved',
            'submitted_at' => now()->subDay(),
            'reviewed_at' => now(),
        ]);

        return $investor;
    }

    private function instrument(string $symbol = 'SNTS', int $price = 5000, bool $tradable = true, int $lot = 1): Instrument
    {
        $instrument = Instrument::query()->create([
            'symbol' => $symbol,
            'name' => 'Société Nationale de Télécommunications',
            'sector' => 'Télécoms',
            'currency' => 'XOF',
            'market_code' => 'BRVM',
            'lot_size' => $lot,
            'is_tradable' => $tradable,
            'status' => 'active',
        ]);

        MarketQuote::query()->create([
            'instrument_id' => $instrument->id,
            'price_xof' => $price,
            'previous_price_xof' => $price,
            'source' => 'TEST',
            'observed_at' => now(),
        ]);

        return $instrument;
    }

    private function creditWallet(User $user, int $amount, string $tag): void
    {
        $this->app->make(LedgerService::class)->post(
            lines: [
                ['account' => 'cash_xof', 'debit' => $amount, 'description' => 'Test'],
                ['account' => 'wallet_xof', 'owner' => $user, 'credit' => $amount, 'description' => 'Test'],
            ],
            description: 'Crédit de test '.$tag,
            sourceType: 'test_credit',
            sourceId: null,
        );
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'symbol' => 'SNTS',
            'side' => 'buy',
            'order_type' => 'market',
            'quantity' => 10,
            'idempotency_key' => (string) Str::uuid(),
        ], $overrides);
    }

    public function test_active_investor_with_approved_kyc_can_submit_buy_order(): void
    {
        $investor = $this->approvedInvestor();
        $this->instrument('SNTS', 5000);
        $this->creditWallet($investor, 1_000_000, 'buy');

        $response = $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('order.reference_price_xof', 5000)
            ->assertJsonPath('order.estimated_fee_xof', 250);

        $this->assertDatabaseHas('orders', [
            'user_id' => $investor->id,
            'public_reference' => $response->json('order.public_reference'),
            'status' => 'pending',
            'quantity' => 10,
            'reference_price_xof' => 5000,
            'estimated_fee_xof' => 250,
        ]);

        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'order.submitted',
            'status' => 'queued',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.submitted',
            'target_type' => 'order',
            'actor_user_id' => $investor->id,
        ]);
    }

    public function test_buy_order_is_refused_when_wallet_balance_is_insufficient(): void
    {
        $investor = $this->approvedInvestor();
        $this->instrument('SNTS', 5000);
        $this->creditWallet($investor, 10_000, 'small');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('error', 'order_insufficient_funds');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_sell_order_requires_available_securities(): void
    {
        $investor = $this->approvedInvestor();
        $instrument = $this->instrument('SNTS', 5000);

        $executed = Order::query()->create([
            'user_id' => $investor->id,
            'instrument_id' => $instrument->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'executed-'.$investor->id),
            'side' => 'buy',
            'order_type' => 'market',
            'quantity' => 20,
            'reference_price_xof' => 5000,
            'estimated_fee_xof' => 0,
            'status' => 'filled',
        ]);

        Fill::query()->create([
            'order_id' => $executed->id,
            'provider_fill_reference' => 'FILL-'.$investor->id,
            'quantity' => 20,
            'price_xof' => 5000,
            'fee_xof' => 0,
            'executed_at' => now(),
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload([
                'side' => 'sell',
                'quantity' => 25,
            ]))
            ->assertStatus(409)
            ->assertJsonPath('error', 'order_insufficient_securities');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload([
                'side' => 'sell',
                'quantity' => 15,
            ]))
            ->assertStatus(201)
            ->assertJsonPath('status', 'pending');
    }

    public function test_non_tradable_instrument_cannot_be_ordered(): void
    {
        $investor = $this->approvedInvestor();
        $this->instrument('SNTS', 5000, false);
        $this->creditWallet($investor, 1_000_000, 'blocked');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('error', 'order_instrument_unavailable');
    }

    public function test_order_submission_is_idempotent(): void
    {
        $investor = $this->approvedInvestor();
        $this->instrument('SNTS', 5000);
        $this->creditWallet($investor, 1_000_000, 'idem');

        $payload = $this->payload();

        $first = $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $payload)
            ->assertStatus(201)
            ->json('order.public_reference');

        $second = $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $payload)
            ->assertStatus(201)
            ->json('order.public_reference');

        $this->assertSame($first, $second);
        $this->assertSame(1, Order::query()->count());
    }

    public function test_order_requires_investor_role_and_approved_kyc(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $this->instrument('SNTS', 5000);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertForbidden();

        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);
        $this->creditWallet($investor, 1_000_000, 'nokyc');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(403)
            ->assertJsonPath('error', 'order_kyc_required');
    }
}
