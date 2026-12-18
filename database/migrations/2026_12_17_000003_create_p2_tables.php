<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reference blueprint: reconcile Laravel auth/vendor migrations before importing.
return new class extends Migration
{
    public function up(): void
    {
        // F01: Konfigurasi provider app Meta/TikTok, alias, mode izin; SECRET di env
        Schema::create('social_provider_apps', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 191);
            $table->string('app_alias', 191);
            $table->jsonb('config');
            $table->string('review_status', 191);
            $table->timestamps();
            $table->unique(['platform', 'app_alias']);
        });

        // F01: State OAuth hashed, PKCE secret terenkripsi, ttl & once consume
        Schema::create('social_oauth_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('provider_app_id');
            $table->string('state_hash', 191);
            $table->char('session_hash', 64);
            $table->string('redirect_uri', 512);
            $table->text('pkce_verifier_encrypted')->nullable();
            $table->string('return_to', 191);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->unique(['public_id']);
            $table->unique(['state_hash']);
            $table->index(['user_id', 'expires_at']);
        });

        // F01: Otorisasi provider user; encrypted user/refresh tokens dan expiry
        Schema::create('social_auth_grants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('provider_app_id');
            $table->string('provider_user_id', 191);
            $table->text('access_token_encrypted')->nullable();
            $table->text('refresh_token_encrypted')->nullable();
            $table->jsonb('scopes');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('grant_expires_at')->nullable();
            $table->string('status', 191);
            $table->timestamps();
            $table->unique(['provider_app_id', 'provider_user_id', 'user_id']);
            $table->index(['status', 'expires_at']);
        });

        // F01/F07: Masing-masing akun IG/Threads/TikTok atau Facebook Page independen
        Schema::create('social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('provider_app_id');
            $table->unsignedBigInteger('grant_id')->nullable();
            $table->string('platform', 191);
            $table->string('platform_account_id', 191);
            $table->string('username', 191)->nullable();
            $table->string('display_name', 191)->nullable();
            $table->text('access_token_encrypted')->nullable();
            $table->text('refresh_token_encrypted')->nullable();
            $table->jsonb('scopes');
            $table->string('connection_status', 191);
            $table->timestamp('token_expires_at')->nullable();
            $table->jsonb('capabilities');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['provider_app_id', 'platform', 'platform_account_id']);
            $table->index(['platform', 'connection_status']);
            $table->index(['token_expires_at']);
        });

        // F01/F18: Audit koneksi/reconnect/token error tanpa token mentah
        Schema::create('social_connection_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('social_account_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event_type', 191);
            $table->string('error_code', 191)->nullable();
            $table->jsonb('metadata');
            $table->timestamps();
            $table->index(['social_account_id', 'created_at']);
        });

        // F01/F10: Bukti permission publish/insights per akun & media type
        Schema::create('social_capability_checks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('social_account_id');
            $table->string('capability', 191);
            $table->string('status', 191);
            $table->timestamp('checked_at');
            $table->jsonb('metadata');
            $table->timestamps();
            $table->unique(['social_account_id', 'capability']);
            $table->index(['status', 'checked_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('social_capability_checks');
        Schema::dropIfExists('social_connection_events');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('social_auth_grants');
        Schema::dropIfExists('social_oauth_sessions');
        Schema::dropIfExists('social_provider_apps');
    }
};
