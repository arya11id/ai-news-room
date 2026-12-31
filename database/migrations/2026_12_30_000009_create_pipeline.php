<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
    public function up(): void
    {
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
        Schema::create('agent_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_run_id')->constrained('workflow_runs');
            $table->string('stage');
            $table->string('stage_key',64)->unique();
            $table->foreign('agent_definition_id')->references('id')->on('agent_definitions');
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
        Schema::create('templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('orientation', 191);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['name']);
        });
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
        Schema::create('content_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_run_id')->unique()->constrained('workflow_runs');
            $table->unsignedBigInteger('topic_cluster_id')->nullable();
            $table->unsignedBigInteger('creator_id')->nullable();
            $table->text('title');
            $table->string('editorial_status', 191);
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['editorial_status', 'created_at']);
        });
        Schema::create('content_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('revision_hash',64);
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
        Schema::create('editorial_approvals', function (Blueprint $table): void {
            $table->id();
            $table->unique('content_revision_id');
            $table->unsignedBigInteger('content_revision_id');
            $table->unsignedBigInteger('approved_by');
            $table->timestamp('approved_at');
            $table->string('approval_status', 191);
            $table->string('approved_asset_set_hash', 191);
            $table->timestamps();
            $table->index(['content_revision_id', 'approved_at']);
        });
        foreach (['news-intelligence','trend-research','fact-editorial','instagram-strategist',
            'content-creative','humanizer-id','publishing','performance-learning'] as $i => $code) {
            \Illuminate\Support\Facades\DB::table('agent_definitions')->insert([
                'code'=>$code,'name'=>$code,'is_active'=>false,
                'config'=>json_encode(['position'=>$i+1,'tools'=>[],'publish'=>false]),
                'skill_manifest'=>json_encode(['status'=>'disabled','adapter_version'=>'g4.1']),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_approvals');
        Schema::dropIfExists('quality_gate_runs');
        Schema::dropIfExists('render_assets');
        Schema::dropIfExists('render_jobs');
        Schema::dropIfExists('content_slides');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('content_projects');
        Schema::dropIfExists('template_revisions');
        Schema::dropIfExists('templates');
        Schema::dropIfExists('agent_runs');
        Schema::dropIfExists('agent_definitions');
    }
};
