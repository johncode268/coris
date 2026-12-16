<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\NotificationJob;
use App\Models\Withdrawal;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsSupervisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_endpoint_reports_component_states_without_financial_data(): void
    {
        $response = $this->getJson('/api/status.php');

        $response->assertOk()
            ->assertJsonPath('project', 'CORIS BOURSE')
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database_ready', true)
            ->assertJsonPath('payment_provider', 'disabled')
            ->assertJsonPath('components.database', 'ok')
            ->assertJsonPath('components.audit_chain', 'ok')
            ->assertJsonStructure([
                'components' => ['database', 'cache', 'queue', 'storage', 'audit_chain'],
                'channels' => ['email', 'sms', 'whatsapp'],
            ]);

        $this->assertStringNotContainsString('amount', (string) $response->getContent());
        $this->assertStringNotContainsString('balance', (string) $response->getContent());
    }

    public function test_reconcile_reports_disabled_provider_deposits_without_failing(): void
    {
        $user = $this->createUser();

        Deposit::query()->create([
            'user_id' => $user->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'deposit-'.Str::uuid()),
            'provider' => 'saspay',
            'provider_reference' => 'checkout-123',
            'country_code' => 'CI',
            'amount_xof' => 50_000,
            'currency' => 'XOF',
            'purpose' => 'general',
            'status' => 'pending',
        ]);

        $exit = Artisan::call('coris:reconcile');

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Dépôts réinterrogés : 1', Artisan::output());
        $this->assertDatabaseHas('audit_logs', ['action' => 'ops.reconcile.completed']);
    }

    public function test_reconcile_flags_stale_withdrawals(): void
    {
        $user = $this->createUser();

        Withdrawal::query()->create([
            'user_id' => $user->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'withdrawal-'.Str::uuid()),
            'provider' => 'manual_review',
            'amount_xof' => 30_000,
            'amount_xaf' => 30_000,
            'fx_rate' => 1,
            'fee_xof' => 0,
            'fee_bearer' => 'beneficiary',
            'destination_country' => 'CM',
            'destination_phone_ciphertext' => 'ciphertext',
            'destination_operator' => 'mtn',
            'destination_last4' => '1234',
            'status' => 'approved',
            'approved_at' => now()->subDays(5),
        ]);

        $exit = Artisan::call('coris:reconcile');

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Retraits à surveiller : 1', Artisan::output());
    }

    public function test_reconcile_fails_on_unbalanced_ledger(): void
    {
        $audit = $this->app->make(AuditService::class);
        $this->assertTrue($audit->verifyChain());

        // Transaction volontairement déséquilibrée, insérée hors du service.
        $transactionId = \DB::table('ledger_transactions')->insertGetId([
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => 'test-unbalanced',
            'description' => 'test',
            'currency' => 'XOF',
            'source_type' => 'test',
            'source_id' => null,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $accountId = \DB::table('ledger_accounts')->insertGetId([
            'owner_type' => 'system',
            'user_id' => null,
            'account_code' => 'test_unbalanced',
            'currency' => 'XOF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \DB::table('ledger_entries')->insert([
            'transaction_id' => $transactionId,
            'ledger_account_id' => $accountId,
            'debit_amount' => 100,
            'credit_amount' => 0,
            'entry_description' => 'test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, Artisan::call('coris:reconcile'));
        $this->assertStringContainsString('Transactions déséquilibrées : 1', Artisan::output());
    }

    public function test_supervise_succeeds_on_healthy_platform(): void
    {
        $exit = Artisan::call('coris:supervise');

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Chaîne d’audit valide', Artisan::output());
    }

    public function test_supervise_warns_when_notifications_are_stuck(): void
    {
        $user = $this->createUser();

        NotificationJob::query()->create([
            'user_id' => $user->id,
            'channel' => 'email',
            'template_key' => 'deposit.confirmed',
            'locale' => 'fr',
            'destination_ciphertext' => 'ciphertext',
            'payload' => [],
            'status' => 'failed',
            'attempts' => 5,
            'next_attempt_at' => null,
            'created_at' => now()->subHours(2),
        ]);

        $exit = Artisan::call('coris:supervise');

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('notification(s) en échec définitif', Artisan::output());
    }
}
