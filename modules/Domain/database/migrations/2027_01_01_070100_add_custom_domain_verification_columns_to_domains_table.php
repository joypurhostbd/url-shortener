<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table): void {
            $table->foreignId('workspace_id')->nullable()->after('user_id')->constrained('workspaces')->nullOnDelete();
            $table->string('verification_token', 64)->nullable()->after('not_found_redirect_url');
            $table->string('verification_method', 16)->default('txt')->after('verification_token');
            $table->timestamp('last_checked_at')->nullable()->after('verified_at');
            $table->string('verification_error', 255)->nullable()->after('last_checked_at');

            $table->index(['workspace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('domains', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('workspace_id');
            $table->dropColumn(['verification_token', 'verification_method', 'last_checked_at', 'verification_error']);
        });
    }
};
