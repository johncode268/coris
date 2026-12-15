<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicContentController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_clean_url_requires_authentication(): void
    {
        $this->assertNotEmpty(PageController::PAGES);

        foreach (PageController::PAGES as $url => [$pageKey, $title, $section]) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_investor_clean_urls_render_the_react_portal(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
        ]);

        $this->actingAsWithActiveSession($investor);

        foreach (PageController::PAGES as $url => [$pageKey, $title, $section]) {
            if (! str_starts_with($url, '/investor/')) {
                continue;
            }

            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('data-page', false);
            $response->assertSee($pageKey, false);
        }
    }

    public function test_administration_clean_urls_render_for_staff_roles(): void
    {
        // Pages réservées au super-administrateur dans l'espace /admin.
        $superAdminOnly = ['/admin/audit', '/admin/settings', '/admin/staff'];

        $admin = $this->createUser([
            'role' => Role::Admin->value,
            'status' => 'active',
            'totp_enabled' => true,
        ]);

        $this->actingAsWithActiveSession($admin);

        foreach (PageController::PAGES as $url => [$pageKey, $title, $section]) {
            if (! str_starts_with($url, '/admin/')) {
                continue;
            }

            if (in_array($url, $superAdminOnly, true)) {
                // La permission est appliquée dès le rendu de la coquille.
                $this->get($url)->assertForbidden();

                continue;
            }

            $this->get($url)->assertOk()->assertSee('data-page', false);
        }

        $superAdmin = $this->createUser([
            'role' => Role::SuperAdmin->value,
            'status' => 'active',
            'totp_enabled' => true,
        ]);

        $this->actingAsWithActiveSession($superAdmin);

        foreach (PageController::PAGES as $url => [$pageKey, $title, $section]) {
            if (! str_starts_with($url, '/admin/') && ! str_starts_with($url, '/super-admin/')) {
                continue;
            }

            $this->get($url)->assertOk()->assertSee('data-page', false);
        }
    }

    public function test_back_office_cannot_open_reserved_administration_pages(): void
    {
        $backOffice = $this->createUser([
            'role' => Role::BackOffice->value,
            'status' => 'active',
            'totp_enabled' => true,
        ]);

        $this->actingAsWithActiveSession($backOffice);

        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/kyc')->assertOk();

        foreach (['/admin/ledger', '/admin/transactions', '/admin/audit', '/admin/settings', '/admin/staff'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->get('/super-admin/dashboard')->assertRedirect('/login');
    }

    public function test_investor_cannot_open_administration_pages(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
        ]);

        $this->actingAsWithActiveSession($investor);

        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/super-admin/dashboard')->assertRedirect('/login');
    }

    public function test_public_and_authentication_pages_render_inertia(): void
    {
        $this->get('/')->assertOk()->assertSee('Welcome', false);

        foreach (['/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-page', false);
        }
    }

    public function test_every_menu_page_renders_its_own_public_page(): void
    {
        $this->assertNotEmpty(PublicContentController::PAGES);

        foreach (array_keys(PublicContentController::PAGES) as $page) {
            $response = $this->get('/'.$page);

            $response->assertOk();
            $response->assertSee('data-page', false);
            // Chaque page publique reçoit le relevé marché (ticker + cote).
            $response->assertSee('market', false);
        }

        // Les composants sont échappés en JSON dans data-page (« \/ »).
        $this->get('/presentation')->assertSee('Public\/ContentPage', false);
        $this->get('/marche')->assertSee('Public\/Marche', false);
        $this->get('/formation')->assertSee('Public\/Formation', false);
    }

    public function test_unknown_public_page_returns_404(): void
    {
        $this->get('/page-publique-inconnue')->assertNotFound();
    }

    public function test_no_html_pages_are_served_from_public(): void
    {
        $this->assertSame([], glob(public_path('*.html')));
        $this->assertSame([], glob(public_path('*/*.html')));
        $this->assertSame([], glob(public_path('*/*/*.html')));
    }

    public function test_modern_frontend_assets_replace_the_legacy_bundle(): void
    {
        foreach ([
            'assets/brand/logo-coris.png',
            'assets/fonts/mulish-latin.woff2',
            'assets/img/hero-ipo-benin.png',
            'assets/videos/spot-coris-bourse.mp4',
            'assets/videos/tutoriel-app-mobile.mp4',
        ] as $asset) {
            $this->assertFileExists(public_path($asset));
        }

        // L'ancien bundle statique (app.js / content.js / style.css) ne doit
        // plus exister : le front est compilé par Vite + Tailwind.
        foreach (['assets/app.js', 'assets/content.js', 'assets/style.css', 'assets/auth-theme.css'] as $asset) {
            $this->assertFileDoesNotExist(public_path($asset));
        }
    }

    public function test_unknown_clean_url_returns_404(): void
    {
        $investor = $this->createUser([
            'role' => 'investor',
            'status' => 'active',
        ]);

        $this->actingAsWithActiveSession($investor)
            ->get('/investor/page-inconnue')
            ->assertNotFound();
    }

    public function test_legacy_php_endpoints_are_not_exposed_under_public(): void
    {
        // Seul le front controller doit rester exécutable : les anciens
        // endpoints PHP ne doivent jamais être copiés dans public/.
        $this->assertFileDoesNotExist(public_path('api'));
        $this->assertSame(
            [public_path('index.php')],
            glob(public_path('*.php')),
        );
    }
}
