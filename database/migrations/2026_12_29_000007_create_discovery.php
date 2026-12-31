<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('discovery_runs', function (Blueprint $t) {
            $t->id();
            $t->string('status');
            $t->string('trigger_type');
            $t->timestamp('started_at');
            $t->timestamp('finished_at')->nullable();
            $t->integer('sources_total');
            $t->integer('sources_checked')->default(0);
            $t->integer('sources_failed')->default(0);
            $t->integer('candidates_found')->default(0);
            $t->integer('duplicates')->default(0);
            $t->jsonb('completed_sources')->default('[]');
            $t->uuid('correlation_id')->unique();
            $t->timestamps();
            $t->index(['status','started_at']);
        });
        Schema::create('news_candidates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('news_source_id')->nullable()->constrained('news_sources')->nullOnDelete();
            $t->foreignId('discovery_run_id')->constrained('discovery_runs');
            $t->unsignedBigInteger('topic_cluster_id')->nullable();
            $t->text('source_guid');
            $t->text('title');
            $t->text('canonical_url');
            $t->string('canonical_url_hash', 64)->unique();
            $t->string('content_hash', 64)->nullable()->unique();
            $t->text('summary')->nullable();
            $t->text('content_text')->nullable();
            $t->timestamp('published_at')->nullable()->index();
            $t->string('freshness_status');
            $t->string('extraction_status')->default('awaiting_analysis');
            $t->integer('mapping_version')->default(1);
            $t->jsonb('image_candidates');
            $t->jsonb('warnings');
            $t->timestamps();
            $t->index(['news_source_id','published_at']);
        });
        Schema::create('news_candidate_sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('news_candidate_id')->constrained('news_candidates')->cascadeOnDelete();
            $t->foreignId('news_source_id')->nullable()->constrained('news_sources')->nullOnDelete();
            $t->string('source_name');
            $t->string('guid_hash', 64);
            $t->string('url_hash', 64)->index();
            $t->text('article_url');
            $t->text('source_timestamp')->nullable();
            $t->timestamps();
            $t->unique(['news_source_id','guid_hash']);
            $t->index('news_candidate_id');
        });
        Schema::table('source_fetch_logs', function (Blueprint $t) {
            $t->foreign('discovery_run_id')->references('id')->on('discovery_runs');
            $t->unique(['discovery_run_id','news_source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('source_fetch_logs', function (Blueprint $t) {
            $t->dropUnique(['discovery_run_id','news_source_id']);
            $t->dropForeign(['discovery_run_id']);
        });
        Schema::dropIfExists('news_candidate_sources');
        Schema::dropIfExists('news_candidates');
        Schema::dropIfExists('discovery_runs');
    }
};
