<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_cannot_read_investor_summary(): void
    {
        $this->getJson('/api/v1/data.php?view=investor.summary')
            ->assertUnauthorized()
            ->assertJsonPath('error', 'authentication_required');
    }

    public function test_investor_can_read_own_summary(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->getJson('/api/v1/data.php?view=investor.summary')
            ->assertOk()
            ->assertJsonPath('view', 'investor.summary')
            ->assertJsonStructure(['metrics', 'rows', 'page', 'page_size', 'total']);
    }

    public function test_investor_cannot_read_admin_summary(): void
    {
        $investor = $this->createUser(['role' => 'investor']);

        $this->actingAsWithActiveSession($investor)
            ->getJson('/api/v1/data.php?view=admin.summary')
            ->assertForbidden()
            ->assertJsonPath('error', 'permission_denied');
    }

    public function test_admin_data_requires_recent_mfa(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin)
            ->getJson('/api/v1/data.php?view=admin.summary')
            ->assertForbidden()
            ->assertJsonPath('error', 'mfa_required');
    }

    public function test_admin_with_recent_mfa_can_read_dashboard(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin, mfaVerified: true)
            ->getJson('/api/v1/data.php?view=admin.summary')
            ->assertOk()
            ->assertJsonPath('view', 'admin.summary');
    }

    public function test_back_office_cannot_read_admin_ledger(): void
    {
        $backOffice = $this->createUser(['role' => 'back_office']);

        $this->actingAsWithActiveSession($backOffice, mfaVerified: true)
            ->getJson('/api/v1/data.php?view=admin.ledger')
            ->assertForbidden()
            ->assertJsonPath('error', 'permission_denied');
    }
}
