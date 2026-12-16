<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cycle de vie complet des retraits : traçabilité de chaque acteur et de
 * chaque étape (approbation, exécution, échec, rapprochement), montant net
 * payé au bénéficiaire et référence de paiement constatée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('failed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_reason', 1000)->nullable();
            $table->unsignedBigInteger('net_amount_xof')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->string('reconcile_note', 1000)->nullable();

            $table->index(['status', 'approved_at'], 'withdrawals_status_approved_index');
        });
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropIndex('withdrawals_status_approved_index');
            $table->dropConstrainedForeignId('requested_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('executed_by');
            $table->dropConstrainedForeignId('failed_by');
            $table->dropColumn([
                'approved_at', 'executed_at', 'failed_at', 'failure_reason',
                'net_amount_xof', 'reconciled_at', 'reconcile_note',
            ]);
        });
    }
};
