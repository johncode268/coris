<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prix de référence retenu lors de la soumission d'un ordre au marché.
 *
 * Le prix limite reste la seule valeur contractuelle d'un ordre à cours limité.
 * Pour un ordre au marché, `reference_price_xof` conserve le cours observé qui
 * a servi à estimer les besoins de couverture : il ne constitue pas un prix
 * d'exécution garanti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('reference_price_xof')->nullable()->after('limit_price_xof');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('reference_price_xof');
        });
    }
};
