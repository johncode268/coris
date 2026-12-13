<?php

namespace Tests\Feature;

use App\Models\AdminPermissionGrant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminFinancialOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function investor(): User
    {
        return $this->createUser(['role' => 'investor', 'status' => 'active']);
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'operation_type' => 'deposit',
            'amount_xof' => 100000,
            'reason' => 'Versement de contrôle validé par la direction',
            'idempotency_key' => (string) Str::uuid(),
        ], $overrides);
    }

    public function test_super_admin_can_deposit_and_withdraw_on_investor_account(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $investor = $this->investor();

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'user_id' => $investor->id,
                'amount_xof' => 120000,
            ]))
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('operation.simulated', true);

        $this->assertSame(120000, $this->walletBalance($investor->id));

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'operation_type' => 'withdrawal',
                'user_id' => $investor->id,
                'amount_xof' => 45000,
            ]))
            ->assertStatus(201);

        $this->assertSame(75000, $this->walletBalance($investor->id));

        $this->assertDatabaseCount('admin_financial_operations', 2);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.finance.deposit',
            'target_type' => 'admin_financial_operation',
            'actor_user_id' => $superAdmin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.finance.withdrawal',
            'target_type' => 'admin_financial_operation',
            'actor_user_id' => $superAdmin->id,
        ]);
        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'admin.finance.deposit',
        ]);
    }

    public function test_withdrawal_is_refused_when_wallet_balance_is_insufficient(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $investor = $this->investor();

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'operation_type' => 'withdrawal',
                'user_id' => $investor->id,
                'amount_xof' => 10000,
            ]))
            ->assertStatus(409)
            ->assertJsonPath('error', 'insufficient_wallet_balance');

        $this->assertDatabaseCount('admin_financial_operations', 0);
        $this->assertSame(0, $this->walletBalance($investor->id));
    }

    public function test_admin_without_delegation_cannot_execute_financial_operation(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $investor = $this->investor();

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'user_id' => $investor->id,
            ]))
            ->assertStatus(403)
            ->assertJsonPath('error', 'permission_denied');
    }

    public function test_delegated_permission_respects_amount_limit_and_expiry(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $admin = $this->createUser(['role' => 'admin']);
        $investor = $this->investor();

        AdminPermissionGrant::query()->create([
            'admin_user_id' => $admin->id,
            'permission_code' => 'admin.financial.deposit',
            'max_amount_xof' => 50000,
            'enabled' => true,
            'expires_at' => now()->addDay(),
            'granted_by' => $superAdmin->id,
        ]);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'user_id' => $investor->id,
                'amount_xof' => 60000,
            ]))
            ->assertStatus(403)
            ->assertJsonPath('error', 'amount_exceeds_delegation');

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'user_id' => $investor->id,
                'amount_xof' => 30000,
            ]))
            ->assertStatus(201);

        $this->assertSame(30000, $this->walletBalance($investor->id));

        // Une délégation expirée n'ouvre plus aucun droit.
        AdminPermissionGrant::query()->where('admin_user_id', $admin->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload([
                'user_id' => $investor->id,
                'amount_xof' => 10000,
            ]))
            ->assertStatus(403)
            ->assertJsonPath('error', 'permission_denied');
    }

    public function test_operation_is_idempotent_and_reserved_to_staff_with_mfa(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $investor = $this->investor();
        $payload = $this->payload(['user_id' => $investor->id]);

        $first = $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $payload)
            ->assertStatus(201)
            ->json('operation.public_reference');

        $second = $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/admin/financial-operation.php', $payload)
            ->assertStatus(201)
            ->json('operation.public_reference');

        $this->assertSame($first, $second);
        $this->assertDatabaseCount('admin_financial_operations', 1);
        $this->assertSame(100000, $this->walletBalance($investor->id));

        // Sans élévation MFA récente, l'écriture est refusée.
        $this->actingAsWithActiveSession($superAdmin)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload(['user_id' => $investor->id]))
            ->assertStatus(403)
            ->assertJsonPath('error', 'mfa_required');
    }

    public function test_investor_cannot_execute_admin_financial_operation(): void
    {
        $investor = $this->investor();

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/admin/financial-operation.php', $this->payload(['user_id' => $investor->id]))
            ->assertStatus(403)
            ->assertJsonPath('error', 'forbidden');
    }
}
