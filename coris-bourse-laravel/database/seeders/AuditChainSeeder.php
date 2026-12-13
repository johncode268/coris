<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditChainSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('audit_chain_state')->insertOrIgnore([
            'singleton_id' => 1,
            'last_event_hash' => null,
            'updated_at' => now(),
        ]);
    }
}
