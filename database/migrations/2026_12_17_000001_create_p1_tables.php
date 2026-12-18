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
        // F04: Identitas pengguna internal & login dashboard
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->string('password', 191);
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            $table->unique(['email']);
        });

        // F04: Role RBAC internal Admin, Social Media, KOL, Viewer
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('guard_name', 191);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        // F04: Hak granular untuk OAuth, review, publish, brain, config
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('guard_name', 191);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        // F04: Pivot many-to-many role dan permission
        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
            $table->unique(['role_id', 'permission_id']);
        });

        // F04: Pivot pengguna ke role
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });

        // F04: Undangan anggota tim dengan hash token sekali pakai
        Schema::create('team_invites', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 191);
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('invited_by');
            $table->string('token_hash', 191);
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['token_hash']);
            $table->index(['email', 'expires_at']);
        });

        // F02/F03: Key/value pengaturan mode kerja AI dan brand aktif
        Schema::create('app_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 191);
            $table->jsonb('value');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['key']);
        });

        // F03: Identitas brand, handle, warna dan template default
        Schema::create('brand_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('handle', 191)->nullable();
            $table->string('primary_color', 191)->nullable();
            $table->string('accent_color', 191)->nullable();
            $table->jsonb('settings');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['name']);
        });

        // F04/F18: Log audit actor/action/data yang telah disanitasi
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 191);
            $table->string('subject_type', 191)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('payload');
            $table->uuid('correlation_id')->nullable();
            $table->string('ip_address', 191)->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
            $table->index(['correlation_id']);
        });

        // F08/F18: Correlated workflow state untuk discovery–publish
        Schema::create('workflow_runs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('correlation_id');
            $table->string('workflow_type', 191);
            $table->string('status', 191);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['correlation_id']);
            $table->index(['status', 'started_at']);
        });

        // F08/F18: Event workflow granular untuk activity log
        Schema::create('workflow_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workflow_run_id');
            $table->string('event_type', 191);
            $table->jsonb('payload');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['workflow_run_id', 'occurred_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_events');
        Schema::dropIfExists('workflow_runs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('brand_profiles');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
    }
};
