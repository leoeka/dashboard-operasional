<?php

namespace App\Http\Controllers;

use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\InstagramWeeklyPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Membersihkan data Instagram Studio: hapus rencana (satu atau beberapa
 * sekaligus) dan hapus profil brand beserta seluruh isinya.
 * Postingan yang sudah tayang di Instagram tidak ikut terhapus.
 */
class InstagramCleanupController extends Controller
{
    public function destroyPlan(InstagramBrand $brand, InstagramWeeklyPlan $plan)
    {
        $plan->delete();

        return redirect()->route('instagram.brands.show', $brand)
            ->with('success', 'Rencana ' . $plan->weekLabel() . ' dihapus. Draf yang sudah dibuat dari rencana ini tidak ikut terhapus.');
    }

    public function destroyBrand(Request $request, InstagramBrand $brand)
    {
        $request->validate([
            'confirm_name' => ['required', 'string'],
        ]);

        if (trim($request->input('confirm_name')) !== $brand->name) {
            return back()->withErrors(['confirm_name' => 'Nama brand tidak cocok. Ketik persis: ' . $brand->name]);
        }

        if ($brand->drafts()->whereIn('publish_status', [InstagramContentDraft::PUBLISH_QUEUED, InstagramContentDraft::PUBLISH_PROCESSING])->exists()) {
            return back()->with('error', 'Masih ada konten yang sedang diposting. Tunggu sampai selesai sebelum menghapus brand.');
        }

        $name = $brand->name;

        DB::transaction(function () use ($brand) {
            $brand->drafts()->get()->each->deleteWithMedia();
            // Rencana dan kompetitor ikut terhapus lewat cascade database; token hilang bersama baris brand.
            $brand->delete();
        });

        return redirect()->route('instagram.index')
            ->with('success', "Profil brand {$name} dan seluruh isinya sudah dihapus. Koneksi Instagram-nya ikut diputus.");
    }
}
