<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penilaian Claude per hari: layak dipakai, perlu diperbaiki, atau sebaiknya diganti.
        Schema::table('instagram_weekly_plans', function (Blueprint $table) {
            $table->json('review')->nullable()->after('days');
            $table->timestamp('reviewed_at')->nullable()->after('review');
        });
    }

    public function down(): void
    {
        Schema::table('instagram_weekly_plans', function (Blueprint $table) {
            $table->dropColumn(['review', 'reviewed_at']);
        });
    }
};
