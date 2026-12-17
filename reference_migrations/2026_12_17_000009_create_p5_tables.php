<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reference blueprint: reconcile Laravel auth/vendor migrations before importing.
return new class extends Migration {
    public function up(): void
    {
        // F07/F09: Satu tujuan posting per account dan revisi
        Schema::create('publish_targets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_project_id');
            $table->unsignedBigInteger('content_revision_id');
            $table->unsignedBigInteger('social_account_id');
            $table->string('target_profile', 191);
            $table->string('status', 191);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('idempotency_key', 191);
            $table->string('external_post_id', 191)->nullable();
            $table->timestamps();
            $table->unique(['idempotency_key']);
            $table->index(['social_account_id', 'status']);
            $table->index(['scheduled_at', 'status']);
        });

        // F09/F18: Setiap permintaan API dan hasil uncertain/succeeded
        Schema::create('publish_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('publish_target_id');
            $table->integer('attempt_no');
            $table->string('status', 191);
            $table->integer('response_code')->nullable();
            $table->string('remote_request_id', 191)->nullable();
            $table->string('error_code', 191)->nullable();
            $table->jsonb('response_metadata');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['publish_target_id', 'attempt_no']);
            $table->index(['publish_target_id', 'status']);
        });

        // F09: Post sukses pada provider, URL dan platform ID
        Schema::create('published_posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('publish_target_id');
            $table->string('provider_post_id', 191);
            $table->text('post_url')->nullable();
            $table->timestamp('published_at');
            $table->timestamps();
            $table->unique(['publish_target_id']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('published_posts');
        Schema::dropIfExists('publish_attempts');
        Schema::dropIfExists('publish_targets');
    }
};
