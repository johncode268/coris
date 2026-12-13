<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('activation_deposit_id')->nullable()->unique('kyc_submissions_activation_deposit_unique');
            $table->string('legal_full_name', 160);
            $table->date('date_of_birth');
            $table->char('country_code', 2);
            $table->string('document_type', 40);
            $table->text('document_number_ciphertext');
            $table->char('document_last4', 4);
            $table->string('document_mime', 100);
            $table->string('private_document_path', 500);
            $table->char('document_sha256', 64);
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft');
            $table->string('rejection_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at'], 'kyc_submissions_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_submissions');
    }
};
