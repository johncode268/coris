<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 160);
            $table->string('email', 254)->unique();
            $table->string('username', 60)->nullable()->unique();
            $table->string('phone_e164', 20)->nullable()->unique();
            $table->char('country_code', 2)->default('CI');
            $table->string('preferred_language', 2)->default('fr');
            $table->string('password');
            $table->enum('role', ['investor', 'back_office', 'admin', 'super_admin'])->default('investor');
            $table->enum('status', [
                'created', 'contact_verified', 'kyc_submitted', 'kyc_approved',
                'activation_pending', 'active', 'suspended',
            ])->default('created');
            $table->text('totp_secret_ciphertext')->nullable();
            $table->boolean('totp_enabled')->default(false);
            $table->timestamp('totp_confirmed_at')->nullable();
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('contact_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['status', 'role'], 'users_status_role_index');
            $table->index('country_code', 'users_country_index');
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'suspended', 'closed'])->default('pending');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('session_token_hash', 64)->unique();
            $table->char('user_agent_hash', 64)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('last_activity_at');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['expires_at', 'revoked_at'], 'user_sessions_expiry_index');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('users');
    }
};
