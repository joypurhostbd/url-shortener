<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('links', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('domain_id')->constrained('domains')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->char('anonymous_token', 64)->nullable();
            $table->string('slug', 128);
            $table->text('original_url');
            $table->string('title', 255)->nullable();
            $table->string('status', 32)->default('active');
            $table->unsignedSmallInteger('redirect_type')->default(302);
            $table->string('password_hash', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('max_clicks')->nullable();
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamp('last_clicked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['domain_id', 'slug']);
            $table->index(['user_id', 'created_at']);
            $table->index(['anonymous_token', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
