<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat analisa SEO. Setiap kali "Generate Audit Baru" dijalankan ulang untuk
 * proyek yang sudah pernah dianalisa, hasil sebelumnya disalin utuh ke sini
 * sebelum dikosongkan, sehingga Workspace selalu menampilkan hasil terbaru
 * dan hasil lama tetap bisa dibuka serta diunduh PDF-nya.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('seo_analysis_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->longText('snapshot');
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'archived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_analysis_runs');
    }
};
