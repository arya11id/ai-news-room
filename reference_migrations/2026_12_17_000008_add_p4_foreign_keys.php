<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('brain_revisions', function (Blueprint $table): void {
            $table->foreign('brain_document_id')->references('id')->on('brain_documents')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('brain_releases', function (Blueprint $table): void {
            $table->foreign('activated_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('brain_release_items', function (Blueprint $table): void {
            $table->foreign('brain_release_id')->references('id')->on('brain_releases')->restrictOnDelete();
            $table->foreign('brain_revision_id')->references('id')->on('brain_revisions')->restrictOnDelete();
        });
        Schema::table('agent_runs', function (Blueprint $table): void {
            $table->foreign('agent_definition_id')->references('id')->on('agent_definitions')->restrictOnDelete();
            $table->foreign('brain_release_id')->references('id')->on('brain_releases')->nullOnDelete();
            $table->foreign('news_candidate_id')->references('id')->on('news_candidates')->nullOnDelete();
        });
        Schema::table('agent_tool_calls', function (Blueprint $table): void {
            $table->foreign('agent_run_id')->references('id')->on('agent_runs')->restrictOnDelete();
        });
        Schema::table('decision_runs', function (Blueprint $table): void {
            $table->foreign('news_candidate_id')->references('id')->on('news_candidates')->restrictOnDelete();
            $table->foreign('decision_policy_version_id')->references('id')->on('decision_policy_versions')->restrictOnDelete();
        });
        Schema::table('decision_feedback', function (Blueprint $table): void {
            $table->foreign('decision_run_id')->references('id')->on('decision_runs')->restrictOnDelete();
            $table->foreign('reviewer_id')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('media_licenses', function (Blueprint $table): void {
            $table->foreign('media_asset_id')->references('id')->on('media_assets')->restrictOnDelete();
        });
        Schema::table('template_revisions', function (Blueprint $table): void {
            $table->foreign('template_id')->references('id')->on('templates')->restrictOnDelete();
        });
        Schema::table('content_projects', function (Blueprint $table): void {
            $table->foreign('topic_cluster_id')->references('id')->on('topic_clusters')->nullOnDelete();
            $table->foreign('creator_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('content_revisions', function (Blueprint $table): void {
            $table->foreign('content_project_id')->references('id')->on('content_projects')->restrictOnDelete();
            $table->foreign('template_revision_id')->references('id')->on('template_revisions')->restrictOnDelete();
            $table->foreign('authored_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('content_slides', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('image_asset_id')->references('id')->on('media_assets')->nullOnDelete();
        });
        Schema::table('render_jobs', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('template_revision_id')->references('id')->on('template_revisions')->restrictOnDelete();
        });
        Schema::table('render_assets', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('render_job_id')->references('id')->on('render_jobs')->restrictOnDelete();
        });
        Schema::table('fact_claims', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('reviewer_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('claim_evidence', function (Blueprint $table): void {
            $table->foreign('fact_claim_id')->references('id')->on('fact_claims')->restrictOnDelete();
        });
        Schema::table('quality_gate_runs', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
        });
        Schema::table('editorial_approvals', function (Blueprint $table): void {
            $table->foreign('content_revision_id')->references('id')->on('content_revisions')->restrictOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('agent_runs', function (Blueprint $table): void {
            $table->foreign('content_project_id')->references('id')->on('content_projects')->nullOnDelete();
        });
        Schema::table('content_projects', function (Blueprint $table): void {
            $table->foreign('current_revision_id')->references('id')->on('content_revisions')->nullOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('content_projects', function (Blueprint $table): void {
            $table->dropForeign(['current_revision_id']);
        });
        Schema::table('agent_runs', function (Blueprint $table): void {
            $table->dropForeign(['content_project_id']);
        });
        Schema::table('editorial_approvals', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['approved_by']);
        });
        Schema::table('quality_gate_runs', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
        });
        Schema::table('claim_evidence', function (Blueprint $table): void {
            $table->dropForeign(['fact_claim_id']);
        });
        Schema::table('fact_claims', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['reviewer_id']);
        });
        Schema::table('render_assets', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['render_job_id']);
        });
        Schema::table('render_jobs', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['template_revision_id']);
        });
        Schema::table('content_slides', function (Blueprint $table): void {
            $table->dropForeign(['content_revision_id']);
            $table->dropForeign(['image_asset_id']);
        });
        Schema::table('content_revisions', function (Blueprint $table): void {
            $table->dropForeign(['content_project_id']);
            $table->dropForeign(['template_revision_id']);
            $table->dropForeign(['authored_by']);
        });
        Schema::table('content_projects', function (Blueprint $table): void {
            $table->dropForeign(['topic_cluster_id']);
            $table->dropForeign(['creator_id']);
        });
        Schema::table('template_revisions', function (Blueprint $table): void {
            $table->dropForeign(['template_id']);
        });
        Schema::table('media_licenses', function (Blueprint $table): void {
            $table->dropForeign(['media_asset_id']);
        });
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropForeign(['owner_id']);
        });
        Schema::table('decision_feedback', function (Blueprint $table): void {
            $table->dropForeign(['decision_run_id']);
            $table->dropForeign(['reviewer_id']);
        });
        Schema::table('decision_runs', function (Blueprint $table): void {
            $table->dropForeign(['news_candidate_id']);
            $table->dropForeign(['decision_policy_version_id']);
        });
        Schema::table('agent_tool_calls', function (Blueprint $table): void {
            $table->dropForeign(['agent_run_id']);
        });
        Schema::table('agent_runs', function (Blueprint $table): void {
            $table->dropForeign(['agent_definition_id']);
            $table->dropForeign(['brain_release_id']);
            $table->dropForeign(['news_candidate_id']);
        });
        Schema::table('brain_release_items', function (Blueprint $table): void {
            $table->dropForeign(['brain_release_id']);
            $table->dropForeign(['brain_revision_id']);
        });
        Schema::table('brain_releases', function (Blueprint $table): void {
            $table->dropForeign(['activated_by']);
        });
        Schema::table('brain_revisions', function (Blueprint $table): void {
            $table->dropForeign(['brain_document_id']);
            $table->dropForeign(['created_by']);
        });
    }
};
