<?php

namespace App\Jobs;

use App\Exceptions\ProviderException;
use App\Models\InstagramWeeklyPlan;
use App\Services\Instagram\ContentStudio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Rencana konten 7 hari dibuat di antrean karena jawabannya panjang
 * (bisa lebih dari satu menit), lalu halamannya memperbarui sendiri.
 */
class GenerateInstagramWeeklyPlanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Kalau draf/rencana dihapus saat masih di antrean, job dibuang tanpa error. */
    public bool $deleteWhenMissingModels = true;

    public int $tries = 1;
    public int $timeout = 280;

    public function __construct(public InstagramWeeklyPlan $plan)
    {
    }

    public function handle(ContentStudio $studio): void
    {
        $plan = $this->plan->fresh(['brand']);
        if (!$plan || !$plan->isGenerating()) {
            return;
        }

        try {
            $result = $studio->generateWeeklyPlan($plan->brand, $plan->week_start->copy(), $plan->goal);

            $plan->update([
                'summary' => $result['summary'],
                'days' => $result['days'],
                'status' => InstagramWeeklyPlan::STATUS_READY,
                'error' => null,
            ]);
        } catch (ProviderException $e) {
            $plan->update(['status' => InstagramWeeklyPlan::STATUS_FAILED, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('GenerateInstagramWeeklyPlanJob gagal.', ['plan' => $plan->id, 'error' => ProviderException::sanitise($e->getMessage())]);
            $plan->update(['status' => InstagramWeeklyPlan::STATUS_FAILED, 'error' => 'Rencana gagal dibuat. Coba buat ulang.']);
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->plan->fresh()?->update(['status' => InstagramWeeklyPlan::STATUS_FAILED, 'error' => 'Rencana gagal dibuat (waktu habis). Coba buat ulang.']);
    }
}
