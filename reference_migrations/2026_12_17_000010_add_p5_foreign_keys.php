<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('publish_targets', function (Blueprint $table): void {
            $table->foreign('content_project_id')->references('id')->on('content_projects')->restrictOnDelete();
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });
        Schema::table('publish_attempts', function (Blueprint $table): void {
            $table->foreign('publish_target_id')->references('id')->on('publish_targets')->restrictOnDelete();
        });
        Schema::table('published_posts', function (Blueprint $table): void {
            $table->foreign('publish_target_id')->references('id')->on('publish_targets')->restrictOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('published_posts', function (Blueprint $table): void {
            $table->dropForeign(['publish_target_id']);
        });
        Schema::table('publish_attempts', function (Blueprint $table): void {
            $table->dropForeign(['publish_target_id']);
        });
        Schema::table('publish_targets', function (Blueprint $table): void {
            $table->dropForeign(['content_project_id']);
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['social_account_id']);
        });
    }
};
