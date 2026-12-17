<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('analytics_sync_runs', function (Blueprint $table): void {
            $table->foreign('social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });
        Schema::table('social_metric_snapshots', function (Blueprint $table): void {
            $table->foreign('social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });
        Schema::table('post_metric_snapshots', function (Blueprint $table): void {
            $table->foreign('published_post_id')->references('id')->on('published_posts')->restrictOnDelete();
        });
        Schema::table('learning_recommendations', function (Blueprint $table): void {
            $table->foreign('generated_by_agent_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('cost_records', function (Blueprint $table): void {
            $table->foreign('agent_run_id')->references('id')->on('agent_runs')->nullOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('cost_records', function (Blueprint $table): void {
            $table->dropForeign(['agent_run_id']);
        });
        Schema::table('learning_recommendations', function (Blueprint $table): void {
            $table->dropForeign(['generated_by_agent_run_id']);
            $table->dropForeign(['reviewed_by']);
        });
        Schema::table('post_metric_snapshots', function (Blueprint $table): void {
            $table->dropForeign(['published_post_id']);
        });
        Schema::table('social_metric_snapshots', function (Blueprint $table): void {
            $table->dropForeign(['social_account_id']);
        });
        Schema::table('analytics_sync_runs', function (Blueprint $table): void {
            $table->dropForeign(['social_account_id']);
        });
    }
};
