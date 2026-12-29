<?php

namespace App\Http\Controllers;

use App\Jobs\PublishInstagramDraftJob;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Support\LocalTime;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Posting draf yang sudah disetujui ke Instagram. Tim mengunggah gambar/video,
 * mencentang konfirmasi, lalu sistem memposting lewat antrean.
 */
class InstagramPublishController extends Controller
{
    public const MAX_FILES = 10;

    /** 100 MB per file (batas upload server tetap berlaku). */
    public const MAX_KB = 102400;

    public function publish(Request $request, InstagramBrand $brand, InstagramContentDraft $draft)
    {
        if ($problem = $this->blocker($brand, $draft)) {
            return back()->with('error', $problem);
        }

        $maxFiles = $draft->format === 'story' ? 1 : self::MAX_FILES;

        $request->validate([
            'media' => ['required', 'array', 'min:1', 'max:' . $maxFiles],
            'media.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,mov', 'max:' . self::MAX_KB],
            'confirm' => ['accepted'],
            'when' => ['nullable', 'in:now,schedule'],
            'scheduled_at' => ['required_if:when,schedule', 'nullable', 'date_format:Y-m-d\\TH:i'],
            'crosspost' => ['nullable', 'array'],
            'crosspost.*' => ['in:1'],
            'tiktok_privacy' => ['nullable', 'in:PUBLIC_TO_EVERYONE,MUTUAL_FOLLOW_FRIENDS,FOLLOWER_OF_CREATOR,SELF_ONLY'],
            'tiktok_promote_own' => ['nullable', 'boolean'],
            'youtube_privacy' => ['nullable', 'in:public,unlisted,private'],
        ], [
            'scheduled_at.required_if' => 'Isi tanggal dan jam posting.',
            'media.required' => 'Unggah minimal satu gambar atau video.',
            'media.max' => $draft->format === 'story' ? 'Story hanya bisa satu gambar atau satu video.' : 'Maksimal 10 file (carousel).',
            'media.*.mimes' => 'Format yang diterima: JPG, PNG, WEBP, MP4, MOV.',
            'media.*.max' => 'Ukuran tiap file maksimal 100 MB.',
            'confirm.accepted' => 'Centang konfirmasi bahwa konten ini siap tayang di Instagram.',
        ]);

        $scheduleAt = null;
        if ($request->input('when') === 'schedule') {
            // Input jam dari tim dalam WITA, disimpan dalam UTC.
            $scheduleAt = Carbon::createFromFormat('Y-m-d\\TH:i', $request->input('scheduled_at'), config('finance.timezone', 'Asia/Makassar'))->utc();
            if ($scheduleAt->lte(now()->addMinutes(2))) {
                return back()->withInput()->withErrors(['scheduled_at' => 'Jadwal minimal 3 menit dari sekarang. Untuk langsung tayang, pilih "Posting sekarang".']);
            }
        }

        $this->deleteMedia($draft);

        $paths = [];
        foreach (array_values($request->file('media')) as $index => $file) {
            $paths[] = $this->store($file, $draft, $index + 1);
        }

        $draft->forceFill([
            'media_paths' => $paths,
            'publish_status' => $scheduleAt ? InstagramContentDraft::PUBLISH_SCHEDULED : InstagramContentDraft::PUBLISH_QUEUED,
            'scheduled_at' => $scheduleAt ?? $draft->scheduled_at,
            'publish_error' => null,
            'ig_child_container_ids' => null,
            'ig_container_id' => null,
            'published_by' => Auth::id(),
        ])->save();

        // Platform lain yang dipilih; diposting otomatis setelah Instagram tayang.
        app(\App\Services\Social\CrosspostManager::class)->prepare($draft, collect(array_keys((array) $request->input('crosspost', [])))
            ->filter(fn ($p) => in_array($p, \App\Models\SocialAccount::PLATFORMS, true))
            ->mapWithKeys(fn ($p) => [$p => match ($p) {
                'tiktok' => ['privacy_level' => (string) $request->input('tiktok_privacy', ''), 'promote_own_business' => $request->boolean('tiktok_promote_own', true)],
                'youtube' => ['privacy' => (string) $request->input('youtube_privacy', 'public')],
                default => [],
            }])
            ->all());

