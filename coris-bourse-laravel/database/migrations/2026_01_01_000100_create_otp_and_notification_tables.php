<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->char('destination_hash', 64);
            $table->enum('channel', ['email', 'sms', 'whatsapp']);
            $table->enum('purpose', ['contact_verification', 'password_reset'])->default('contact_verification');
            $table->string('code_hash');
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('expires_at');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['destination_hash', 'sent_at'], 'otp_challenges_destination_index');
            $table->index('expires_at', 'otp_challenges_expiry_index');
        });

        Schema::create('notification_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('channel', ['email', 'sms', 'whatsapp']);
            $table->string('template_key', 100);
            $table->string('locale', 2)->default('fr');
            $table->text('destination_ciphertext');
            $table->json('payload');
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at'], 'notification_jobs_status_index');
        });

        Schema::create('rate_limit_buckets', function (Blueprint $table) {
            $table->char('bucket_key', 64)->primary();
            $table->timestamp('window_started_at');
            $table->unsignedInteger('request_count')->default(0);
            $table->timestamps();

            $table->index('window_started_at', 'rate_limit_buckets_window_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_limit_buckets');
        Schema::dropIfExists('notification_jobs');
        Schema::dropIfExists('otp_challenges');
    }
};
