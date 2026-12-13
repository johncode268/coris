<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->string('provider', 80);
            $table->string('provider_reference', 160)->nullable();
            $table->char('country_code', 2);
            $table->string('operator_code', 80)->nullable();
            $table->text('payer_phone_ciphertext')->nullable();
            $table->unsignedBigInteger('amount_xof');
            $table->unsignedBigInteger('activation_required_xof')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->enum('purpose', ['general', 'activation'])->default('general');
            $table->enum('status', [
                'initiated', 'pending', 'confirmed', 'failed',
                'expired', 'cancelled', 'refunded',
            ])->default('initiated');
            $table->string('provider_transaction_id', 160)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('provider_verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at'], 'deposits_user_status_index');
            $table->index(['provider', 'provider_reference'], 'deposits_provider_reference_index');
            $table->unique(['provider', 'provider_transaction_id'], 'deposits_provider_transaction_unique');
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->string('provider', 80);
            $table->unsignedBigInteger('amount_xof');
            $table->unsignedBigInteger('amount_xaf');
            $table->decimal('fx_rate', 12, 6)->default(1);
            $table->unsignedBigInteger('fee_xof')->default(0);
            $table->enum('fee_bearer', ['platform', 'beneficiary', 'undefined'])->default('undefined');
            $table->char('destination_country', 2)->default('CM');
            $table->text('destination_phone_ciphertext');
            $table->string('destination_operator', 80)->nullable();
            $table->char('destination_last4', 4)->nullable();
            $table->string('provider_reference', 160)->nullable();
            $table->enum('status', [
                'requested', 'reserved', 'approved', 'rejected',
                'executing', 'paid', 'failed', 'reconciled',
            ])->default('requested');
            $table->string('decision_reason', 1000)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'withdrawals_status_index');
            $table->index(['user_id', 'created_at'], 'withdrawals_user_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('deposits');
    }
};
