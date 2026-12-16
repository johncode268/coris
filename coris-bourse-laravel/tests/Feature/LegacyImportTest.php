<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private string $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = sys_get_temp_dir().DIRECTORY_SEPARATOR.'coris-legacy-'.bin2hex(random_bytes(4));

        if (! is_dir($this->source)) {
            mkdir($this->source, 0770, true);
        }

        file_put_contents($this->source.'/users.csv', implode("\n", [
            'legacy_id,full_name,email,username,phone_e164,country_code,preferred_language,password_hash,status,contact_verified_at',
            'U1,Ancien Client,ancien@example.test,ancien,+22670000001,BF,fr,,active,2024-01-10 09:00:00',
            'U2,Client Bloque,bloque@example.test,bloque,,CI,fr,,statut_inconnu,',
        ]));

        file_put_contents($this->source.'/deposits.csv', implode("\n", [
            'legacy_id,user_legacy_id,public_reference,provider,provider_reference,amount_xof,purpose,status,confirmed_at',
            'D1,U1,,orange_money,OM-123,100000,activation,success,2024-01-10 10:00:00',
            'D2,U1,,orange_money,,20000,general,paid,',
        ]));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->source.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->source);

        parent::tearDown();
    }

    public function test_dry_run_reads_without_writing(): void
    {
        $report = sys_get_temp_dir().DIRECTORY_SEPARATOR.'coris-report-'.bin2hex(random_bytes(4)).'.json';

        $this->artisan('coris:import-legacy', [
            '--source' => $this->source,
            '--report' => $report,
        ])
            ->expectsOutputToContain('Mode lecture seule')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('deposits', 0);

        $payload = json_decode((string) file_get_contents($report), true);

        @unlink($report);

        $this->assertSame('dry-run', $payload['mode']);
        $this->assertContains('statut_inconnu', $payload['files']['users']['unknown']);
    }

    public function test_confirm_imports_idempotently_and_reports_unknown_statuses(): void
    {
        $report = sys_get_temp_dir().DIRECTORY_SEPARATOR.'coris-report-'.bin2hex(random_bytes(4)).'.json';

        $this->artisan('coris:import-legacy', [
            '--source' => $this->source,
            '--confirm' => 'sauvegarde test',
            '--report' => $report,
        ])->assertSuccessful();

        $user = User::query()->where('legacy_id', 'U1')->firstOrFail();

        $this->assertSame('active', $user->status?->value);
        $this->assertDatabaseMissing('users', ['legacy_id' => 'U2']);

        $this->assertDatabaseHas('deposits', [
            'legacy_id' => 'D1',
            'user_id' => $user->id,
            'status' => 'confirmed',
        ]);

        // Confirmé sans référence fournisseur : importé en pending.
        $this->assertDatabaseHas('deposits', [
            'legacy_id' => 'D2',
            'status' => 'pending',
        ]);

        $this->artisan('coris:import-legacy', [
            '--source' => $this->source,
            '--confirm' => 'sauvegarde test',
            '--report' => $report,
        ])->assertSuccessful();

        $this->assertSame(1, User::query()->where('legacy_id', 'U1')->count());
        $this->assertSame(2, Deposit::query()->count());
    }
}
