<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_oauth_sessions', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('provider_app_id')->references('id')->on('social_provider_apps')->restrictOnDelete();
        });
        Schema::table('social_auth_grants', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('provider_app_id')->references('id')->on('social_provider_apps')->restrictOnDelete();
        });
        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->foreign('provider_app_id')->references('id')->on('social_provider_apps')->restrictOnDelete();
            $table->foreign('grant_id')->references('id')->on('social_auth_grants')->nullOnDelete();
        });
        Schema::table('social_connection_events', function (Blueprint $table): void {
            $table->foreign('social_account_id')->references('id')->on('social_accounts')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('social_capability_checks', function (Blueprint $table): void {
            $table->foreign('social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('social_capability_checks', function (Blueprint $table): void {
            $table->dropForeign(['social_account_id']);
        });
        Schema::table('social_connection_events', function (Blueprint $table): void {
            $table->dropForeign(['social_account_id']);
            $table->dropForeign(['user_id']);
        });
        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->dropForeign(['provider_app_id']);
            $table->dropForeign(['grant_id']);
        });
        Schema::table('social_auth_grants', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['provider_app_id']);
        });
        Schema::table('social_oauth_sessions', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['provider_app_id']);
        });
    }
};
