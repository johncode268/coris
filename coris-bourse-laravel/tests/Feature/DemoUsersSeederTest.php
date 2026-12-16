<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seeder_creates_one_test_account_per_role_and_is_idempotent(): void
    {
        $seeder = new DemoUsersSeeder;
        $seeder->run();
        $investor = User::query()->where('email', 'investor.test@example.test')->firstOrFail();
        $investor->forceFill(['status' => 'active'])->save();
        $seeder->run();

        $this->assertDatabaseCount('users', 4);
        $this->assertSame('active', $investor->refresh()->status->value);
        $this->assertDatabaseHas('accounts', [
            'user_id' => $investor->id,
            'status' => 'pending',
        ]);
        $this->assertSame(1, User::query()->where('role', 'investor')->count());
        $this->assertSame(1, User::query()->where('role', 'back_office')->count());
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
        $this->assertSame(1, User::query()->where('role', 'super_admin')->count());

        $this->post('/login', [
            'identifier' => $investor->email,
            'password' => 'InvestorTest!2026',
        ])->assertRedirect('/investor/dashboard');
    }

    public function test_production_seeder_is_disabled_without_explicit_opt_in(): void
    {
        $this->useProductionEnvironment();
        config(['coris.test_users.enabled' => false]);

        (new DemoUsersSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_production_opt_in_requires_distinct_credentials_for_every_role(): void
    {
        $this->useProductionEnvironment();
        config([
            'coris.test_users.enabled' => true,
            'coris.test_users.accounts' => [],
        ]);

        $this->expectException(RuntimeException::class);
        (new DemoUsersSeeder)->run();
    }

    public function test_production_opt_in_creates_each_role_from_secret_values(): void
    {
        $this->useProductionEnvironment();
        $accounts = [
            'investor' => ['email' => 'prod-investor@example.test', 'password' => 'ProdInvestor!2026'],
            'back_office' => ['email' => 'prod-backoffice@example.test', 'password' => 'ProdBackOffice!2026'],
            'admin' => ['email' => 'prod-admin@example.test', 'password' => 'ProdAdmin!2026'],
            'super_admin' => ['email' => 'prod-superadmin@example.test', 'password' => 'ProdSuperAdmin!2026'],
        ];

        config([
            'coris.test_users.enabled' => true,
            'coris.test_users.accounts' => $accounts,
        ]);

        (new DemoUsersSeeder)->run();

        $this->assertDatabaseCount('users', 4);
        foreach ($accounts as $role => $credentials) {
            $user = User::query()->where('email', $credentials['email'])->firstOrFail();
            $this->assertSame($role, $user->role->value);
            $this->assertTrue(Hash::check($credentials['password'], (string) $user->password));
        }
    }

    private function useProductionEnvironment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
    }
}
