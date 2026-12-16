<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WithdrawalLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function eligibleInvestor(int $walletXof = 500000): User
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
            'document_sha256' => str_repeat('b', 64),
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
            'amount_xof' => 500000,
            'currency' => 'XOF',
            'purpose' => 'general',
            'status' => 'confirmed',
            'provider_transaction_id' => 'TX-'.$investor->id,
            'confirmed_at' => now()->subMonths(8),
            'provider_verified_at' => now()->subMonths(8),
        ]);

        app(LedgerService::class)->post(
            lines: [
                ['account' => 'cash_xof', 'debit' => $walletXof, 'description' => 'Apport de test'],
                ['account' => 'wallet_xof', 'owner' => $investor, 'credit' => $walletXof, 'description' => 'Crédit de test'],
            ],
            description: 'Apport de test',
            sourceType: 'test',
            sourceId: $investor->id,
        );

        return $investor;
    }

    private function walletBalance(User $user): int
    {
        return (int) DB::table('ledger_entries as le')
            ->join('ledger_accounts as la', 'la.id', '=', 'le.ledger_account_id')
            ->where('la.owner_type', 'user')
            ->where('la.user_id', $user->id)
            ->where('la.account_code', 'wallet_xof')
            ->selectRaw('COALESCE(SUM(le.credit_amount), 0) - COALESCE(SUM(le.debit_amount), 0) as balance')
            ->value('balance');
    }

    private function bookWithdrawal(User $admin, User $investor, int $amount = 100000): string
    {
        $response = $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-request.php', [
                'user_id' => $investor->id,
                'amount_xof' => $amount,
                'idempotency_key' => (string) Str::uuid(),
                'destination_operator' => 'MTN Mobile Money',
                'destination_phone' => '+237691234567',
            ])
            ->assertStatus(202);

        return (string) $response->json('public_reference');
    }

    public function test_full_lifecycle_reserves_then_pays_out_funds(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', [
                'public_reference' => $reference,
                'reason' => 'Conditions vérifiées par le service client',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('net_amount_xof', 100000);

        $this->assertSame(400000, $this->walletBalance($investor));
        $this->assertDatabaseHas('withdrawals', [
            'public_reference' => $reference,
            'status' => 'approved',
            'net_amount_xof' => 100000,
        ]);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-execution.php', [
                'public_reference' => $reference,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'executing');

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-payment.php', [
                'public_reference' => $reference,
                'provider_reference' => 'MOMO-2026-0001',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('withdrawals', [
            'public_reference' => $reference,
            'status' => 'paid',
            'provider_reference' => 'MOMO-2026-0001',
        ]);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-reconciliation.php', [
                'public_reference' => $reference,
                'note' => 'Rapprochement mensuel',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'reconciled');
    }

    public function test_failed_payout_returns_reserved_funds(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', [
                'public_reference' => $reference,
                'reason' => 'Conditions vérifiées par le service client',
            ])
            ->assertOk();

        $this->assertSame(400000, $this->walletBalance($investor));

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-failure.php', [
                'public_reference' => $reference,
                'reason' => 'Numéro Mobile Money invalide chez l’opérateur',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'failed');

        $this->assertSame(500000, $this->walletBalance($investor));
    }

    public function test_double_approval_is_refused(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor);

        $payload = [
            'public_reference' => $reference,
            'reason' => 'Conditions vérifiées par le service client',
        ];

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', $payload)
            ->assertOk();

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', $payload)
            ->assertStatus(409)
            ->assertJsonPath('error', 'withdrawal_not_awaiting_approval');

        $this->assertSame(400000, $this->walletBalance($investor));
    }

    public function test_payment_requires_a_provider_reference(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', [
                'public_reference' => $reference,
                'reason' => 'Conditions vérifiées par le service client',
            ])
            ->assertOk();

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-payment.php', [
                'public_reference' => $reference,
            ])
            ->assertStatus(422);
    }

    public function test_back_office_cannot_approve_or_pay(): void
    {
        $investor = $this->eligibleInvestor();
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor);
        $backOffice = $this->createUser(['role' => 'back_office']);

        $this->actingAsWithActiveSession($backOffice, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', [
                'public_reference' => $reference,
                'reason' => 'Tentative non autorisée',
            ])
            ->assertStatus(403);
    }

    public function test_approval_is_refused_when_the_wallet_is_short(): void
    {
        $investor = $this->eligibleInvestor(walletXof: 10000);
        $admin = $this->createUser(['role' => 'admin']);
        $reference = $this->bookWithdrawal($admin, $investor, 100000);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/withdrawal-approval.php', [
                'public_reference' => $reference,
                'reason' => 'Conditions vérifiées par le service client',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'withdrawal_insufficient_funds');

        $this->assertDatabaseHas('withdrawals', [
            'public_reference' => $reference,
            'status' => 'requested',
        ]);
    }
}
