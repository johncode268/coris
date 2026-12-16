<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Services\ActivationPaymentService;
use App\Services\PaymentServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DepositFlowTest extends TestCase
{
    use RefreshDatabase;

    private function deposit(User $user, string $purpose, int $amount, int $activationRequired = 0): Deposit
    {
        return Deposit::query()->create([
            'user_id' => $user->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', $purpose.'-'.$user->id.'-'.$amount),
            'provider' => 'saspay',
            'country_code' => 'CI',
            'amount_xof' => $amount,
            'activation_required_xof' => $activationRequired,
            'currency' => 'XOF',
            'purpose' => $purpose,
            'status' => 'initiated',
        ]);
    }

    private function walletBalance(int $userId): int
    {
        return (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $userId)
            ->where('la.account_code', 'wallet_xof')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');
    }

    public function test_general_deposit_endpoint_fails_closed_while_provider_is_disabled(): void
    {
        config([
            'coris.saspay.enabled' => false,
            'coris.saspay.xof_confirmed' => false,
        ]);

        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
            'phone_e164' => '+2250700000000',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/deposits.php', [
                'amount_xof' => 50000,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertStatus(503)
            ->assertJsonPath('error', 'payment_provider_unavailable');

        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_activation_payment_requires_a_phone_number(): void
    {
        config([
            'coris.saspay.enabled' => true,
            'coris.saspay.xof_confirmed' => true,
            'coris.saspay.secret_key' => 'sk_test_local',
            'coris.saspay.base_url' => 'https://sandbox-api.saspay.me/api/v1',
        ]);

        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'created',
            'phone_e164' => null,
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/activation-payment', [
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'payment_phone_required');

        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_activation_payment_retry_reuses_reserved_deposit_after_provider_failure(): void
    {
        config([
            'coris.saspay.enabled' => true,
            'coris.saspay.xof_confirmed' => true,
            'coris.saspay.secret_key' => 'sk_test_local',
            'coris.saspay.base_url' => 'https://sandbox-api.saspay.me/api/v1',
        ]);
        Http::fakeSequence('sandbox-api.saspay.me/*')
            ->push(['success' => false, 'error' => ['code' => 'unavailable']], 503)
            ->push([
                'success' => true,
                'data' => [
                    'id' => 'checkout-session-retry',
                    'checkout_url' => 'https://checkout.saspay.me/session/retry',
                    'status' => 'PENDING',
                ],
            ]);

        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'activation_pending',
            'phone_e164' => '+2250700000000',
        ]);
        $service = $this->app->make(ActivationPaymentService::class);

        try {
            $service->start($investor, (string) Str::uuid());
            $this->fail('The provider failure should be surfaced to the caller.');
        } catch (PaymentServiceException $error) {
            $this->assertSame('payment_provider_unavailable', $error->errorCode);
        }

        $reserved = Deposit::query()->where('user_id', $investor->id)->firstOrFail();
        $this->assertSame('initiated', $reserved->status->value);

        $payment = $service->start($investor, (string) Str::uuid());

        $this->assertSame($reserved->public_reference, $payment['public_reference']);
        $this->assertSame('https://checkout.saspay.me/session/retry', $payment['checkout_url']);
        $this->assertDatabaseCount('deposits', 1);
        Http::assertSentCount(2);
    }

    public function test_server_status_check_confirms_activation_using_checkout_reference(): void
    {
        config([
            'coris.saspay.enabled' => true,
            'coris.saspay.xof_confirmed' => true,
            'coris.saspay.secret_key' => 'sk_test_local',
            'coris.saspay.base_url' => 'https://sandbox-api.saspay.me/api/v1',
        ]);
        Http::fakeSequence('sandbox-api.saspay.me/*')
            ->push([
                'success' => true,
                'data' => [
                    'status' => 'COMPLETED',
                    'transaction_id' => 'transaction-status-123',
                ],
            ])
            ->push([
                'success' => true,
                'data' => [
                    'id' => 'transaction-status-123',
                    'status' => 'SUCCESS',
                    'requested_amount' => 100000,
                    'currency' => 'XOF',
                ],
            ]);

        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'activation_pending',
            'phone_e164' => '+2250700000000',
        ]);
        $deposit = $this->deposit($investor, 'activation', 100000, 100000);
        $deposit->forceFill([
            'provider_reference' => 'checkout-session-status-123',
            'checkout_url' => 'https://checkout.saspay.me/session/status-123',
            'status' => 'pending',
        ])->save();

        $this->actingAsWithActiveSession($investor)
            ->getJson('/api/v1/investor/activation-payment-status.php?reference='.$deposit->public_reference)
            ->assertOk()
            ->assertJsonPath('status', 'confirmed');

        $this->assertSame('active', $investor->refresh()->status->value);
        Http::assertSentCount(2);
    }

    public function test_activation_revenue_is_recognized_on_provider_confirmation_before_kyc(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'activation_pending']);
        $deposit = $this->deposit($investor, 'activation', 100000, 100000);

        $result = $this->app->make(ActivationPaymentService::class)->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: 'confirmed',
            transactionId: 'ACT-'.Str::uuid(),
            providerReference: $deposit->public_reference,
            amountXof: 100000,
            currency: 'XOF',
        );

        $this->assertSame('confirmed', $result['status']);
        $this->assertFalse($result['duplicate']);

        $this->assertDatabaseHas('ledger_transactions', [
            'source_type' => 'activation_deposit_revenue',
            'source_id' => $deposit->id,
            'currency' => 'XOF',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'finance.activation_revenue.recognized',
            'target_type' => 'deposit',
        ]);

        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'deposit.confirmed',
            'status' => 'queued',
        ]);

        // Aucun crédit du portefeuille client : le dépôt d'activation est une recette.
        $this->assertSame(0, $this->walletBalance($investor->id));
        $this->assertSame('active', $investor->refresh()->status->value);

        $this->actingAsWithActiveSession($investor)
            ->get('/investor/dashboard')
            ->assertOk();
    }

    public function test_confirmed_general_deposit_credits_wallet_once(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);
        $deposit = $this->deposit($investor, 'general', 75000);

        $service = $this->app->make(ActivationPaymentService::class);

        $first = $service->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: 'confirmed',
            transactionId: 'TX-'.Str::uuid(),
            providerReference: $deposit->public_reference,
            amountXof: 75000,
            currency: 'XOF',
        );

        $this->assertFalse($first['duplicate']);
        $this->assertSame(75000, $this->walletBalance($investor->id));

        $second = $service->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: 'confirmed',
            transactionId: $deposit->refresh()->provider_transaction_id,
            providerReference: $deposit->public_reference,
            amountXof: 75000,
            currency: 'XOF',
        );

        $this->assertTrue($second['duplicate']);
        $this->assertSame(75000, $this->walletBalance($investor->id));
        $this->assertSame(1, DB::table('ledger_transactions')->where('source_type', 'general_deposit_wallet')->count());
    }

    public function test_confirmed_event_with_wrong_amount_is_rejected_without_credit(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);
        $deposit = $this->deposit($investor, 'general', 50000);

        $result = $this->app->make(ActivationPaymentService::class)->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: 'confirmed',
            transactionId: 'TX-'.Str::uuid(),
            providerReference: $deposit->public_reference,
            amountXof: 90000,
            currency: 'XOF',
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertSame('payment_terms_mismatch', $result['reason']);
        $this->assertSame('initiated', $deposit->refresh()->status->value);
        $this->assertSame(0, $this->walletBalance($investor->id));
    }

    public function test_activation_confirmation_rejects_a_non_fixed_amount(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'activation_pending']);
        $deposit = $this->deposit($investor, 'activation', 150000, 150000);

        $result = $this->app->make(ActivationPaymentService::class)->applyVerifiedEvent(
            publicReference: $deposit->public_reference,
            status: 'confirmed',
            transactionId: 'ACT-'.Str::uuid(),
            providerReference: $deposit->public_reference,
            amountXof: 150000,
            currency: 'XOF',
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertSame('payment_terms_mismatch', $result['reason']);
        $this->assertSame('initiated', $deposit->refresh()->status->value);
        $this->assertSame('activation_pending', $investor->refresh()->status->value);
        $this->assertDatabaseMissing('ledger_transactions', [
            'source_type' => 'activation_deposit_revenue',
            'source_id' => $deposit->id,
        ]);
    }

    public function test_deposit_status_is_not_exposed_for_another_user(): void
    {
        $owner = $this->createUser(['role' => 'investor', 'status' => 'active']);
        $other = $this->createUser(['role' => 'investor', 'status' => 'active']);
        $deposit = $this->deposit($owner, 'general', 25000);

        $this->actingAsWithActiveSession($other)
            ->getJson('/api/v1/investor/deposits-status.php?reference='.$deposit->public_reference)
            ->assertStatus(404)
            ->assertJsonPath('error', 'deposit_not_found');
    }
}
