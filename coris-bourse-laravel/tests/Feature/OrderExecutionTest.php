<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\KycSubmission;
use App\Models\MarketQuote;
use App\Models\Order;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderExecutionTest extends TestCase
{
    use RefreshDatabase;

    private function investor(): User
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

    private function instrument(): Instrument
    {
        $instrument = Instrument::query()->create([
            'symbol' => 'SNTS',
            'name' => 'Société Nationale de Télécommunications',
            'sector' => 'Télécoms',
            'currency' => 'XOF',
            'market_code' => 'BRVM',
            'lot_size' => 1,
            'is_tradable' => true,
            'status' => 'active',
        ]);

        MarketQuote::query()->create([
            'instrument_id' => $instrument->id,
            'price_xof' => 5000,
            'previous_price_xof' => 5000,
            'source' => 'TEST',
            'observed_at' => now(),
        ]);

        return $instrument;
    }

    private function creditWallet(User $user, int $amount): void
    {
        $this->app->make(LedgerService::class)->post(
            lines: [
                ['account' => 'cash_xof', 'debit' => $amount, 'description' => 'Test'],
                ['account' => 'wallet_xof', 'owner' => $user, 'credit' => $amount, 'description' => 'Test'],
            ],
            description: 'Crédit de test',
            sourceType: 'test_credit',
            sourceId: null,
        );
    }

    private function pendingOrder(User $investor, int $quantity = 10): Order
    {
        $instrument = $this->instrument();

        return Order::query()->create([
            'user_id' => $investor->id,
            'instrument_id' => $instrument->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'order-'.Str::uuid()),
            'side' => 'buy',
            'order_type' => 'limit',
            'quantity' => $quantity,
            'limit_price_xof' => 5000,
            'reference_price_xof' => 5000,
            'estimated_fee_xof' => 250,
            'status' => 'pending',
        ]);
    }

    public function test_admin_records_broker_fill_and_order_becomes_filled(): void
    {
        $investor = $this->investor();
        $this->creditWallet($investor, 1_000_000);
        $order = $this->pendingOrder($investor, 10);
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/order-execution', [
                'order_reference' => $order->public_reference,
                'fill_reference' => 'BRK-FILL-0001',
                'quantity' => 10,
                'price_xof' => 5000,
                'fee_xof' => 250,
                'executed_at' => now()->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.status', 'filled');

        $this->assertDatabaseHas('fills', [
            'order_id' => $order->id,
            'provider_fill_reference' => 'BRK-FILL-0001',
            'quantity' => 10,
            'price_xof' => 5000,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'filled',
            'broker_reference' => 'BRK-FILL-0001',
        ]);

        $wallet = $this->app->make(LedgerService::class)->account('user', 'wallet_xof', 'XOF', $investor);
        $this->assertSame(1_000_000 - 50_000 - 250, $this->walletBalance($investor));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.executed',
            'target_type' => 'order',
            'target_id' => $order->public_reference,
        ]);

        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'order.executed',
        ]);
    }

    public function test_fill_quantity_cannot_exceed_open_quantity(): void
    {
        $investor = $this->investor();
        $this->creditWallet($investor, 1_000_000);
        $order = $this->pendingOrder($investor, 5);
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/order-execution', [
                'order_reference' => $order->public_reference,
                'fill_reference' => 'BRK-FILL-OVER',
                'quantity' => 6,
                'price_xof' => 5000,
                'fee_xof' => 0,
                'executed_at' => now()->toIso8601String(),
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'fill_quantity_exceeds_order');

        $this->assertDatabaseCount('fills', 0);
    }

    public function test_replaying_the_same_fill_reference_is_idempotent(): void
    {
        $investor = $this->investor();
        $this->creditWallet($investor, 1_000_000);
        $order = $this->pendingOrder($investor, 8);
        $admin = $this->createUser(['role' => 'admin']);

        $payload = [
            'order_reference' => $order->public_reference,
            'fill_reference' => 'BRK-FILL-DUP',
            'quantity' => 8,
            'price_xof' => 5000,
            'fee_xof' => 200,
            'executed_at' => now()->toIso8601String(),
        ];

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/order-execution', $payload)
            ->assertStatus(201);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/order-execution', $payload)
            ->assertStatus(200)
            ->assertJsonPath('duplicate', true);

        $this->assertDatabaseCount('fills', 1);
        $this->assertSame(1_000_000 - 40_000 - 200, $this->walletBalance($investor));
    }

    public function test_investor_cannot_record_an_execution(): void
    {
        $investor = $this->investor();
        $order = $this->pendingOrder($investor, 5);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/admin/order-execution', [
                'order_reference' => $order->public_reference,
                'fill_reference' => 'BRK-FILL-DENIED',
                'quantity' => 5,
                'price_xof' => 5000,
                'fee_xof' => 0,
                'executed_at' => now()->toIso8601String(),
            ])
            ->assertForbidden();
    }

    private function walletBalance(User $user): int
    {
        return (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $user->id)
            ->where('la.account_code', 'wallet_xof')
            ->where('la.currency', 'XOF')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');
    }
}
