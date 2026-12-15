<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La colonne `activation_deposit_id` est créée avec son index unique
        // dans la migration KYC. La contrainte de clé étrangère est laissée
        // au moteur PostgreSQL en production et vérifiée par l'application, car
        // SQLite (tests) ne sait pas ajouter une FK après coup.
        Schema::create('admin_permission_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permission_code', 80);
            $table->unsignedBigInteger('max_amount_xof')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['admin_user_id', 'permission_code'], 'admin_permission_grants_user_permission_unique');
            $table->index(['admin_user_id', 'enabled', 'expires_at'], 'admin_permission_grants_active_index');
        });

        Schema::create('admin_financial_operations', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->enum('operation_type', ['deposit', 'withdrawal', 'correction_deposit', 'correction_withdrawal']);
            $table->enum('deposit_purpose', ['general', 'activation'])->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('actor_role', 40);
            $table->unsignedBigInteger('amount_xof');
            $table->string('reason', 1000);
            $table->string('external_reference', 160)->nullable();
            $table->foreignId('ledger_transaction_id')->unique()->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignId('corrects_operation_id')->nullable()->unique()->constrained('admin_financial_operations')->nullOnDelete();
            $table->boolean('simulated')->default(true);
            $table->dateTime('created_at');

            $table->index(['user_id', 'created_at'], 'admin_financial_operations_user_index');
            $table->index(['actor_user_id', 'created_at'], 'admin_financial_operations_actor_index');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('setting_key', 100)->primary();
            $table->string('setting_value', 500);
            $table->enum('value_type', ['integer', 'decimal', 'boolean', 'string']);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('setting_history', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100);
            $table->string('old_value', 500);
            $table->string('new_value', 500);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 1000)->nullable();
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['setting_key', 'changed_at'], 'setting_history_key_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_history');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('admin_financial_operations');
        Schema::dropIfExists('admin_permission_grants');
    }
};
