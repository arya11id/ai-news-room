<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('role_has_permissions', function (Blueprint $table): void {
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->restrictOnDelete();
        });
        Schema::table('user_roles', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
        });
        Schema::table('team_invites', function (Blueprint $table): void {
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('app_settings', function (Blueprint $table): void {
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('workflow_events', function (Blueprint $table): void {
            $table->foreign('workflow_run_id')->references('id')->on('workflow_runs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workflow_events', function (Blueprint $table): void {
            $table->dropForeign(['workflow_run_id']);
        });
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
        });
        Schema::table('app_settings', function (Blueprint $table): void {
            $table->dropForeign(['updated_by']);
        });
        Schema::table('team_invites', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['invited_by']);
        });
        Schema::table('user_roles', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['role_id']);
        });
        Schema::table('role_has_permissions', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['permission_id']);
        });
    }
};
