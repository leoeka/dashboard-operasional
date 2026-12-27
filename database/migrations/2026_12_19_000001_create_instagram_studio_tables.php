<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Instagram Studio tahap 1: profil brand, draf konten, dan rencana mingguan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instagram_brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name');
            $table->string('instagram_username')->nullable();
            $table->string('language', 20)->default('id');
            $table->text('audience')->nullable();
            $table->text('voice')->nullable();
            $table->text('services')->nullable();
            $table->text('content_pillars')->nullable();
            $table->text('hook_formulas')->nullable();
            $table->text('words_to_use')->nullable();
            $table->text('words_to_avoid')->nullable();
            $table->timestamps();
        });

        Schema::create('instagram_content_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_brand_id')->constrained('instagram_brands')->cascadeOnDelete();
            $table->string('format', 20);
            $table->string('goal', 30)->nullable();
            $table->string('topic')->nullable();
            $table->json('hook_options')->nullable();
            $table->text('hook')->nullable();
            $table->longText('script')->nullable();
            $table->text('caption')->nullable();
            $table->text('hashtags')->nullable();
            $table->text('visual_notes')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('instagram_weekly_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_brand_id')->constrained('instagram_brands')->cascadeOnDelete();
            $table->date('week_start');
            $table->text('goal')->nullable();
            $table->text('summary')->nullable();
            $table->json('days')->nullable();
            $table->string('status', 20)->default('generating')->index();
            $table->text('error')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instagram_weekly_plans');
        Schema::dropIfExists('instagram_content_drafts');
        Schema::dropIfExists('instagram_brands');
    }
};
