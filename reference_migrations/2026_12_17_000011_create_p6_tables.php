<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reference blueprint: reconcile Laravel auth/vendor migrations before importing.
return new class extends Migration {
    public function up(): void
    {
        // F10: Riwayat sinkronisasi analytics per akun
        Schema::create('analytics_sync_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('social_account_id');
            $table->string('status', 191);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->string('error_code', 191)->nullable();
            $table->timestamps();
            $table->index(['social_account_id', 'started_at']);
        });

        // F10: Metrik akun per hari, metric availability dan value nullable
        Schema::create('social_metric_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('social_account_id');
            $table->string('metric_key', 191);
            $table->timestamp('observed_at');
            $table->decimal('metric_value', 18, 4)->nullable();
            $table->string('availability', 191);
            $table->string('source_api', 191);
            $table->timestamps();
            $table->unique(['social_account_id', 'metric_key', 'observed_at']);
        });

        // F10: Metrik spesifik posting per waktu & provider
        Schema::create('post_metric_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('published_post_id');
            $table->string('metric_key', 191);
            $table->timestamp('observed_at');
            $table->decimal('metric_value', 18, 4)->nullable();
            $table->string('availability', 191);
            $table->timestamps();
            $table->unique(['published_post_id', 'metric_key', 'observed_at']);
        });

        // F17: Usulan perubahan scoring/brain, perlu persetujuan manusia
        Schema::create('learning_recommendations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('generated_by_agent_run_id')->nullable();
            $table->text('title');
            $table->jsonb('proposed_change');
            $table->string('status', 191);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // F17: Eksperimen konten dan hipotesis terukur
        Schema::create('experiments', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->text('hypothesis');
            $table->jsonb('variants');
            $table->string('status', 191);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // F18: Status service Laravel, Redis, DB, Hermes, renderer
        Schema::create('health_checks', function (Blueprint $table): void {
            $table->id();
            $table->string('service_name', 191);
            $table->string('status', 191);
            $table->integer('latency_ms')->nullable();
            $table->string('error_code', 191)->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            $table->index(['service_name', 'checked_at']);
        });

        // F18: Biaya token/model yang terukur per agent/step
        Schema::create('cost_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('agent_run_id')->nullable();
            $table->string('currency', 191);
            $table->decimal('amount', 18, 4);
            $table->jsonb('units');
            $table->timestamps();
            $table->index(['agent_run_id', 'created_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('cost_records');
        Schema::dropIfExists('health_checks');
        Schema::dropIfExists('experiments');
        Schema::dropIfExists('learning_recommendations');
        Schema::dropIfExists('post_metric_snapshots');
        Schema::dropIfExists('social_metric_snapshots');
        Schema::dropIfExists('analytics_sync_runs');
    }
};
