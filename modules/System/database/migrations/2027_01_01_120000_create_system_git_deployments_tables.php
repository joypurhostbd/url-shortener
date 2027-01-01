<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_git_deployments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger_type', 24);
            $table->string('strategy', 32);
            $table->string('branch', 120);
            $table->string('from_commit', 64)->nullable();
            $table->string('to_commit', 64)->nullable();
            $table->string('commit_message', 500)->nullable();
            $table->string('commit_author', 191)->nullable();
            $table->string('release_path', 512)->nullable();
            $table->string('status', 32);
            $table->text('failure_message')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['branch', 'status']);
        });

        Schema::create('system_git_deployment_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deployment_id')->constrained('system_git_deployments')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->string('step_key', 64);
            $table->string('step_name', 160);
            $table->string('step_type', 32);
            $table->string('status', 24);
            $table->smallInteger('exit_code')->nullable();
            $table->longText('output_log')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['deployment_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_git_deployment_steps');
        Schema::dropIfExists('system_git_deployments');
    }
};
