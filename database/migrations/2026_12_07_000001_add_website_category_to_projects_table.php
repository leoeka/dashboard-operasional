<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori website resmi (config/website_categories.php). Kolom terpisah dari
 * `type` supaya proyek lama yang "Jenis Website"-nya diketik bebas tetap utuh;
 * kategori proyek lama dibiarkan kosong dan diisi lewat halaman Edit Proyek.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'website_category')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('website_category', 50)->nullable()->after('type')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'website_category')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropIndex(['website_category']);
                $table->dropColumn('website_category');
            });
        }
    }
};
