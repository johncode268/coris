<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 24)->unique();
            $table->string('name', 180);
            $table->string('sector', 100)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('market_code', 24)->default('BRVM');
            $table->unsignedInteger('lot_size')->default(1);
            $table->boolean('is_tradable')->default(false);
            $table->enum('status', ['active', 'suspended', 'delisted'])->default('active');
            $table->timestamps();

            $table->index(['market_code', 'status'], 'instruments_market_status_index');
        });

        Schema::create('market_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained('instruments')->cascadeOnDelete();
            $table->unsignedBigInteger('price_xof');
            $table->unsignedBigInteger('previous_price_xof')->nullable();
            $table->unsignedBigInteger('opening_price_xof')->nullable();
            $table->bigInteger('change_xof')->nullable();
            $table->decimal('change_percent', 9, 4)->nullable();
            $table->unsignedBigInteger('volume')->nullable();
            $table->unsignedBigInteger('global_capitalization_xof')->nullable();
            $table->string('source', 100);
            $table->dateTime('observed_at');
            $table->timestamps();

            $table->index(['instrument_id', 'observed_at'], 'market_quotes_instrument_time_index');
            $table->unique(['instrument_id', 'source', 'observed_at'], 'market_quotes_snapshot_unique');
        });

        Schema::create('user_market_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained('instruments')->cascadeOnDelete();
            $table->unsignedBigInteger('price_xof');
            $table->date('reference_date');
            $table->string('source_label', 100);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->unique(
                ['instrument_id', 'reference_date', 'source_label'],
                'user_market_references_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_market_references');
        Schema::dropIfExists('market_quotes');
        Schema::dropIfExists('instruments');
    }
};
