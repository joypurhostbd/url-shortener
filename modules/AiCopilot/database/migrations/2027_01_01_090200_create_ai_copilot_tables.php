<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_credit_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('workspace_id')->nullable()->index();
            $table->string('period_ym', 7);
            $table->unsignedInteger('credits_used')->default(0);
            $table->unsignedInteger('credits_limit')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'period_ym']);
        });

        Schema::create('ai_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('workspace_id')->nullable()->index();
            $table->string('feature', 40)->index();
            $table->string('provider', 32)->index();
            $table->string('model', 100);
            $table->unsignedSmallInteger('credits_cost')->default(1);
            $table->string('prompt_summary', 255);
            $table->json('response_json')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_credit_ledgers');
    }
};
