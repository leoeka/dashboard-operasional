<?php

namespace App\Services\Renewal;

use App\Mail\OpsDigestMail;
use App\Models\OpsAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Mengirim notifikasi internal lewat email ke tim (config renewal.notify_email).
 * Tanpa alamat, notifikasi tetap tampil di dashboard Renewal & Maintenance.
 */
class OpsNotifier
{
    /** @return list<string> */
    public function recipients(): array
    {
        return collect(explode(',', (string) config('renewal.notify_email')))
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->values()
            ->all();
    }

    /** Kirim segera (untuk kejadian mendesak seperti website down). */
    public function sendNow(OpsAlert $alert): void
    {
        $this->deliver(collect([$alert]), '[Penting] ' . $alert->title);
    }

    /** Ringkasan harian semua notifikasi yang belum pernah diemail. */
    public function sendDigest(): int
    {
        $alerts = OpsAlert::whereNull('emailed_at')->orderByDesc('created_at')->limit(100)->get();
        if ($alerts->isEmpty()) {
            return 0;
        }

        $this->deliver($alerts, 'Ringkasan Renewal & Maintenance: ' . $alerts->count() . ' notifikasi');

        return $alerts->count();
    }

    private function deliver(Collection $alerts, string $subject): void
    {
        $to = $this->recipients();
        if ($to === []) {
            return;
        }

        try {
            Mail::to($to)->send(new OpsDigestMail($alerts, $subject));
            OpsAlert::whereIn('id', $alerts->pluck('id'))->update(['emailed_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('Email notifikasi internal gagal.', ['error' => $e->getMessage()]);
        }
    }
}
