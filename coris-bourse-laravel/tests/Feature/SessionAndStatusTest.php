<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAndStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_session_endpoint_exposes_csrf_token(): void
    {
        $response = $this->getJson('/api/v1/session.php');

        $response->assertOk()
            ->assertJsonPath('authenticated', false)
            ->assertJsonStructure(['csrf', 'authenticated', 'user']);

        $this->assertNotEmpty($response->json('csrf'));
    }

    public function test_status_endpoint_reports_database_ready(): void
    {
        $this->getJson('/api/status.php')
            ->assertOk()
            ->assertJsonPath('project', 'CORIS BOURSE')
            ->assertJsonPath('database_ready', true)
            ->assertJsonPath('payment_provider', 'disabled');
    }

    public function test_unknown_data_view_returns_404(): void
    {
        $this->getJson('/api/v1/data.php?view=inconnue')
            ->assertNotFound()
            ->assertJsonPath('error', 'view_not_found');
    }
}
