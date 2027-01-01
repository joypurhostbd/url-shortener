<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_hits', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 16);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->char('visitor_hash', 64);
            $table->boolean('is_bot')->default(false);
            $table->char('country_code', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('device_type', 32)->nullable();
            $table->string('os_name', 64)->nullable();
            $table->string('browser_name', 64)->nullable();
            $table->string('referer_host', 255)->nullable();
            $table->timestamp('clicked_at');

            $table->index(['subject_type', 'subject_id', 'clicked_at']);
            $table->index(['owner_user_id', 'clicked_at']);
            $table->index(['subject_type', 'subject_id', 'visitor_hash']);
        });

        Schema::create('analytics_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 16);
            $table->unsignedBigInteger('subject_id');
            $table->date('stat_date');
            $table->unsignedBigInteger('total_hits')->default(0);
            $table->unsignedBigInteger('unique_hits')->default(0);
            $table->unsignedBigInteger('bot_hits')->default(0);

            $table->unique(['subject_type', 'subject_id', 'stat_date']);
            $table->index(['stat_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_stats');
        Schema::dropIfExists('analytics_hits');
    }
};
