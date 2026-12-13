<?php

namespace Tests\Feature;

use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditChainTest extends TestCase
{
    use RefreshDatabase;

    public function test_chain_is_verifiable_after_multiple_events(): void
    {
        $audit = $this->app->make(AuditService::class);

        $first = $audit->record('test.first', 'test', 1, null, ['value' => 'a']);
        $second = $audit->record('test.second', 'test', 2, null, ['value' => 'b']);

        $this->assertSame($first->event_hash, $second->previous_hash);
        $this->assertTrue($audit->verifyChain());
    }

    public function test_tampering_breaks_chain_verification(): void
    {
        $audit = $this->app->make(AuditService::class);
        $audit->record('test.first', 'test', 1, null, ['value' => 'a']);

        DB::table('audit_logs')->update(['chain_payload' => '{"falsifie":true}']);

        $this->assertFalse($audit->verifyChain());
    }
}
