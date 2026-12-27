<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instagram_brands', function (Blueprint $table) {
            // ID akun Instagram profesional yang terhubung (dari Meta).
            $table->string('ig_user_id')->nullable()->after('instagram_username');
            $table->string('ig_connected_username')->nullable()->after('ig_user_id');
            // Token disimpan terenkripsi (cast 'encrypted' di model).
            $table->text('ig_access_token')->nullable()->after('ig_connected_username');
            $table->timestamp('ig_token_expires_at')->nullable()->after('ig_access_token');
            $table->timestamp('ig_connected_at')->nullable()->after('ig_token_expires_at');
            $table->foreignId('ig_connected_by')->nullable()->after('ig_connected_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('instagram_brands', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ig_connected_by');
            $table->dropColumn(['ig_user_id', 'ig_connected_username', 'ig_access_token', 'ig_token_expires_at', 'ig_connected_at']);
        });
    }
};
