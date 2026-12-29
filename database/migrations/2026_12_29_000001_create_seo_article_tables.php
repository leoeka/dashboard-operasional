<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Article SEO Checker: artikel yang diperiksa, riwayat versinya, dan content brief.
 *
 * Hasil pemeriksaan disimpan sebagai JSON di baris artikel karena selalu dibaca
 * utuh bersama artikelnya; tidak ada laporan lintas artikel yang perlu query per kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');                       // Judul artikel (H1)
            $table->string('website')->nullable();         // domain, mis. exitobali.com
            $table->string('article_type', 30)->default('blog');
            $table->string('main_keyword')->nullable();
            $table->json('secondary_keywords')->nullable(); // [{keyword, source: tim|saran}]
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('slug')->nullable();
            $table->text('source_url')->nullable();
            $table->longText('content_html')->nullable();

            $table->json('last_report')->nullable();
            $table->unsignedTinyInteger('last_score')->nullable();
            $table->timestamp('last_checked_at')->nullable();

            $table->json('link_status')->nullable();
            $table->timestamp('link_checked_at')->nullable();

            $table->string('similarity_status', 20)->nullable(); // queued|running|done|failed
            $table->json('similarity_result')->nullable();
            $table->timestamp('similarity_checked_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('website');
        });

        Schema::create('seo_article_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seo_article_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->string('main_keyword')->nullable();
            $table->json('secondary_keywords')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('slug')->nullable();
            $table->longText('content_html')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('summary')->nullable(); // ringkasan hasil cek saat versi ini disimpan
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['seo_article_id', 'version']);
        });

        Schema::create('seo_content_briefs', function (Blueprint $table) {
            $table->id();
            $table->string('main_keyword');
            $table->json('secondary_keywords')->nullable();
            $table->text('audience')->nullable();
            $table->string('intent', 30)->default('informational');
            $table->string('website')->nullable();
            $table->text('notes')->nullable();
            $table->json('brief')->nullable();
            $table->foreignId('seo_article_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_content_briefs');
        Schema::dropIfExists('seo_article_versions');
        Schema::dropIfExists('seo_articles');
    }
};
