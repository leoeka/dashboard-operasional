<?php

namespace App\Http\Controllers;

use App\Models\ClientWebsite;
use App\Models\FinanceReminderLog;
use App\Models\FinanceSubscription;
use App\Models\MaintenanceLog;
use App\Models\OpsAlert;
use App\Models\RenewalCase;
use App\Models\WebsiteIncident;
use App\Services\Finance\FinanceClock;
use App\Services\Renewal\RenewalTracker;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dashboard Renewal & Maintenance: jatuh tempo (REN-09) + notifikasi internal.
 */
class RenewalController extends Controller
{
    public function index(Request $request, RenewalTracker $tracker, FinanceClock $clock)
    {
        $windows = config('renewal.windows', [7, 14, 30, 60]);
        $days = in_array((int) $request->query('days'), $windows, true) ? (int) $request->query('days') : 30;
        $type = in_array($request->query('type'), FinanceSubscription::SERVICE_TYPES, true) ? $request->query('type') : null;
        $status = array_key_exists((string) $request->query('status'), RenewalCase::statuses()) ? $request->query('status') : null;
        $view = $request->query('view') === 'calendar' ? 'calendar' : 'list';

        $rows = $tracker->upcoming($days, $type, $status, $request->query('q'));

        $month = null;
        $calendar = [];
        if ($view === 'calendar') {
            try {
                $month = CarbonImmutable::createFromFormat('Y-m', (string) $request->query('month'), $clock->timezone())->startOfMonth();
            } catch (\Throwable) {
                $month = $clock->today()->startOfMonth();
            }
            $calendar = $this->calendar($month, $type, $clock);
        }

        return view('renewal.index', [
            'rows' => $rows,
            'days' => $days,
            'windows' => $windows,
            'type' => $type,
            'status' => $status,
            'view' => $view,
            'month' => $month,
            'calendar' => $calendar,
            'stats' => [
                'approvals' => FinanceReminderLog::where('approval_status', FinanceReminderLog::AWAITING_APPROVAL)->where('status', '!=', FinanceReminderLog::SENT)->count(),
                'incidents' => WebsiteIncident::whereNull('resolved_at')->count(),
                'overdue_maintenance' => MaintenanceLog::whereIn('status', ['todo', 'in_progress'])->whereDate('due_on', '<', $clock->today()->toDateString())->count(),
                'ssl_soon' => ClientWebsite::where('status', 'active')->whereNotNull('ssl_expires_at')->where('ssl_expires_at', '<=', now()->addDays(30))->count(),
            ],
            'alerts' => OpsAlert::whereNull('read_at')->latest()->limit(8)->get(),
            'unreadAlerts' => OpsAlert::whereNull('read_at')->count(),
        ]);
    }

    public function alerts(Request $request)
    {
        $alerts = OpsAlert::query()
            ->when($request->query('show') !== 'all', fn ($q) => $q->whereNull('read_at'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('renewal.alerts', compact('alerts'));
    }

    public function readAlerts(Request $request)
    {
        $data = $request->validate(['id' => ['nullable', 'integer']]);
        OpsAlert::whereNull('read_at')->when($data['id'] ?? null, fn ($q, $id) => $q->whereKey($id))->update(['read_at' => now()]);

        return back()->with('success', isset($data['id']) ? 'Notifikasi ditandai sudah dibaca.' : 'Semua notifikasi ditandai sudah dibaca.');
    }

    /** @return array<string, list<FinanceSubscription>> tanggal Y-m-d => layanan */
    private function calendar(CarbonImmutable $month, ?string $type, FinanceClock $clock): array
    {
        $byDate = [];
        FinanceSubscription::active()
            ->whereNotNull('next_renewal_date')
            ->whereDate('next_renewal_date', '>=', $month->toDateString())
            ->whereDate('next_renewal_date', '<=', $month->endOfMonth()->toDateString())
            ->when($type, fn ($q) => $q->where('service_type', $type))
            ->with(['client:id,company_name', 'website:id,domain'])
            ->orderBy('next_renewal_date')
            ->get()
            ->each(function (FinanceSubscription $s) use (&$byDate, $clock) {
                $byDate[$clock->businessDate($s->next_renewal_date)->toDateString()][] = $s;
            });

        return $byDate;
    }
}
