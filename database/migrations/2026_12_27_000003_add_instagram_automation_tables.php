<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jadwal posting (UTC). Saat status posting kosong, nilainya hanya usulan
        // dari rencana mingguan; saat status 'scheduled', ini jadwal yang berlaku.
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('publish_status');
        });

        // Riset kompetitor lewat Business Discovery.
        Schema::create('instagram_competitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_brand_id')->constrained('instagram_brands')->cascadeOnDelete();
            $table->string('username');
            $table->json('snapshot')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->text('fetch_error')->nullable();
            $table->timestamps();

            $table->unique(['instagram_brand_id', 'username']);
        });

        // Hasil analisa Claude atas kompetitor (satu per brand, yang terbaru).
        Schema::table('instagram_brands', function (Blueprint $table) {
            $table->json('competitor_analysis')->nullable()->after('words_to_avoid');
            $table->timestamp('competitor_analyzed_at')->nullable()->after('competitor_analysis');
        });
    }

    public function down(): void
    {
        Schema::table('instagram_brands', function (Blueprint $table) {
            $table->dropColumn(['competitor_analysis', 'competitor_analyzed_at']);
        });
        Schema::dropIfExists('instagram_competitors');
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            $table->dropColumn('scheduled_at');
        });
    }
};
