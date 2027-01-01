<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('host', 255)->unique();
            $table->string('scheme', 8)->default('https');
            $table->boolean('is_system')->default(true);
            $table->boolean('is_default')->default(false);
            $table->string('status', 32)->default('active');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('root_redirect_url', 2048)->nullable();
            $table->string('not_found_redirect_url', 2048)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_system']);
            $table->index('is_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
