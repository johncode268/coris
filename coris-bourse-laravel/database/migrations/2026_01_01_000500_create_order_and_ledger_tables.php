<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('instrument_id')->constrained('instruments')->restrictOnDelete();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->enum('side', ['buy', 'sell']);
            $table->enum('order_type', ['market', 'limit']);
            $table->unsignedBigInteger('quantity');
            $table->unsignedBigInteger('limit_price_xof')->nullable();
            $table->unsignedBigInteger('estimated_fee_xof')->default(0);
            $table->enum('status', [
                'pending', 'submitted', 'partially_filled', 'filled',
                'cancelled', 'rejected', 'failed',
            ])->default('pending');
            $table->string('broker_reference', 160)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'orders_user_index');
            $table->index(['instrument_id', 'status'], 'orders_instrument_status_index');
        });

        Schema::create('fills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('provider_fill_reference', 160)->unique();
            $table->unsignedBigInteger('quantity');
            $table->unsignedBigInteger('price_xof');
            $table->unsignedBigInteger('fee_xof')->default(0);
            $table->dateTime('executed_at');
            $table->timestamps();

            $table->index(['order_id', 'executed_at'], 'fills_order_date_index');
        });

        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->enum('owner_type', ['user', 'system']);
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('account_code', 80);
            $table->char('currency', 3);
            $table->timestamps();

            $table->unique(
                ['owner_type', 'user_id', 'account_code', 'currency'],
                'ledger_accounts_owner_code_currency_unique'
            );
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_reference')->unique();
            $table->char('idempotency_key', 64)->unique();
            $table->string('description', 500);
            $table->char('currency', 3);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 50);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamp('posted_at');
            $table->timestamps();

            $table->index('posted_at', 'ledger_transactions_posted_index');
            $table->index(['source_type', 'source_id'], 'ledger_transactions_source_index');
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('debit_amount')->default(0);
            $table->unsignedBigInteger('credit_amount')->default(0);
            $table->string('entry_description', 500);
            $table->timestamps();

            $table->unique(['transaction_id', 'ledger_account_id'], 'ledger_entries_transaction_account_unique');
            $table->index(['ledger_account_id', 'created_at'], 'ledger_entries_account_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('fills');
        Schema::dropIfExists('orders');
    }
};
