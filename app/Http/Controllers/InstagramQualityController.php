<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Services\Instagram\ContentQuality;
use App\Services\Instagram\InstagramInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Skor hook, cek caption, dan analisa pola performa akun. */
class InstagramQualityController extends Controller
{
    public function scoreHooks(InstagramBrand $brand, InstagramContentDraft $draft, ContentQuality $quality)
    {
        try {
            return response()->json($quality->scoreHooks($brand, $draft));
        } catch (ProviderException $e) {
            Log::warning('Skor hook gagal.', $e->context() + ['draft_id' => $draft->id]);

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function checkCaption(Request $request, InstagramBrand $brand, InstagramContentDraft $draft, ContentQuality $quality)
    {
        // Memakai isi kotak saat ini (boleh belum disimpan).
        $data = $request->validate([
            'caption' => ['required', 'string', 'max:5000'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            return response()->json($quality->checkCaption($brand, $data['caption'], $data['hashtags'] ?? ''));
        } catch (ProviderException $e) {
            Log::warning('Cek caption gagal.', $e->context() + ['draft_id' => $draft->id]);

            // Pengecekan aturan tetap ditampilkan walau Claude gagal.
            return response()->json([
                'message' => $e->getMessage(),
                'rules' => $quality->captionRules($brand, $data['caption'], $data['hashtags'] ?? ''),
            ], 422);
        }
    }

    public function analyzePerformance(InstagramBrand $brand, InstagramInsights $insights, ContentQuality $quality)
    {
        $back = redirect()->route('instagram.insights', $brand);

        try {
            $quality->analyzePerformance($brand, $insights->overview($brand)['media']);
        } catch (ProviderException $e) {
            Log::warning('Analisa performa gagal.', $e->context() + ['brand_id' => $brand->id]);

            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', 'Pola konten akun berhasil disimpulkan.');
    }
}
