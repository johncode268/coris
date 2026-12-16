<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\KycSubmission;
use App\Models\MarketQuote;
use App\Models\NotificationJob;
use App\Models\Order;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\NotificationService;
use App\Support\Crypto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderTransmissionAndMessagingTest extends TestCase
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

    private function instrument(string $symbol = 'SNTS', int $price = 5000): Instrument
    {
        $instrument = Instrument::query()->create([
            'symbol' => $symbol,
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
            'price_xof' => $price,
            'previous_price_xof' => $price,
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
            description: 'Crédit de test transmission',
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

    public function test_order_is_refused_when_market_session_is_closed(): void
    {
        config(['coris.trading.session.enforce' => true]);
        $this->travelTo(Carbon::parse('2026-12-19 10:00:00', 'Africa/Ouagadougou'));

        $investor = $this->approvedInvestor();
        $this->instrument();
        $this->creditWallet($investor, 1_000_000);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('error', 'market_closed');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_below_configured_minimum_is_refused(): void
    {
        config(['coris.trading.minimum_order_xof' => 100_000]);

        $investor = $this->approvedInvestor();
        $this->instrument('SNTS', 5000);
        $this->creditWallet($investor, 1_000_000);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('error', 'order_below_minimum');
    }

    public function test_open_order_limit_is_enforced(): void
    {
        config(['coris.trading.max_open_orders_per_user' => 1]);

        $investor = $this->approvedInvestor();
        $instrument = $this->instrument('SNTS', 5000);
        $this->creditWallet($investor, 1_000_000);

        Order::query()->create([
            'user_id' => $investor->id,
            'instrument_id' => $instrument->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'existing-'.$investor->id),
            'side' => 'buy',
            'order_type' => 'market',
            'quantity' => 1,
            'reference_price_xof' => 5000,
            'estimated_fee_xof' => 0,
            'status' => 'pending',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload(['quantity' => 10]))
            ->assertStatus(409)
            ->assertJsonPath('error', 'too_many_open_orders');
    }

    public function test_order_stays_pending_when_broker_is_disabled(): void
    {
        $investor = $this->approvedInvestor();
        $this->instrument();
        $this->creditWallet($investor, 1_000_000);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('orders', ['status' => 'pending', 'broker_reference' => null]);
    }

    public function test_enabled_broker_marks_order_submitted_with_reference(): void
    {
        config([
            'coris.broker.enabled' => true,
            'coris.broker.base_url' => 'https://broker.test',
            'coris.broker.submit_path' => '/orders',
        ]);

        Http::fake([
            'broker.test/*' => Http::response(['reference' => 'BRK-42'], 201),
        ]);

        $investor = $this->approvedInvestor();
        $this->instrument();
        $this->creditWallet($investor, 1_000_000);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'submitted');

        $this->assertDatabaseHas('orders', [
            'user_id' => $investor->id,
            'status' => 'submitted',
            'broker_reference' => 'BRK-42',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.transmitted']);
    }

    public function test_broker_failure_keeps_order_pending_and_audits_error(): void
    {
        config([
            'coris.broker.enabled' => true,
            'coris.broker.base_url' => 'https://broker.test',
        ]);

        Http::fake([
            'broker.test/*' => Http::response(['error' => 'down'], 500),
        ]);

        $investor = $this->approvedInvestor();
        $this->instrument();
        $this->creditWallet($investor, 1_000_000);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $order = Order::query()->where('user_id', $investor->id)->firstOrFail();

        $this->assertSame('pending', $order->status?->value);
        $this->assertNotNull($order->transmission_error);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.transmission_failed']);
    }

    public function test_orders_export_writes_csv_file(): void
    {
        $investor = $this->approvedInvestor();
        $instrument = $this->instrument();

        Order::query()->create([
            'user_id' => $investor->id,
            'instrument_id' => $instrument->id,
            'public_reference' => '11111111-1111-4111-8111-111111111111',
            'idempotency_key' => hash('sha256', 'export-'.$investor->id),
            'side' => 'buy',
            'order_type' => 'market',
            'quantity' => 4,
            'reference_price_xof' => 5000,
            'estimated_fee_xof' => 100,
            'status' => 'pending',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'coris-orders-').'.csv';

        $this->artisan('coris:orders-export', ['--path' => $path])
            ->expectsOutputToContain('1 ordre(s) exporté(s)')
            ->assertSuccessful();

        $csv = (string) file_get_contents($path);
        @unlink($path);

        $this->assertStringContainsString('order_reference,symbol,side,order_type', $csv);
        $this->assertStringContainsString('11111111-1111-4111-8111-111111111111,SNTS,buy,market,4', $csv);
    }

    public function test_fills_import_dry_run_does_not_write(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'coris-fills-').'.csv';
        file_put_contents($path, implode("\n", [
            'order_reference,fill_reference,quantity,price_xof,fee_xof,executed_at',
            '11111111-1111-4111-8111-111111111111,BRK-1,4,5000,100,2026-12-16T10:00:00Z',
        ]));

        $this->artisan('coris:fills-import', ['--path' => $path])
            ->expectsOutputToContain('Mode lecture seule')
            ->assertSuccessful();

        @unlink($path);

        $this->assertDatabaseCount('fills', 0);
    }

    public function test_sms_notification_is_queued_on_phone_and_sent_via_http_provider(): void
    {
        config([
            'coris.notifications.sms' => 'http',
            'coris.messaging.sms.url' => 'https://sms.test/send',
            'coris.messaging.sms.body' => '{"to":"{to}","message":"{message}"}',
        ]);

        Http::fake(['sms.test/*' => Http::response([], 202)]);

        $investor = $this->createUser([
            'phone_e164' => '+22670000000',
        ]);

        $job = $this->app->make(NotificationService::class)
            ->queue($investor, 'deposit.confirmed', ['public_reference' => 'REF-1'], null, 'sms');

        $this->assertSame('sms', $job->channel);

        $this->artisan('coris:send-notifications')->assertSuccessful();

        $this->assertSame('sent', $job->refresh()->status);

        Http::assertSent(fn ($request) => $request->url() === 'https://sms.test/send'
            && str_contains($request->body(), '"to":"+22670000000"'));
    }

    public function test_sms_notification_fails_explicitly_without_provider(): void
    {
        $investor = $this->createUser(['phone_e164' => '+22670000000']);

        $job = NotificationJob::query()->create([
            'user_id' => $investor->id,
            'channel' => 'sms',
            'template_key' => 'deposit.confirmed',
            'locale' => 'fr',
            'destination_ciphertext' => Crypto::encrypt('+22670000000'),
            'payload' => ['public_reference' => 'REF-2'],
            'status' => 'queued',
            'attempts' => 0,
            'next_attempt_at' => now(),
        ]);

        $this->artisan('coris:send-notifications')->assertSuccessful();

        $job->refresh();

        $this->assertSame('queued', $job->status);
        $this->assertSame(1, $job->attempts);
        $this->assertSame('channel_not_configured', $job->last_error);
    }
}
