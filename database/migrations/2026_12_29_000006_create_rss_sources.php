<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->text('feed_url');
            $table->string('feed_url_hash', 64)->unique();
            $table->string('source_type')->default('rss_atom');
            $table->string('language', 16);
            $table->string('mapping_mode')->default('auto');
            $table->jsonb('detected_mapping')->nullable();
            $table->jsonb('custom_mapping')->nullable();
            $table->string('parser_fingerprint', 64);
            $table->string('feed_format', 16);
            $table->boolean('is_enabled')->default(false);
            $table->string('health_status');
            $table->string('etag')->nullable();
            $table->string('last_modified_header')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->index(['is_enabled', 'source_type']);
        });
        Schema::create('source_fetch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_source_id')->constrained('news_sources')->cascadeOnDelete();
            $table->unsignedBigInteger('discovery_run_id')->nullable();
            $table->integer('http_status')->nullable();
            $table->integer('fetched_count');
            $table->integer('accepted_count');
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            $table->index(['news_source_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_fetch_logs');
        Schema::dropIfExists('news_sources');
    }
};
