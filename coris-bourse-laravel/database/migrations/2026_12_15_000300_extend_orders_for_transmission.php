<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transmission des ordres : horodatage, référence courtier et dernière erreur
 * de transmission. Un ordre non transmis reste `pending` et n'est jamais
 * présenté comme exécuté.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('transmitted_at')->nullable();
            $table->string('transmission_error', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['transmitted_at', 'transmission_error']);
        });
    }
};
