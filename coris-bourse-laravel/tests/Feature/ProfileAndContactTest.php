<?php

namespace Tests\Feature;

use App\Models\ContactRequest;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileAndContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_investor_updates_name_and_language(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/profile', [
                'full_name' => 'Awa Traoré',
                'preferred_language' => 'en',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('profile.full_name', 'Awa Traoré');

        $this->assertDatabaseHas('users', [
            'id' => $investor->id,
            'full_name' => 'Awa Traoré',
            'preferred_language' => 'en',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'profile.updated']);
    }

    public function test_profile_rejects_invalid_language(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/profile', [
                'full_name' => 'Awa Traoré',
                'preferred_language' => 'de',
            ])
            ->assertUnprocessable();
    }

    public function test_password_change_requires_current_password(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/change-password', [
                'current_password' => 'MauvaisMotDePasse!1',
                'password' => 'NouveauMotDePasse!9876',
                'password_confirmation' => 'NouveauMotDePasse!9876',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'profile_current_password_invalid');
    }

    public function test_password_change_revokes_other_sessions(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
            'password' => Hash::make('MotDePasse!2345'),
        ]);

        $other = UserSession::query()->create([
            'user_id' => $investor->id,
            'session_token_hash' => hash('sha256', 'other-session'),
            'last_activity_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/change-password', [
                'current_password' => 'MotDePasse!2345',
                'password' => 'NouveauMotDePasse!9876',
                'password_confirmation' => 'NouveauMotDePasse!9876',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertNotNull($other->refresh()->revoked_at);
        $this->assertTrue(Hash::check('NouveauMotDePasse!9876', (string) $investor->refresh()->password));
    }

    public function test_phone_change_endpoint_is_removed(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/profile-phone', [
                'phone_e164' => '+22670000000',
            ])
            ->assertNotFound();
    }

    public function test_investor_can_add_a_missing_phone_once(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'created',
            'phone_e164' => null,
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/phone', ['phone_e164' => '+2250700000000'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('users', [
            'id' => $investor->id,
            'phone_e164' => '+2250700000000',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'profile.phone_added']);

        $this->postJson('/api/v1/investor/phone', ['phone_e164' => '+2250700000001'])
            ->assertStatus(409)
            ->assertJsonPath('error', 'profile_phone_already_set');

        $this->assertSame('+2250700000000', $investor->refresh()->phone_e164);
    }

    public function test_initial_phone_must_be_unique_and_in_e164_format(): void
    {
        $existing = $this->createUser(['phone_e164' => '+2250700000000']);
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'created',
            'phone_e164' => null,
        ]);

        $this->actingAsWithActiveSession($investor)
            ->postJson('/api/v1/investor/phone', ['phone_e164' => $existing->phone_e164])
            ->assertStatus(409)
            ->assertJsonPath('error', 'profile_phone_taken');

        $this->postJson('/api/v1/investor/phone', ['phone_e164' => '22570000000'])
            ->assertUnprocessable();
    }

    public function test_public_contact_is_persisted_and_referenced(): void
    {
        $response = $this->postJson('/api/v1/public/contact', [
            'full_name' => 'Client Test',
            'email' => 'client@example.test',
            'phone_e164' => '+22670000000',
            'category' => 'reclamation',
            'subject' => 'Question sur mon compte',
            'message' => 'Bonjour, je souhaite des précisions sur mon dossier.',
            'locale' => 'fr',
        ]);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['reference']);

        $this->assertDatabaseHas('contact_requests', [
            'email' => 'client@example.test',
            'status' => 'new',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'contact.received']);
    }

    public function test_duplicate_contact_is_throttled(): void
    {
        $payload = [
            'full_name' => 'Client Test',
            'email' => 'client@example.test',
            'category' => 'information',
            'subject' => 'Demande',
            'message' => 'Message suffisamment long pour la validation.',
        ];

        $this->postJson('/api/v1/public/contact', $payload)->assertCreated();
        $this->postJson('/api/v1/public/contact', $payload)
            ->assertStatus(429)
            ->assertJsonPath('error', 'contact_duplicate');
    }

    public function test_back_office_reads_contact_requests(): void
    {
        $backOffice = $this->createUser(['role' => 'back_office']);

        $this->actingAsWithActiveSession($backOffice)
            ->getJson('/api/v1/data.php?view=admin.requests')
            ->assertOk()
            ->assertJsonPath('view', 'admin.requests');
    }

    public function test_contact_status_follows_allowed_transitions(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $contact = ContactRequest::query()->create([
            'public_reference' => (string) Str::uuid(),
            'full_name' => 'Client Test',
            'email' => 'client@example.test',
            'category' => 'information',
            'subject' => 'Demande',
            'message' => 'Message de test.',
            'status' => 'new',
            'locale' => 'fr',
        ]);

        $this->actingAsWithActiveSession($admin)
            ->postJson('/api/v1/admin/contact-status', [
                'reference' => $contact->public_reference,
                'status' => 'acknowledged',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'acknowledged');

        $this->actingAsWithActiveSession($admin)
            ->postJson('/api/v1/admin/contact-status', [
                'reference' => $contact->public_reference,
                'status' => 'resolved',
                'resolution' => 'Réponse envoyée au client.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'resolved');

        $this->actingAsWithActiveSession($admin)
            ->postJson('/api/v1/admin/contact-status', [
                'reference' => $contact->public_reference,
                'status' => 'acknowledged',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'contact_status_transition_invalid');
    }
}
