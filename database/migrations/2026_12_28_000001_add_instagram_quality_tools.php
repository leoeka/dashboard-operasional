<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skor hook terakhir dari Claude untuk draf ini.
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            $table->json('hook_scores')->nullable()->after('hook_options');
        });

        // Kesimpulan pola performa akun sendiri (analisa outlier).
        Schema::table('instagram_brands', function (Blueprint $table) {
            $table->json('performance_analysis')->nullable()->after('competitor_analyzed_at');
            $table->timestamp('performance_analyzed_at')->nullable()->after('performance_analysis');
        });
    }

    public function down(): void
    {
        Schema::table('instagram_brands', function (Blueprint $table) {
            $table->dropColumn(['performance_analysis', 'performance_analyzed_at']);
        });
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            $table->dropColumn('hook_scores');
        });
    }
};
