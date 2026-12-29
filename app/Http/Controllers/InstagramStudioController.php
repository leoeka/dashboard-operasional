<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Jobs\GenerateInstagramWeeklyPlanJob;
use App\Models\Client;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\InstagramWeeklyPlan;
use App\Services\Instagram\ContentStudio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Instagram Studio tahap 1: profil brand, pembuatan konten dengan Claude,
 * dan rencana konten mingguan. Semua hasil AI berupa draf yang disetujui tim.
 */
class InstagramStudioController extends Controller
{
    public function index()
    {
        $brands = InstagramBrand::query()
            ->with('client')
            ->withCount(['drafts', 'weeklyPlans'])
            ->orderBy('name')
            ->get();

        return view('instagram.index', compact('brands'));
    }

    public function createBrand()
    {
        return view('instagram.brand-form', [
            'brand' => new InstagramBrand(['language' => 'id']),
            'clients' => Client::orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function storeBrand(Request $request)
    {
        $brand = InstagramBrand::create($this->validatedBrand($request));

        return redirect()->route('instagram.brands.show', $brand)->with('success', 'Profil brand tersimpan. Sekarang Anda bisa membuat konten.');
    }

    public function editBrand(InstagramBrand $brand)
    {
        return view('instagram.brand-form', [
            'brand' => $brand,
            'clients' => Client::orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function updateBrand(Request $request, InstagramBrand $brand)
    {
        $brand->update($this->validatedBrand($request));

        return redirect()->route('instagram.brands.show', $brand)->with('success', 'Profil brand diperbarui.');
    }

    public function showBrand(InstagramBrand $brand)
    {
        $brand->load(['client']);

        return view('instagram.studio', [
            'brand' => $brand,
            'drafts' => $brand->drafts()->with('approver')->limit(30)->get(),
            'plans' => $brand->weeklyPlans()->limit(12)->get(),
            'nextMonday' => now(config('finance.timezone', 'Asia/Makassar'))->next(Carbon::MONDAY)->toDateString(),
        ]);
    }

    public function generateDraft(Request $request, InstagramBrand $brand, ContentStudio $studio)
    {
        $validated = $request->validate([
            'format' => ['required', Rule::in(array_keys(InstagramContentDraft::FORMATS))],
            'goal' => ['nullable', Rule::in(array_keys(InstagramContentDraft::GOALS))],
            'topic' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $result = $studio->generateContent($brand, $validated['format'], $validated['goal'] ?? null, $validated['topic'] ?? null, $validated['notes'] ?? null);
        } catch (ProviderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $draft = $brand->drafts()->create($result + [
            'format' => $validated['format'],
            'goal' => $validated['goal'] ?? null,
            'status' => InstagramContentDraft::STATUS_DRAFT,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('instagram.drafts.show', [$brand, $draft])->with('success', 'Draf konten dibuat. Pilih hook, sesuaikan isinya, lalu setujui.');
    }

    public function showDraft(InstagramBrand $brand, InstagramContentDraft $draft)
    {
        return view('instagram.draft', compact('brand', 'draft'));
    }

    public function updateDraft(Request $request, InstagramBrand $brand, InstagramContentDraft $draft)
    {
        $validated = $request->validate([
            'topic' => ['nullable', 'string', 'max:255'],
            'hook' => ['required', 'string', 'max:2000'],
            'script' => ['required', 'string', 'max:20000'],
            'caption' => ['required', 'string', 'max:2200'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
            'visual_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Isi yang diubah harus disetujui ulang.
        $draft->update($validated + [
            'status' => InstagramContentDraft::STATUS_DRAFT,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return redirect()->route('instagram.drafts.show', [$brand, $draft])->with('success', 'Perubahan tersimpan.');
    }

    public function approveDraft(InstagramBrand $brand, InstagramContentDraft $draft)
    {
        $draft->update([
            'status' => InstagramContentDraft::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('instagram.drafts.show', [$brand, $draft])->with('success', 'Konten disetujui.');
    }

    public function destroyDraft(InstagramBrand $brand, InstagramContentDraft $draft)
    {
        if ($draft->isPublishing()) {
            return back()->with('error', 'Draf ini sedang diposting ke Instagram. Tunggu sampai selesai sebelum menghapus.');
        }

        // File masih dibutuhkan Facebook/Threads/TikTok/YouTube selama posting lintas platform berjalan.
        if ($draft->crossposts()->whereIn('status', ['queued', 'processing'])->exists()) {
            return back()->with('error', 'Draf ini sedang diposting ke platform lain. Tunggu sampai selesai sebelum menghapus.');
        }

        $wasPublished = $draft->isPublished();
        $draft->deleteWithMedia();

        return redirect()->route('instagram.brands.show', $brand)->with('success', $wasPublished
            ? 'Draf dihapus dari dashboard. Postingan yang sudah tayang tetap ada di Instagram.'
            : 'Draf dihapus.');
    }

    public function generatePlan(Request $request, InstagramBrand $brand)
    {
        $validated = $request->validate([
            'week_start' => ['required', 'date'],
            'goal' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = $brand->weeklyPlans()->create([
            'week_start' => Carbon::parse($validated['week_start'])->toDateString(),
            'goal' => $validated['goal'] ?? null,
            'status' => InstagramWeeklyPlan::STATUS_GENERATING,
            'created_by' => Auth::id(),
        ]);

        GenerateInstagramWeeklyPlanJob::dispatch($plan);

        return redirect()->route('instagram.plans.show', [$brand, $plan])->with('success', 'Rencana mingguan sedang dibuat. Biasanya selesai dalam 1–3 menit.');
    }

    public function showPlan(InstagramBrand $brand, InstagramWeeklyPlan $plan)
    {
        return view('instagram.plan', compact('brand', 'plan'));
    }

    public function updatePlan(Request $request, InstagramBrand $brand, InstagramWeeklyPlan $plan)
    {
        abort_if($plan->isGenerating() || empty($plan->days), 409);

        $validated = $request->validate([
            'summary' => ['nullable', 'string', 'max:2000'],
            'days' => ['required', 'array', 'size:7'],
            'days.*.format' => ['required', Rule::in(array_keys(InstagramContentDraft::FORMATS))],
            'days.*.pillar' => ['nullable', 'string', 'max:255'],
            'days.*.topic' => ['nullable', 'string', 'max:255'],
            'days.*.hook' => ['nullable', 'string', 'max:2000'],
            'days.*.script' => ['nullable', 'string', 'max:20000'],
            'days.*.caption' => ['nullable', 'string', 'max:2200'],
            'days.*.hashtags' => ['nullable', 'string', 'max:2000'],
            'days.*.best_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
        ]);

        $days = collect($plan->days)->values()->map(fn ($day, $i) => array_merge($day, array_map(
            fn ($value) => trim((string) $value),
            $validated['days'][$i] ?? []
        )))->all();

        $plan->update([
            'summary' => $validated['summary'] ?? $plan->summary,
            'days' => $days,
            'status' => InstagramWeeklyPlan::STATUS_READY,
            'approved_by' => null,
            'approved_at' => null,
        ]);
        // Isi berubah: penilaian lama tidak berlaku lagi.
        $plan->forceFill(['review' => null, 'reviewed_at' => null])->save();

        return redirect()->route('instagram.plans.show', [$brand, $plan])->with('success', 'Rencana diperbarui.');
    }

    public function approvePlan(InstagramBrand $brand, InstagramWeeklyPlan $plan)
    {
        abort_if($plan->isGenerating() || empty($plan->days), 409);

        $plan->update([
            'status' => InstagramWeeklyPlan::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('instagram.plans.show', [$brand, $plan])->with('success', 'Rencana minggu ini disetujui.');
    }

    public function regeneratePlan(InstagramBrand $brand, InstagramWeeklyPlan $plan)
    {
        abort_unless($plan->status === InstagramWeeklyPlan::STATUS_FAILED, 409);

        $plan->update(['status' => InstagramWeeklyPlan::STATUS_GENERATING, 'error' => null]);
        GenerateInstagramWeeklyPlanJob::dispatch($plan);

        return redirect()->route('instagram.plans.show', [$brand, $plan])->with('success', 'Rencana sedang dibuat ulang.');
    }

    /** Menjadikan satu hari di rencana sebagai draf konten yang bisa diedit lebih detail. */
    public function planDayToDraft(InstagramBrand $brand, InstagramWeeklyPlan $plan, int $day)
    {
        $entry = collect($plan->days ?? [])->firstWhere('day', $day);
        abort_unless($entry, 404);

        $draft = $brand->drafts()->create([
            'format' => $entry['format'] ?? 'single',
            'topic' => $entry['topic'] ?? null,
            'hook_options' => filled($entry['hook'] ?? null) ? [$entry['hook']] : [],
            'hook' => $entry['hook'] ?? null,
            'script' => $entry['script'] ?? null,
            'caption' => $entry['caption'] ?? null,
            'hashtags' => $entry['hashtags'] ?? null,
            'status' => InstagramContentDraft::STATUS_DRAFT,
            'created_by' => Auth::id(),
        ]);

        // Usulan jadwal dari rencana (tanggal + jam posting WITA). Belum berlaku sampai tim menjadwalkan.
        try {
            if (filled($entry['date'] ?? null)) {
                $time = preg_match('/^\d{1,2}[:.]\d{2}/', (string) ($entry['best_time'] ?? ''), $m) ? str_replace('.', ':', $m[0]) : '19:00';
                $suggested = \Illuminate\Support\Carbon::parse($entry['date'] . ' ' . $time, config('finance.timezone', 'Asia/Makassar'))->utc();
                if ($suggested->isFuture()) {
                    $draft->forceFill(['scheduled_at' => $suggested])->save();
                }
            }
        } catch (\Throwable) {
            // Format tanggal dari rencana tidak terbaca: tim isi jadwal sendiri.
        }

        // Claude melengkapi: 3 pilihan hook baru + arahan visual, lalu langsung menilai hook-nya.
        // Kalau Claude gagal, draf tetap dibuat dengan isi dari rencana.
        $quality = app(\App\Services\Instagram\ContentQuality::class);
        try {
            $quality->enrichPlanDraft($brand, $draft, $entry['pillar'] ?? null);
        } catch (\App\Exceptions\ProviderException $e) {
            \Illuminate\Support\Facades\Log::warning('Melengkapi draf dari rencana gagal.', $e->context() + ['draft_id' => $draft->id]);

            return redirect()->route('instagram.drafts.show', [$brand, $draft])
                ->with('success', "Hari {$day} disalin menjadi draf konten.")
                ->with('error', 'Claude belum bisa menambahkan pilihan hook dan arahan visual (' . $e->getMessage() . '). Draf tetap bisa diedit manual.');
        }

        try {
            $quality->scoreHooks($brand, $draft->fresh());
        } catch (\App\Exceptions\ProviderException) {
            // Skor bisa dibuat nanti dengan tombol "Nilai hook".
        }

        return redirect()->route('instagram.drafts.show', [$brand, $draft])
            ->with('success', "Hari {$day} disalin menjadi draf. Claude menambahkan pilihan hook, skornya, dan arahan visual. Cek, edit bila perlu, lalu setujui.");
    }

    /** Claude menilai tiap hari di rencana (layak / perbaiki / ganti). */
    public function reviewPlan(InstagramBrand $brand, InstagramWeeklyPlan $plan, \App\Services\Instagram\ContentQuality $quality)
    {
        abort_if($plan->isGenerating() || empty($plan->days), 409);

        try {
            $quality->reviewPlan($brand, $plan);
        } catch (\App\Exceptions\ProviderException $e) {
            \Illuminate\Support\Facades\Log::warning('Penilaian rencana gagal.', $e->context() + ['plan_id' => $plan->id]);

            return redirect()->route('instagram.plans.show', [$brand, $plan])->with('error', $e->getMessage());
        }

        return redirect()->route('instagram.plans.show', [$brand, $plan])->with('success', 'Claude selesai menilai rencana minggu ini.');
    }

    private function validatedBrand(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'instagram_username' => ['nullable', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'language' => ['required', Rule::in(array_keys(InstagramBrand::LANGUAGES))],
            'audience' => ['nullable', 'string', 'max:2000'],
            'voice' => ['nullable', 'string', 'max:2000'],
            'services' => ['nullable', 'string', 'max:3000'],
            'content_pillars' => ['nullable', 'string', 'max:2000'],
            'hook_formulas' => ['nullable', 'string', 'max:3000'],
            'words_to_use' => ['nullable', 'string', 'max:1000'],
            'words_to_avoid' => ['nullable', 'string', 'max:1000'],
        ], [
            'instagram_username.regex' => 'Username Instagram hanya boleh berisi huruf, angka, titik, dan garis bawah.',
        ]);
    }
}
