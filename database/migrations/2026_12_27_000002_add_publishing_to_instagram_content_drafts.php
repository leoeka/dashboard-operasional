<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            // File gambar/video yang diunggah tim untuk diposting (path di disk public).
            $table->json('media_paths')->nullable()->after('visual_notes');
            // null | queued | processing | published | failed
            $table->string('publish_status', 20)->nullable()->after('status');
            $table->text('publish_error')->nullable()->after('publish_status');
            $table->json('ig_child_container_ids')->nullable()->after('publish_error');
            $table->string('ig_container_id')->nullable()->after('ig_child_container_ids');
            $table->string('ig_media_id')->nullable()->after('ig_container_id');
            $table->string('ig_permalink')->nullable()->after('ig_media_id');
            $table->timestamp('published_at')->nullable()->after('ig_permalink');
            $table->foreignId('published_by')->nullable()->after('published_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('instagram_content_drafts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_by');
            $table->dropColumn([
                'media_paths', 'publish_status', 'publish_error', 'ig_child_container_ids',
                'ig_container_id', 'ig_media_id', 'ig_permalink', 'published_at',
            ]);
        });
    }
};