        if ($scheduleAt) {
            return redirect()->route('instagram.drafts.show', [$brand, $draft])
                ->with('success', 'Konten dijadwalkan tayang ' . LocalTime::format($scheduleAt) . '.');
        }

        PublishInstagramDraftJob::dispatch($draft);

        return redirect()->route('instagram.drafts.show', [$brand, $draft])
            ->with('success', 'Konten masuk antrean posting. Foto biasanya tayang dalam 1 menit, video bisa beberapa menit.');
    }

    /** Batalkan jadwal. File tetap disimpan supaya bisa dijadwalkan ulang. */
    public function cancelSchedule(InstagramBrand $brand, InstagramContentDraft $draft)
    {
        if (!$draft->isScheduled()) {
            return back()->with('error', 'Draf ini tidak sedang dijadwalkan.');
        }

        $draft->forceFill(['publish_status' => null])->save();

        return redirect()->route('instagram.drafts.show', [$brand, $draft])->with('success', 'Jadwal posting dibatalkan.');
    }

    /** Coba lagi setelah gagal, memakai file yang sama. */
    public function retry(Request $request, InstagramBrand $brand, InstagramContentDraft $draft)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Centang konfirmasi sebelum mencoba lagi.']);

        if ($draft->publish_status !== InstagramContentDraft::PUBLISH_FAILED || empty($draft->media_paths)) {
            return back()->with('error', 'Draf ini tidak dalam status gagal posting.');
        }

        if ($problem = $this->blocker($brand, $draft)) {
            return back()->with('error', $problem);
        }

        $draft->forceFill([
            'publish_status' => InstagramContentDraft::PUBLISH_QUEUED,
            'publish_error' => null,
            'ig_child_container_ids' => null,
            'ig_container_id' => null,
            'published_by' => Auth::id(),
        ])->save();

        PublishInstagramDraftJob::dispatch($draft);

        return redirect()->route('instagram.drafts.show', [$brand, $draft])->with('success', 'Posting dicoba lagi.');
    }

    private function blocker(InstagramBrand $brand, InstagramContentDraft $draft): ?string
    {
        return match (true) {
            !$brand->isConnected() => 'Hubungkan akun Instagram brand ini dulu.',
            !$draft->isApproved() => 'Setujui konten dulu sebelum diposting.',
            $draft->isPublished() => 'Konten ini sudah diposting.',
            $draft->isPublishing() => 'Konten ini sedang diproses untuk diposting.',
            $draft->isScheduled() => 'Konten ini sudah dijadwalkan. Batalkan jadwal dulu kalau ingin mengubahnya.',
            default => null,
        };
    }

    /** Simpan file. Gambar non-JPEG diubah ke JPEG karena Instagram hanya menerima JPEG. */
    private function store(UploadedFile $file, InstagramContentDraft $draft, int $number): string
    {
        $dir = 'instagram/drafts/' . $draft->id;
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        if (in_array($extension, ['mp4', 'mov'], true)) {
            return $file->storeAs($dir, $number . '.' . $extension, 'public');
        }

        if (in_array($extension, ['jpg', 'jpeg'], true)) {
            return $file->storeAs($dir, $number . '.jpg', 'public');
        }

        $image = function_exists('imagejpeg') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if ($image === false) {
            return $file->storeAs($dir, $number . '.' . $extension, 'public');
        }

        // Latar putih untuk PNG/WEBP transparan.
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($canvas);

        $path = $dir . '/' . $number . '.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    private function deleteMedia(InstagramContentDraft $draft): void
    {
        foreach ($draft->media_paths ?? [] as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
