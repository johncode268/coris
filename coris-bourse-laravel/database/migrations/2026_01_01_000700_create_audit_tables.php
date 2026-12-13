<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 40)->nullable();
            $table->string('action', 100);
            $table->string('target_type', 80);
            $table->string('target_id', 100)->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->longText('chain_payload')->nullable();
            $table->char('previous_hash', 64)->nullable();
            $table->char('event_hash', 64);
            $table->timestamp('occurred_at');

            $table->index(['action', 'occurred_at'], 'audit_logs_action_time_index');
            $table->index(['target_type', 'target_id'], 'audit_logs_target_index');
        });

        Schema::create('audit_chain_state', function (Blueprint $table) {
            $table->unsignedTinyInteger('singleton_id')->primary();
            $table->char('last_event_hash', 64)->nullable();
            $table->timestamp('updated_at')->useCurrent();
        });

        DB::table('audit_chain_state')->insert([
            'singleton_id' => 1,
            'last_event_hash' => null,
        ]);

        Schema::create('provider_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 80);
            $table->string('provider_event_id', 180);
            $table->char('payload_sha256', 64);
            $table->boolean('signature_valid');
            $table->enum('processing_status', ['received', 'verified', 'processed', 'rejected', 'failed'])->default('received');
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();

            $table->unique(['provider', 'provider_event_id'], 'provider_webhooks_event_unique');
            $table->index(['processing_status', 'received_at'], 'provider_webhooks_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_webhooks');
        Schema::dropIfExists('audit_chain_state');
        Schema::dropIfExists('audit_logs');
    }
};
