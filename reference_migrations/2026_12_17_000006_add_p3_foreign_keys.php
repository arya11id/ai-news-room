<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('source_fetch_logs', function (Blueprint $table): void {
            $table->foreign('news_source_id')->references('id')->on('news_sources')->restrictOnDelete();
            $table->foreign('discovery_run_id')->references('id')->on('discovery_runs')->nullOnDelete();
        });
        Schema::table('news_candidates', function (Blueprint $table): void {
            $table->foreign('news_source_id')->references('id')->on('news_sources')->nullOnDelete();
            $table->foreign('discovery_run_id')->references('id')->on('discovery_runs')->nullOnDelete();
            $table->foreign('topic_cluster_id')->references('id')->on('topic_clusters')->nullOnDelete();
        });
        Schema::table('candidate_evidence', function (Blueprint $table): void {
            $table->foreign('news_candidate_id')->references('id')->on('news_candidates')->restrictOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('candidate_evidence', function (Blueprint $table): void {
            $table->dropForeign(['news_candidate_id']);
        });
        Schema::table('news_candidates', function (Blueprint $table): void {
            $table->dropForeign(['news_source_id']);
            $table->dropForeign(['discovery_run_id']);
            $table->dropForeign(['topic_cluster_id']);
        });
        Schema::table('source_fetch_logs', function (Blueprint $table): void {
            $table->dropForeign(['news_source_id']);
            $table->dropForeign(['discovery_run_id']);
        });
    }
};
