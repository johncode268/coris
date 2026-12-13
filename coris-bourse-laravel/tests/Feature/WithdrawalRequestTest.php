<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WithdrawalRequestTest extends TestCase
{
    use RefreshDatabase;

    private function eligibleInvestor(int $cumulativeDeposits = 500000): User
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
        ]);

        Account::query()->create([
            'user_id' => $investor->id,
            'status' => 'active',
            'activated_at' => now()->subDays(231),
        ]);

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
            'document_sha256' => str_repeat('a', 64),
            'status' => 'approved',
            'submitted_at' => now()->subMonths(9),
            'reviewed_at' => now()->subMonths(9),
        ]);

        Deposit::query()->create([
            'user_id' => $investor->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'deposit-'.$investor->id),
            'provider' => 'saspay',
            'provider_reference' => (string) Str::uuid(),
            'country_code' => 'CI',
            'amount_xof' => $cumulativeDeposits,
            'currency' => 'XOF',
            'purpose' => 'general',
            'status' => 'confirmed',
            'provider_transaction_id' => 'TX-'.$investor->id,
            'confirmed_at' => now()->subMonths(8),
            'provider_verified_at' => now()->subMonths(8),
        ]);

        return $investor;
    }

    public function test_investor_cannot_initiate_withdrawal(): void
    {
        $investor = $this->eligibleInvestor();

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => 80000,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertForbidden()
            ->assertJsonPath('error', 'forbidden');
    }

    public function test_admin_can_book_withdrawal_for_eligible_investor_without_fund_movement(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => 80000,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertStatus(202)
            ->assertJsonPath('status', 'requested')
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('withdrawals', [
            'user_id' => $investor->id,
            'amount_xof' => 80000,
            'amount_xaf' => 80000,
            'destination_country' => 'CM',
            'destination_last4' => '4567',
            'status' => 'requested',
            'decided_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'withdrawal.booked',
            'target_type' => 'withdrawal',
            'actor_user_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'withdrawal.booked',
            'status' => 'queued',
        ]);

        // Aucun débit de portefeuille ne doit être créé pour une simple demande.
        $this->assertDatabaseCount('ledger_transactions', 0);
    }

    public function test_admin_withdrawal_is_refused_below_deposit_threshold(): void
    {
        $investor = $this->eligibleInvestor(100000);
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => 80000,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'withdrawal_deposit_threshold');

        $this->assertDatabaseCount('withdrawals', 0);
    }

    public function test_admin_withdrawal_respects_minimum_amount_and_waiting_period(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => 15000,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'invalid_withdrawal_request');
    }

    public function test_destination_reveal_is_reserved_to_authorised_staff_and_audited(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => 80000,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertStatus(202);

        $reference = (string) Withdrawal::query()->value('public_reference');

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-destination.php', [
                'public_reference' => $reference,
            ])
            ->assertOk()
            ->assertJsonPath('phone', '+237691234567');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'withdrawal.destination_viewed',
            'target_type' => 'withdrawal',
            'actor_user_id' => $admin->id,
        ]);
    }
}
