<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperAdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function seedActivationSetting(): void
    {
        DB::table('settings')->insert([
            'setting_key' => 'activation_deposit_xof',
            'setting_value' => '100000',
            'value_type' => 'integer',
            'updated_at' => now(),
        ]);
    }

    public function test_admin_cannot_change_global_settings(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $this->seedActivationSetting();

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->postJson('/api/v1/super-admin/settings.php', [
                'setting_key' => 'activation_deposit_xof',
                'setting_value' => 120000,
                'reason' => 'Tentative non autorisée',
            ])
            ->assertForbidden()
            ->assertJsonPath('error', 'forbidden');
    }

    public function test_super_admin_can_update_setting_with_history_and_audit(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $this->seedActivationSetting();

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/super-admin/settings.php', [
                'setting_key' => 'activation_deposit_xof',
                'setting_value' => 120000,
                'reason' => 'Ajustement validé par le comité',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('settings', [
            'setting_key' => 'activation_deposit_xof',
            'setting_value' => '120000',
            'updated_by' => $superAdmin->id,
        ]);

        $this->assertDatabaseHas('setting_history', [
            'setting_key' => 'activation_deposit_xof',
            'old_value' => '100000',
            'new_value' => '120000',
            'changed_by' => $superAdmin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.updated',
            'target_type' => 'setting',
            'target_id' => 'activation_deposit_xof',
            'actor_user_id' => $superAdmin->id,
        ]);
    }

    public function test_out_of_range_value_is_rejected(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        $this->seedActivationSetting();

        $this->actingAsWithActiveSession($superAdmin, mfaVerified: true)
            ->postJson('/api/v1/super-admin/settings.php', [
                'setting_key' => 'activation_deposit_xof',
                'setting_value' => 5000,
                'reason' => 'Valeur volontairement hors limites',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'setting_out_of_range');

        $this->assertDatabaseHas('settings', [
            'setting_key' => 'activation_deposit_xof',
            'setting_value' => '100000',
        ]);
    }
}
