<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reference blueprint: reconcile Laravel auth/vendor migrations before importing.
return new class extends Migration {
    public function up(): void
    {
        // F15: Lima role Hermes registry dan model/skill policy
        Schema::create('agent_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 191);
            $table->string('name', 191);
            $table->boolean('is_active')->default(false);
            $table->jsonb('config');
            $table->jsonb('skill_manifest');
            $table->timestamps();
            $table->unique(['code']);
        });

        // F06: Nama, path dan ownership AI Brain Markdown
        Schema::create('brain_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 191);
            $table->string('agent_code', 191)->nullable();
            $table->string('visibility', 191);
            $table->timestamps();
            $table->unique(['path']);
        });

        // F06: History teks Markdown immutable & author
        Schema::create('brain_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('brain_document_id');
            $table->integer('revision_no');
            $table->longText('content');
            $table->string('content_sha256', 191);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->unique(['brain_document_id', 'revision_no']);
            $table->index(['brain_document_id']);
        });

        // F06: Versi publikasi kumpulan Brain yang aktif
        Schema::create('brain_releases', function (Blueprint $table): void {
            $table->id();
            $table->string('release_code', 191);
            $table->string('status', 191);
            $table->timestamp('activated_at')->nullable();
            $table->unsignedBigInteger('activated_by')->nullable();
            $table->timestamps();
            $table->unique(['release_code']);
            $table->index(['status', 'activated_at']);
        });

        // F06: Pemetaan release ke exact revision Brain
        Schema::create('brain_release_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('brain_release_id');
            $table->unsignedBigInteger('brain_revision_id');
            $table->timestamps();
            $table->unique(['brain_release_id', 'brain_revision_id']);
        });

        // F08/F15: Pelacakan invokasi role, model, hasil JSON, biaya, timeout
        Schema::create('agent_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('agent_definition_id');
            $table->unsignedBigInteger('brain_release_id')->nullable();
            $table->unsignedBigInteger('news_candidate_id')->nullable();
            $table->unsignedBigInteger('content_project_id')->nullable();
            $table->string('status', 191);
            $table->jsonb('input_payload');
            $table->jsonb('output_payload')->nullable();
            $table->string('model_id', 191)->nullable();
            $table->string('schema_version', 191);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->integer('input_tokens')->nullable();
            $table->integer('output_tokens')->nullable();
            $table->decimal('cost_usd', 18, 4)->nullable();
            $table->integer('latency_ms')->nullable();
            $table->string('error_code', 191)->nullable();
            $table->uuid('correlation_id');
            $table->timestamps();
            $table->index(['agent_definition_id', 'started_at']);
            $table->index(['status', 'started_at']);
            $table->index(['correlation_id']);
        });

        // F08/F15: Per tool invocation audit; tidak boleh mengandung secret
        Schema::create('agent_tool_calls', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('agent_run_id');
            $table->string('tool_name', 191);
            $table->string('status', 191);
            $table->jsonb('request_summary');
            $table->jsonb('response_summary')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamps();
            $table->index(['agent_run_id', 'created_at']);
        });

        // F11/F15: Versi kebijakan Laya dan kalibrasi
        Schema::create('decision_policy_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('version_code', 191);
            $table->jsonb('config');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['version_code']);
        });

        // F11: Laya triage, route auto/review, abstain dan evidence
        Schema::create('decision_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('news_candidate_id');
            $table->unsignedBigInteger('decision_policy_version_id');
            $table->string('route', 191);
            $table->boolean('abstain')->default(false);
            $table->jsonb('prediction_set');
            $table->decimal('score', 18, 4);
            $table->text('reasoning')->nullable();
            $table->jsonb('run_payload');
            $table->timestamps();
            $table->index(['news_candidate_id', 'created_at']);
        });

        // F17: Feedback review terhadap keputusan Laya
        Schema::create('decision_feedback', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('decision_run_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->string('outcome', 191);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['decision_run_id', 'created_at']);
        });

        // F13: Asli/upload/thumbnail, local path dan hak cipta
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->text('source_url')->nullable();
            $table->string('storage_disk', 191);
            $table->text('storage_path');
            $table->string('mime_type', 191);
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 191);
            $table->jsonb('provenance');
            $table->string('rights_status', 191);
            $table->timestamps();
            $table->unique(['sha256']);
            $table->index(['rights_status']);
        });

        // F13: Bukti lisensi/atribusi media
        Schema::create('media_licenses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('media_asset_id');
            $table->string('license_type', 191);
            $table->text('attribution')->nullable();
            $table->text('proof_url')->nullable();
            $table->jsonb('permitted_uses');
            $table->timestamps();
            $table->index(['media_asset_id']);
        });

        // F12: Koleksi template dan profil rendering
        Schema::create('templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('orientation', 191);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['name']);
        });

        // F12: Layout JSON immutable untuk master/variants
        Schema::create('template_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->integer('revision_no');
            $table->jsonb('layout');
            $table->string('profile', 191);
            $table->string('sha256', 191);
            $table->timestamps();
            $table->unique(['template_id', 'revision_no', 'profile']);
        });

        // F07: Satu proyek konten dan status editorial utama
        Schema::create('content_projects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('topic_cluster_id')->nullable();
            $table->unsignedBigInteger('creator_id')->nullable();
            $table->text('title');
            $table->string('editorial_status', 191);
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['editorial_status', 'created_at']);
        });

        // F07: Snapshot konten immutable untuk editor/review/publish
        Schema::create('content_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_project_id');
            $table->integer('revision_no');
            $table->longText('caption')->nullable();
            $table->jsonb('hashtags');
            $table->jsonb('brand_snapshot');
            $table->unsignedBigInteger('template_revision_id');
            $table->unsignedBigInteger('authored_by')->nullable();
            $table->string('render_status', 191);
            $table->timestamps();
            $table->unique(['content_project_id', 'revision_no']);
            $table->index(['content_project_id', 'created_at']);
        });

        // F07: Lima slide JSON terurut dan tipe cover/body/closing
        Schema::create('content_slides', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->integer('slide_index');
            $table->string('slide_type', 191);
            $table->text('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('kicker', 191);
            $table->unsignedBigInteger('image_asset_id')->nullable();
            $table->jsonb('layout_overrides');
            $table->timestamps();
            $table->unique(['content_revision_id', 'slide_index']);
            $table->index(['content_revision_id']);
        });

        // F07/F12: Job render metadata, versi renderer, progres/status
        Schema::create('render_jobs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->unsignedBigInteger('template_revision_id');
            $table->string('status', 191);
            $table->string('renderer_version', 191);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('error_code', 191)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // F07/F12: JPG master/variant dan checksum/dimensi
        Schema::create('render_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->unsignedBigInteger('render_job_id');
            $table->integer('slide_index');
            $table->string('profile', 191);
            $table->text('storage_path');
            $table->integer('width');
            $table->integer('height');
            $table->string('mime_type', 191);
            $table->string('sha256', 191);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
            $table->unique(['content_revision_id', 'slide_index', 'profile', 'sha256']);
            $table->index(['content_revision_id', 'profile']);
        });

        // F07/F14: Daftar klaim yang wajib diverifikasi per revisi
        Schema::create('fact_claims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->text('claim_text');
            $table->string('risk_level', 191);
            $table->string('verification_status', 191);
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->timestamps();
            $table->index(['content_revision_id', 'risk_level']);
        });

        // F14: Tautan bukti klaim, bukti pendukung/kontradiksi
        Schema::create('claim_evidence', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('fact_claim_id');
            $table->text('evidence_url');
            $table->text('evidence_text')->nullable();
            $table->string('evidence_type', 191);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['fact_claim_id']);
        });

        // F14: Hasil gate per revisi beserta alasan dan policy
        Schema::create('quality_gate_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->string('gate_version', 191);
            $table->string('result', 191);
            $table->jsonb('risk_flags');
            $table->timestamp('checked_at');
            $table->timestamps();
            $table->index(['content_revision_id', 'checked_at']);
        });

        // F07/F14: Persetujuan manusia terkunci ke revisi dan render checksum
        Schema::create('editorial_approvals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_revision_id');
            $table->unsignedBigInteger('approved_by');
            $table->timestamp('approved_at');
            $table->string('approval_status', 191);
            $table->string('approved_asset_set_hash', 191);
            $table->timestamps();
            $table->index(['content_revision_id', 'approved_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_approvals');
        Schema::dropIfExists('quality_gate_runs');
        Schema::dropIfExists('claim_evidence');
        Schema::dropIfExists('fact_claims');
        Schema::dropIfExists('render_assets');
        Schema::dropIfExists('render_jobs');
        Schema::dropIfExists('content_slides');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('content_projects');
        Schema::dropIfExists('template_revisions');
        Schema::dropIfExists('templates');
        Schema::dropIfExists('media_licenses');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('decision_feedback');
        Schema::dropIfExists('decision_runs');
        Schema::dropIfExists('decision_policy_versions');
        Schema::dropIfExists('agent_tool_calls');
        Schema::dropIfExists('agent_runs');
        Schema::dropIfExists('brain_release_items');
        Schema::dropIfExists('brain_releases');
        Schema::dropIfExists('brain_revisions');
        Schema::dropIfExists('brain_documents');
        Schema::dropIfExists('agent_definitions');
    }
};
