<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActivationRefundTest extends TestCase
{
    use RefreshDatabase;

    private function activationDeposit(User $investor): Deposit
    {
        return Deposit::query()->create([
            'user_id' => $investor->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'activation-'.$investor->id),
            'provider' => 'saspay',
            'provider_reference' => (string) Str::uuid(),
            'country_code' => 'CI',
            'amount_xof' => 100000,
            'activation_required_xof' => 100000,
            'currency' => 'XOF',
            'purpose' => 'activation',
            'status' => 'confirmed',
            'provider_transaction_id' => 'ACT-'.$investor->id,
            'confirmed_at' => now()->subDay(),
            'provider_verified_at' => now()->subDay(),
        ]);
    }

    private function systemBalance(string $code): int
    {
        $account = LedgerAccount::query()
            ->where('owner_type', 'system')
            ->where('account_code', $code)
            ->where('currency', 'XOF')
            ->first();

        if ($account === null) {
            return 0;
        }

        $totals = DB::table('ledger_entries')
            ->where('ledger_account_id', $account->id)
            ->selectRaw('COALESCE(SUM(debit_amount), 0) as debit, COALESCE(SUM(credit_amount), 0) as credit')
            ->first();

        return (int) $totals->credit - (int) $totals->debit;
    }

    public function test_refund_is_refused_when_the_feature_is_disabled(): void
    {
        $investor = $this->createUser(['role' => 'investor']);
        $deposit = $this->activationDeposit($investor);
        $superAdmin = $this->createUser(['role' => 'super_admin']);

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/activation-refund.php', [
                'public_reference' => $deposit->public_reference,
                'provider_reference' => 'MOMO-REFUND-1',
                'reason' => 'Rejet du dossier KYC confirmé par le client',
            ])
            ->assertStatus(503)
            ->assertJsonPath('error', 'activation_refund_disabled');

        $this->assertDatabaseHas('deposits', [
            'id' => $deposit->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_super_admin_can_refund_a_confirmed_activation_deposit(): void
    {
        config(['coris.activation.refund_enabled' => true]);

        $investor = $this->createUser(['role' => 'investor']);
        $deposit = $this->activationDeposit($investor);
        $superAdmin = $this->createUser(['role' => 'super_admin']);

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/activation-refund.php', [
                'public_reference' => $deposit->public_reference,
                'provider_reference' => 'MOMO-REFUND-1',
                'reason' => 'Rejet du dossier KYC confirmé par le client',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'refunded');

        $this->assertDatabaseHas('deposits', [
            'id' => $deposit->id,
            'status' => 'refunded',
            'refund_reference' => 'MOMO-REFUND-1',
        ]);

        $this->assertSame(-100000, $this->systemBalance('manager_activation_revenue_xof'));
        $this->assertSame(100000, $this->systemBalance('cash_xof'));
    }

    public function test_admin_cannot_refund_an_activation_deposit(): void
    {
        config(['coris.activation.refund_enabled' => true]);

        $investor = $this->createUser(['role' => 'investor']);
        $deposit = $this->activationDeposit($investor);
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/activation-refund.php', [
                'public_reference' => $deposit->public_reference,
                'provider_reference' => 'MOMO-REFUND-1',
                'reason' => 'Tentative non autorisée',
            ])
            ->assertStatus(403);
    }

    public function test_a_general_deposit_cannot_be_refunded(): void
    {
        config(['coris.activation.refund_enabled' => true]);

        $investor = $this->createUser(['role' => 'investor']);
        $deposit = $this->activationDeposit($investor);
        $deposit->forceFill(['purpose' => 'general'])->save();
        $superAdmin = $this->createUser(['role' => 'super_admin']);

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/activation-refund.php', [
                'public_reference' => $deposit->public_reference,
                'provider_reference' => 'MOMO-REFUND-1',
                'reason' => 'Ce dépôt n’est pas un dépôt d’activation',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'refund_not_applicable');
    }
}
