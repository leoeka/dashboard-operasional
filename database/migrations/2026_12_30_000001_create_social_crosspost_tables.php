<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Posting lintas platform: setelah konten tayang di Instagram, sistem ikut
 * memposting ke Facebook Page, Threads, TikTok, dan YouTube (Shorts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_brand_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20); // facebook|threads|tiktok|youtube
            $table->string('account_id');
            $table->string('account_name')->nullable();
            $table->text('access_token');             // terenkripsi
            $table->text('refresh_token')->nullable(); // terenkripsi
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('refresh_expires_at')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('default_enabled')->default(true);
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['instagram_brand_id', 'platform']);
        });

        Schema::create('social_crossposts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_content_draft_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('status', 20)->default('waiting'); // waiting|queued|processing|published|failed|skipped
            $table->json('settings')->nullable();
            $table->string('remote_id')->nullable();
            $table->string('permalink')->nullable();
            $table->json('state')->nullable(); // id container/publish yang sedang diproses
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['instagram_content_draft_id', 'platform']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_crossposts');
        Schema::dropIfExists('social_accounts');
    }
};
