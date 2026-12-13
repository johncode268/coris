<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            // URL de la page de paiement hébergée Saspay. Conservée pour
            // permettre au client de reprendre une tentative en cours.
            $table->text('checkout_url')->nullable()->after('provider_transaction_id');
        });

        Schema::table('notification_jobs', function (Blueprint $table) {
            // Dernière erreur d'envoi, pour le diagnostic opérateur.
            $table->string('last_error', 500)->nullable()->after('attempts');
        });
    }

    public function down(): void
    {
        Schema::table('notification_jobs', function (Blueprint $table) {
            $table->dropColumn('last_error');
        });

        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn('checkout_url');
        });
    }
};
