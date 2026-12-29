<?php

namespace App\Services\Finance;

use App\Models\FinanceSubscription;

/**
 * Aturan jadwal penagihan dan threshold pengingat perpanjangan.
 *
 * Jadwal diatur per jenis layanan di config/renewal.php (reminder_days),
 * dengan cadangan per siklus (reminder_days_by_cycle). Bawaan:
 *  - Domain, hosting, SSL, dan layanan tahunan lain: H-30, H-14, H-7, H-3.
 *  - Layanan bulanan: H-7, H-3, H-1.
 * Invoice perpanjangan terbit pada threshold terbesar.
 */
class ReminderPolicy
{
    private const FALLBACK = [
        FinanceSubscription::CYCLE_YEARLY => [30, 14, 7, 3],
        FinanceSubscription::CYCLE_MONTHLY => [7, 3, 1],
    ];

    /** @return array<int, int> */
    public function thresholdsFor(FinanceSubscription $subscription): array
    {
        return $this->thresholdsForType((string) $subscription->service_type, (string) $subscription->billing_cycle);
    }

    /** @return array<int, int> */
    public function thresholdsForType(string $serviceType, ?string $cycle = null): array
    {
        $cycle = $cycle ?: FinanceSubscription::cycleForServiceType($serviceType);
        $days = config('renewal.reminder_days.' . $serviceType)
            ?? config('renewal.reminder_days_by_cycle.' . $cycle)
            ?? self::FALLBACK[$cycle]
            ?? self::FALLBACK[FinanceSubscription::CYCLE_YEARLY];

        $days = array_values(array_unique(array_filter(array_map('intval', (array) $days), fn ($d) => $d > 0)));
        rsort($days);

        return $days === [] ? self::FALLBACK[FinanceSubscription::CYCLE_YEARLY] : $days;
    }

    public function invoiceCreationThreshold(FinanceSubscription $subscription): int
    {
        return max($this->thresholdsFor($subscription));
    }

    public function thresholdDueOn(FinanceSubscription $subscription, int $daysUntilRenewal): ?int
    {
        foreach ($this->thresholdsFor($subscription) as $threshold) {
            if ($threshold === $daysUntilRenewal) {
                return $threshold;
            }
        }

        return null;
    }

    public function invoiceDue(FinanceSubscription $subscription, int $daysUntilRenewal): bool
    {
        return $daysUntilRenewal <= $this->invoiceCreationThreshold($subscription);
    }
}
