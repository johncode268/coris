<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes de contact et réclamations déposées depuis le site public.
 * Aucune donnée n'est envoyée directement par le navigateur : la demande est
 * persistée, puis traitée par le personnel habilité.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_reference')->unique();
            $table->string('full_name', 160);
            $table->string('email', 254);
            $table->string('phone_e164', 20)->nullable();
            $table->enum('category', ['information', 'reclamation', 'technique', 'autre'])
                ->default('information');
            $table->string('subject', 200);
            $table->text('message');
            $table->enum('status', ['new', 'acknowledged', 'resolved'])->default('new');
            $table->char('locale', 2)->default('fr');
            $table->string('ip_hash', 64)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'contact_requests_status_index');
            $table->index('email', 'contact_requests_email_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_requests');
    }
};
