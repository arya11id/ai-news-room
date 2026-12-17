<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reference blueprint: reconcile Laravel auth/vendor migrations before importing.
return new class extends Migration {
    public function up(): void
    {
        // F05: RSS/Atom/Trends sources, mapping auto/custom dan health
        Schema::create('news_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->text('feed_url');
            $table->string('feed_url_hash', 191);
            $table->string('source_type', 191);
            $table->string('language', 191);
            $table->string('mapping_mode', 191);
            $table->jsonb('detected_mapping')->nullable();
            $table->jsonb('custom_mapping')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->string('health_status', 191);
            $table->string('etag', 191)->nullable();
            $table->string('last_modified_header', 191)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['feed_url_hash']);
            $table->index(['is_enabled', 'source_type']);
        });

        // F08/F11: Satu batch pencarian berita dengan statistik & status
        Schema::create('discovery_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 191);
            $table->string('trigger_type', 191);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->integer('sources_checked')->default(0);
            $table->integer('candidates_found')->default(0);
            $table->uuid('correlation_id')->nullable();
            $table->timestamps();
            $table->index(['status', 'started_at']);
        });

        // F05/F18: Fetch log per source/run termasuk parser, HTTP, kesalahan
        Schema::create('source_fetch_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('news_source_id');
            $table->unsignedBigInteger('discovery_run_id')->nullable();
            $table->integer('http_status')->nullable();
            $table->integer('fetched_count')->default(0);
            $table->integer('accepted_count')->default(0);
            $table->string('error_code', 191)->nullable();
            $table->text('error_message')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            $table->index(['news_source_id', 'checked_at']);
        });

        // F11: Gabungan semantik berita duplikat / isu sama
        Schema::create('topic_clusters', function (Blueprint $table): void {
            $table->id();
            $table->text('canonical_title');
            $table->string('category', 191)->nullable();
            $table->text('summary')->nullable();
            $table->string('fingerprint', 191);
            $table->string('status', 191);
            $table->timestamps();
            $table->unique(['fingerprint']);
            $table->index(['category', 'status']);
        });

        // F05/F11: Artikel ter-normalisasi hasil RSS/Trends/riset
        Schema::create('news_candidates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('news_source_id')->nullable();
            $table->unsignedBigInteger('discovery_run_id')->nullable();
            $table->unsignedBigInteger('topic_cluster_id')->nullable();
            $table->string('source_guid', 191);
            $table->text('title');
            $table->text('canonical_url');
            $table->string('canonical_url_hash', 191);
            $table->text('summary')->nullable();
            $table->text('content_text')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('freshness_status', 191);
            $table->string('extraction_status', 191);
            $table->integer('mapping_version');
            $table->jsonb('image_candidates');
            $table->timestamps();
            $table->unique(['canonical_url_hash']);
            $table->index(['topic_cluster_id', 'published_at']);
            $table->index(['news_source_id', 'published_at']);
        });

        // F11/F14: Referensi sumber primer dan waktu akses bukti
        Schema::create('candidate_evidence', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('news_candidate_id');
            $table->text('url');
            $table->string('source_name', 191)->nullable();
            $table->text('excerpt')->nullable();
            $table->timestamp('accessed_at');
            $table->string('evidence_hash', 191)->nullable();
            $table->timestamps();
            $table->index(['news_candidate_id', 'accessed_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_evidence');
        Schema::dropIfExists('news_candidates');
        Schema::dropIfExists('topic_clusters');
        Schema::dropIfExists('source_fetch_logs');
        Schema::dropIfExists('discovery_runs');
        Schema::dropIfExists('news_sources');
    }
};
