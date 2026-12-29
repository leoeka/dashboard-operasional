<?php

namespace App\Services\Renewal;

use App\Models\FinanceSubscription;
use App\Models\Invoice;
use App\Models\OpsAlert;
use App\Models\RenewalCase;
use App\Services\Finance\FinanceClock;
use App\Services\Finance\FinanceCycle;
use App\Services\Finance\ReminderPolicy;
use Illuminate\Support\Collection;

/**
 * Pipeline renewal (REN-05), reminder internal (REN-02), dan daftar jatuh tempo (REN-09).
 *
 * Memakai jam dan aritmatika tanggal yang sama dengan mesin Finance, supaya
 * "7 hari lagi" di dashboard sama artinya dengan jadwal reminder ke klien.
 */
class RenewalTracker
{
    public function __construct(
        private FinanceCycle $cycle,
        private FinanceClock $clock,
        private ReminderPolicy $policy,
    ) {
    }

    /** Buat/perbarui baris pipeline untuk layanan aktif yang jatuh tempo dalam rentang terbesar dashboard. */
    public function syncCases(): int
    {
        $horizon = (int) max(config('renewal.windows', [60]));
        $created = 0;

        FinanceSubscription::active()
            ->whereNotNull('next_renewal_date')
            ->whereDate('next_renewal_date', '<=', $this->clock->today()->addDays($horizon)->toDateString())
            ->chunkById(100, function ($subscriptions) use (&$created) {
                foreach ($subscriptions as $subscription) {
                    $date = $this->clock->businessDate($subscription->next_renewal_date)->toDateString();
                    $case = RenewalCase::where('billing_subscription_id', $subscription->id)->whereDate('renewal_date', $date)->first();
                    if (!$case) {
                        $case = RenewalCase::create([
                            'billing_subscription_id' => $subscription->id, 'renewal_date' => $date,
                            'status' => RenewalCase::DEFAULT_STATUS, 'status_changed_at' => now(),
                        ]);
                        $case->events()->create(['to_status' => RenewalCase::DEFAULT_STATUS, 'note' => 'Masuk daftar renewal otomatis.', 'automatic' => true]);
                        $created++;
                    }
                    $this->attachInvoice($case);
                }
            });

        // Invoice yang sudah ditandai lunas di Finance ikut menggeser status pipeline.
        RenewalCase::whereNotIn('status', ['lunas', 'diperpanjang', 'tidak_diperpanjang'])
            ->whereNotNull('invoice_id')
            ->whereHas('invoice', fn ($q) => $q->where('status', 'paid'))
            ->each(fn (RenewalCase $case) => $case->moveTo('lunas', 'Invoice ditandai lunas di Finance.', null, true));

        return $created;
    }

    public function attachInvoice(RenewalCase $case): void
    {
        if ($case->invoice_id) {
            return;
        }

        $invoice = Invoice::where('billing_subscription_id', $case->billing_subscription_id)
            ->where('purpose', Invoice::PURPOSE_RENEWAL)
            ->whereDate('billing_period_start', $case->renewal_date->toDateString())
            ->first();

        if ($invoice) {
            $case->forceFill(['invoice_id' => $invoice->id])->save();
        }
    }

    /**
     * Notifikasi internal pada hari H-30/H-14/H-7/H-3 (sesuai jadwal layanan).
     * Selalu jalan, terlepas dari email ke klien dan dari pengaturan auto reminder.
     */
    public function raiseInternalReminders(): int
    {
        $raised = 0;

        FinanceSubscription::active()->whereNotNull('next_renewal_date')->with(['client:id,company_name', 'website:id,domain'])
            ->chunkById(100, function ($subscriptions) use (&$raised) {
                foreach ($subscriptions as $subscription) {
                    $days = $this->cycle->daysUntil($subscription->next_renewal_date);
                    if (!in_array($days, $this->policy->thresholdsFor($subscription), true)) {
                        continue;
                    }
                    $date = $this->clock->businessDate($subscription->next_renewal_date);
                    $alert = OpsAlert::raise(
                        "renewal:{$subscription->id}:{$date->toDateString()}:{$days}",
                        'renewal',
                        "H-{$days}: {$subscription->serviceLabel()} {$subscription->name} jatuh tempo " . $date->locale('id')->translatedFormat('j M Y'),
                        trim(($subscription->client?->company_name ?? '') . ($subscription->website ? ' · ' . $subscription->website->domain : '') . ' · Rp ' . number_format((float) $subscription->amount, 0, ',', '.')),
                        $days <= 3 ? 'danger' : 'warning',
                        route('renewal.index', ['days' => max(7, $days)], false),
                    );
                    if ($alert) {
                        $raised++;
                    }
                }
            });

        return $raised;
    }

    /**
     * Layanan yang jatuh tempo dalam $days hari (termasuk yang sudah lewat tapi belum ditutup).
     *
     * @return Collection<int, array{subscription:FinanceSubscription, days:int, case:?RenewalCase}>
     */
    public function upcoming(int $days, ?string $serviceType = null, ?string $caseStatus = null, ?string $search = null): Collection
    {
        $today = $this->clock->today();

        $subscriptions = FinanceSubscription::active()
            ->whereNotNull('next_renewal_date')
            ->whereDate('next_renewal_date', '<=', $today->addDays($days)->toDateString())
            ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType))
            ->when($search, function ($q) use ($search) {
                $term = '%' . $search . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', $term))
                    ->orWhereHas('website', fn ($s) => $s->where('domain', 'like', $term)));
            })
            ->with(['client:id,company_name', 'website:id,domain'])
            ->orderBy('next_renewal_date')
            ->get();

        $cases = RenewalCase::whereIn('billing_subscription_id', $subscriptions->pluck('id'))->get()
            ->keyBy(fn ($c) => $c->billing_subscription_id . '|' . $c->renewal_date->toDateString());

        return $subscriptions
            ->map(function (FinanceSubscription $s) use ($cases) {
                $date = $this->clock->businessDate($s->next_renewal_date)->toDateString();

                return [
                    'subscription' => $s,
                    'date' => $date,
                    'days' => $this->cycle->daysUntil($s->next_renewal_date),
                    'case' => $cases->get($s->id . '|' . $date),
                ];
            })
            ->when($caseStatus, fn ($rows) => $rows->filter(fn ($row) => ($row['case']->status ?? RenewalCase::DEFAULT_STATUS) === $caseStatus))
            ->values();
    }
}
