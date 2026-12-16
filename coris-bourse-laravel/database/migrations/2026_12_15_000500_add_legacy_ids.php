<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clé de correspondance avec l'application historique. Elle rend l'import
 * idempotent : une même ligne source ne peut pas être importée deux fois.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const TABLES = ['users', 'deposits', 'withdrawals', 'orders'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('legacy_id', 80)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['legacy_id']);
                $table->dropColumn('legacy_id');
            });
        }
    }
};
