<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('publish_targets',function (Blueprint $t) {
            $t->id();
            $t->foreignId('content_revision_id')->constrained()->restrictOnDelete();
            $t->foreignId('social_account_id')->constrained()->restrictOnDelete();
            $t->foreignId('confirmed_by')->constrained('users')->restrictOnDelete();
            $t->timestampTz('confirmed_at');
            $t->string('operation',32);
            $t->char('digest',64);
            $t->string('status',32);
            $t->jsonb('children')->nullable();
            $t->string('container_id',40)->nullable();
            $t->string('media_id',40)->nullable();
            $t->timestampTz('check_after')->nullable();
            $t->unsignedSmallInteger('polls')->default(0);
            $t->timestampsTz();
            $t->unique(['content_revision_id','social_account_id','operation'],'publish_once');
            $t->index(['status','check_after']);
        });
    }

    public function down(): void
    {
        if (DB::table('publish_targets')->exists()) throw new RuntimeException('Keep publication history');
        Schema::drop('publish_targets');
    }
};
