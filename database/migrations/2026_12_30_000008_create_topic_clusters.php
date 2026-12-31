<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('topic_clusters', function (Blueprint $table) {
            $table->id();
            $table->text('canonical_title');
            $table->string('category')->nullable();
            $table->text('summary')->nullable();
            $table->string('fingerprint', 64)->unique();
            $table->string('status')->default('unreviewed');
            $table->timestamp('anchor_at')->index();
            $table->timestamps();
            $table->index(['category', 'status']);
        });
        Schema::table('news_candidates', function (Blueprint $table) {
            $table->index(['topic_cluster_id','published_at']);
            $table->foreign('topic_cluster_id')->references('id')->on('topic_clusters')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('news_candidates', function (Blueprint $table) {
            $table->dropForeign(['topic_cluster_id']);
            $table->dropIndex(['topic_cluster_id','published_at']);
        });
        Schema::dropIfExists('topic_clusters');
    }
};
