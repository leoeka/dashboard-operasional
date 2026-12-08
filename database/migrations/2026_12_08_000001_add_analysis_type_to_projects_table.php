<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memisahkan analisa SEO milik klien Exito dari riset SEO kompetitor.
 *
 * - analysis_type 'client'     : proyek klien biasa (semua proyek lama otomatis bernilai ini).
 * - analysis_type 'competitor' : riset kompetitor. Tidak punya baris di tabel clients dan
 *                                tidak muncul di CRM, daftar proyek, dashboard, maupun laporan klien.
 * - competitor_for_client_id   : klien Exito yang menjadi pembanding riset kompetitor ini.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'analysis_type')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('analysis_type', 20)->default('client')->after('status')->index();
                $table->foreignId('competitor_for_client_id')->nullable()->after('analysis_type')
                    ->constrained('clients')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'analysis_type')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropConstrainedForeignId('competitor_for_client_id');
                $table->dropIndex(['analysis_type']);
                $table->dropColumn('analysis_type');
            });
        }
    }
};
