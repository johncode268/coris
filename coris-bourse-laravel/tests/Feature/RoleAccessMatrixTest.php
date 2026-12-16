<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verrouille la matrice d'accès des trois niveaux du portail :
 * investisseur / administration (back-office + admin) / super-administration.
 *
 * Les tests vérifient le serveur, pas l'affichage : un rôle qui n'a pas la
 * permission reçoit 403 même s'il appelle l'URL directement.
 */
class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_with_password_without_totp(): void
    {
        $staff = $this->createUser([
            'email' => 'backoffice@example.test',
            'password' => 'MotDePasse!2345',
            'role' => 'back_office',
            'status' => 'active',
        ]);

        $this->post('/login', [
            'identifier' => $staff->email,
            'password' => 'MotDePasse!2345',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($staff);
    }

    public function test_investor_is_kept_out_of_administration_spaces(): void
    {
        $investor = $this->createUser(['role' => 'investor', 'status' => 'active']);

        $this->actingAsWithActiveSession($investor);

        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/super-admin/dashboard')->assertRedirect('/login');
        $this->get('/investor/dashboard')->assertOk();
        $this->getJson('/api/v1/data?view=admin.summary')->assertForbidden();
    }

    public function test_back_office_level(): void
    {
        $backOffice = $this->createUser(['role' => 'back_office']);

        $this->actingAsWithActiveSession($backOffice);

        // Périmètre opérationnel : KYC, utilisateurs, ordres, dépôts, retraits.
        $this->get('/admin/dashboard')->assertOk();
        $this->getJson('/api/v1/data?view=admin.summary')->assertOk();
        $this->getJson('/api/v1/data?view=admin.kyc')->assertOk();
        $this->getJson('/api/v1/data?view=admin.users')->assertOk();

        // Hors périmètre : finances, audit, réglages, personnel, super-admin.
        foreach ([
            'admin.ledger',
            'admin.financial_operations',
            'admin.settings',
            'admin.audit',
            'admin.staff',
            'super_admin.summary',
        ] as $view) {
            $this->getJson('/api/v1/data?view='.$view)->assertForbidden();
        }

        $this->get('/super-admin/dashboard')->assertRedirect('/login');
        $this->postJson('/api/v1/super-admin/settings', [])->assertForbidden();
        $this->postJson('/api/v1/admin/financial-operation', [])->assertForbidden();
    }

    public function test_admin_level(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAsWithActiveSession($admin);

        // Back-office + grand livre et opérations financières en lecture.
        $this->get('/admin/dashboard')->assertOk();
        $this->getJson('/api/v1/data?view=admin.summary')->assertOk();
        $this->getJson('/api/v1/data?view=admin.ledger')->assertOk();
        $this->getJson('/api/v1/data?view=admin.financial_operations')->assertOk();

        // Super-administration interdite.
        $this->getJson('/api/v1/data?view=super_admin.summary')->assertForbidden();
        $this->get('/super-admin/dashboard')->assertRedirect('/login');
        $this->postJson('/api/v1/super-admin/settings', [])->assertForbidden();

        // Une opération financière exige une délégation explicite : 403 sinon.
        $this->postJson('/api/v1/admin/financial-operation', [
            'operation_type' => 'deposit',
            'user_id' => 1,
            'amount_xof' => 1000,
            'reason' => 'test sans delegation',
            'idempotency_key' => '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d',
        ])->assertForbidden();
    }

    public function test_super_admin_level_has_total_access(): void
    {
        $superAdmin = $this->createUser(['role' => 'super_admin']);

        $this->actingAsWithActiveSession($superAdmin);

        $this->get('/super-admin/dashboard')->assertOk();
        $this->get('/admin/dashboard')->assertOk();

        foreach ([
            'super_admin.summary',
            'super_admin.staff',
            'super_admin.permissions',
            'super_admin.settings',
            'super_admin.audit',
            'admin.audit',
            'admin.settings',
            'admin.staff',
        ] as $view) {
            $this->getJson('/api/v1/data?view='.$view)->assertOk();
        }
    }
}
