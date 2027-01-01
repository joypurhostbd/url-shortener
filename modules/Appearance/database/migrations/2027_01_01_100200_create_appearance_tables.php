<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('parent_slug', 80)->nullable()->index();
            $table->string('color_scheme', 20)->default('default');
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_system')->default(false);
            $table->json('tokens')->nullable();
            $table->text('custom_css')->nullable();
            $table->text('header_html')->nullable();
            $table->text('footer_html')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_slots', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('placement', 64)->unique();
            $table->string('name', 120);
            $table->string('image_url', 2048)->nullable();
            $table->string('target_url', 2048)->nullable();
            $table->string('alt_text', 180)->nullable();
            $table->text('html_snippet')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('hide_for_paid_plans')->default(true);
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_slots');
        Schema::dropIfExists('themes');
    }
};
