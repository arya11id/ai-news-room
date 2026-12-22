<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->timestampTz('created_at');
            $table->timestampTz('resolved_at')->nullable();
        });
        DB::statement('CREATE UNIQUE INDEX oauth_one_active_alert ON oauth_alerts (social_account_id) WHERE resolved_at IS NULL');
        Schema::create('oauth_alert_reads', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alert_id')->constrained('oauth_alerts')->cascadeOnDelete();
            $table->timestampTz('read_at');
            $table->primary(['user_id', 'alert_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_alert_reads');
        Schema::dropIfExists('oauth_alerts');
    }
};
