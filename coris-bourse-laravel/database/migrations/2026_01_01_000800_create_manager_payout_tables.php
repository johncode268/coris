<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manager_treasury_payouts', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->string('provider', 80);
            $table->string('provider_reference', 160);
            $table->string('provider_transaction_id', 160)->nullable()->unique();
            $table->unsignedBigInteger('amount_xof');
            $table->unsignedBigInteger('fee_xof')->default(0);
            $table->unsignedBigInteger('total_xof');
            $table->char('currency', 3)->default('XOF');
            $table->char('destination_country', 2);
            $table->text('destination_phone_ciphertext');
            $table->char('destination_phone_hash', 64);
            $table->char('destination_phone_last4', 4);
            $table->enum('status', ['reserved', 'pending', 'confirmation_required', 'unknown', 'paid', 'failed'])->default('reserved');
            $table->smallInteger('provider_initial_status')->nullable();
            $table->char('provider_initial_payload_sha256', 64)->nullable();
            $table->char('provider_payload_sha256', 64)->nullable();
            $table->timestamp('provider_verified_at')->nullable();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('actor_role', 40);
            $table->string('reason', 1000);
            $table->foreignId('ledger_transaction_id')->nullable()->unique()->constrained('ledger_transactions')->restrictOnDelete();
            $table->timestamp('settled_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique(['provider', 'provider_reference'], 'manager_payouts_provider_reference_unique');
            $table->index(['status', 'created_at'], 'manager_payouts_status_index');
            $table->index(['requested_by', 'created_at'], 'manager_payouts_actor_index');
        });

        Schema::create('manager_treasury_payout_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider_event_id', 180)->unique();
            $table->foreignId('payout_id')->constrained('manager_treasury_payouts')->cascadeOnDelete();
            $table->smallInteger('provider_status');
            $table->string('provider_transaction_id', 160);
            $table->enum('status', ['paid', 'failed']);
            $table->unsignedBigInteger('amount_xof')->nullable();
            $table->char('currency', 3)->nullable();
            $table->char('payload_sha256', 64);
            $table->enum('verification_method', ['status_api', 'signed_callback_and_status_api']);
            $table->dateTime('provider_occurred_at');
            $table->dateTime('created_at');

            $table->unique('provider_transaction_id', 'manager_payout_events_provider_transaction_unique');
            $table->index(['payout_id', 'created_at'], 'manager_payout_events_payout_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manager_treasury_payout_events');
        Schema::dropIfExists('manager_treasury_payouts');
    }
};
