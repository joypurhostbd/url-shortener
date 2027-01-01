<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table): void {
            $table->foreignId('workspace_id')->nullable()->after('user_id')->constrained('workspaces')->nullOnDelete();
            $table->json('custom_params')->nullable()->after('original_url');
            $table->unsignedBigInteger('splash_page_id')->nullable()->after('redirect_type');
            $table->boolean('auto_media_splash')->default(false)->after('splash_page_id');

            $table->index(['workspace_id', 'created_at']);
            $table->index('splash_page_id');
        });

        Schema::create('link_targeting_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('link_id')->constrained('links')->cascadeOnDelete();
            $table->string('rule_type', 16);
            $table->char('country_code', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('device_type', 32)->nullable();
            $table->text('destination_url');
            $table->unsignedSmallInteger('priority')->default(0);
            $table->timestamps();

            $table->index(['link_id', 'rule_type', 'priority']);
        });

        Schema::create('link_pixels', function (Blueprint $table): void {
            $table->foreignId('link_id')->constrained('links')->cascadeOnDelete();
            $table->unsignedBigInteger('pixel_id');

            $table->primary(['link_id', 'pixel_id']);
            $table->index('pixel_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_pixels');
        Schema::dropIfExists('link_targeting_rules');

        Schema::table('links', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('workspace_id');
            $table->dropColumn(['custom_params', 'splash_page_id', 'auto_media_splash']);
        });
    }
};
