<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivationOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_investor_without_confirmed_activation_cannot_access_the_portal_or_investor_actions(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'activation_pending',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->get('/investor/dashboard')
            ->assertRedirect('/investor/activation');

        $this->actingAsWithActiveSession($investor)
            ->getJson('/api/v1/data.php?view=investor.summary')
            ->assertForbidden()
            ->assertJsonPath('error', 'activation_required');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/deposits.php', [])
            ->assertForbidden()
            ->assertJsonPath('error', 'activation_required');

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/orders.php', [])
            ->assertForbidden()
            ->assertJsonPath('error', 'activation_required');
    }

    public function test_investor_can_open_activation_page_before_deposit_confirmation(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'activation_pending',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->get('/investor/activation')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->component('Portal/Activation'),
            );

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/phone.php', ['phone_e164' => '+2250799999999'])
            ->assertOk();

        $this->assertSame('+2250799999999', $investor->refresh()->phone_e164);
    }
}
