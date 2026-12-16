<?php

namespace Tests\Feature;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperAdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_change_global_settings(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin)
            ->postJson('/api/v1/super-admin/settings.php', [
                'setting_key' => 'withdrawal_wait_days',
                'setting_value' => 12,
                'reason' => 'Tentative non autorisée',
            ])
            ->assertForbidden()
            ->assertJsonPath('error', 'forbidden');
    }

    public function test_super_admin_cannot_change_the_fixed_activation_amount(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);
        DB::table('settings')->insert([
            'setting_key' => 'activation_deposit_xof',
            'setting_value' => '120000',
            'value_type' => 'integer',
            'updated_at' => now(),
        ]);

        $this->actingAsWithActiveSession($superAdmin)
            ->postJson('/api/v1/super-admin/settings.php', [
                'setting_key' => 'activation_deposit_xof',
                'setting_value' => 120000,
                'reason' => 'Montant déjà configuré',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('error', 'invalid_setting');

        $this->assertSame(100000, app(SettingsService::class)->activationDepositXof());
        $this->assertDatabaseHas('settings', [
            'setting_key' => 'activation_deposit_xof',
            'setting_value' => '120000',
        ]);
    }
}
