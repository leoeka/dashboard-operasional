<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\FinanceReminderLog;
use App\Models\Invoice;
use App\Models\Project;
use App\Services\SeoSxoGeoReportService;

class DashboardController extends Controller
{
    public function index()
    {
        $today = today()->toDateString();

        $totalProject = Project::clientWork()->count();
        $projectByStatus = Project::clientWork()->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $requestProjectCount = Project::clientWork()->where('status', 'request')->count();
        $activeProjectCount = Project::clientWork()->where('status', 'in_progress')->count();

        $overdueInvoices = Invoice::where('status', 'unpaid')->whereDate('due_date', '<', $today);
        $overdueInvoiceCount = (clone $overdueInvoices)->count();
        $overdueInvoiceAmount = (clone $overdueInvoices)->sum('amount');

        $failedReminderCount = FinanceReminderLog::where('status', FinanceReminderLog::FAILED)->count();

        // Bulan mengikuti kalender periode di topbar (default bulan berjalan).
        $period = \App\Support\Period::start();
        $currentMonthStart = $period->copy()->startOfMonth();
        $currentMonthEnd = $period->copy()->endOfMonth();
        $previousMonthStart = $period->copy()->subMonthNoOverflow()->startOfMonth();
        $previousMonthEnd = $period->copy()->subMonthNoOverflow()->endOfMonth();

        $paidRevenue = Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$currentMonthStart->toDateString(), $currentMonthEnd->toDateString()])
            ->sum('amount');
        $previousPaidRevenue = Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$previousMonthStart->toDateString(), $previousMonthEnd->toDateString()])
            ->sum('amount');
        $monthlyRevenue = $paidRevenue;
        $paidRevenueChange = (float) $previousPaidRevenue > 0
            ? round(((float) $paidRevenue - (float) $previousPaidRevenue) / (float) $previousPaidRevenue * 100, 1)
            : null;

        $unpaidInvoices = Invoice::where('status', 'unpaid');
        $pendingInvoiceCount = (clone $unpaidInvoices)->count();
        $pendingInvoiceAmount = (clone $unpaidInvoices)->sum('amount');

        $activeProjects = Project::clientWork()->whereIn('status', ['request', 'in_progress'])
            ->get(['client_id', 'client_name', 'wants_seo', 'type']);
        $clientIdentity = static fn ($project) => $project->client_id
            ? 'client:' . $project->client_id
            : 'name:' . mb_strtolower(trim((string) $project->client_name));
        $activeClientKeys = $activeProjects->mapWithKeys(fn ($project) => [$clientIdentity($project) => true]);
        $activeSeoClientCount = $activeProjects
            ->filter(fn ($project) => $project->wants_seo)
            ->map(fn ($project) => $clientIdentity($project))
            ->unique()
            ->count();
        $activeWebClientCount = $activeProjects
            ->filter(fn ($project) => filled($project->type))
            ->map(fn ($project) => $clientIdentity($project))
            ->unique()
            ->count();
        $activeClientCount = $activeClientKeys->count();

        $seoReportService = app(SeoSxoGeoReportService::class);
        $storedSeoScores = Project::with('seo')
            ->clientWork()
            ->where('wants_seo', true)
            ->whereHas('seo')
            ->get()
            ->map(fn ($project) => $seoReportService->assemble($project)['scores']['seo']['value'])
            ->filter(fn ($score) => is_numeric($score));
        $averageSeoScore = $storedSeoScores->isNotEmpty()
            ? (int) round($storedSeoScores->avg())
            : null;

        $chartStart = $period->copy()->startOfMonth()->subMonths(5);
        $chartEnd = $period->copy()->endOfMonth();
        $chartMonths = collect(range(5, 0))->map(function ($monthsAgo) use ($period) {
            $month = $period->copy()->startOfMonth()->subMonths($monthsAgo);

            return [
                'key' => $month->format('Y-m'),
                'label' => $month->locale('id')->translatedFormat('M'),
                'web' => 0.0,
                'seo' => 0.0,
            ];
        });
        $chartMonthsByKey = $chartMonths->keyBy('key');
        Invoice::with('project:id,wants_seo')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->get(['project_id', 'amount', 'paid_at'])
            ->each(function ($invoice) use ($chartMonthsByKey) {
                $monthKey = $invoice->paid_at?->format('Y-m');
                if (!$monthKey || !$chartMonthsByKey->has($monthKey)) {
                    return;
                }

                $category = $invoice->project?->wants_seo ? 'seo' : 'web';
                $monthData = $chartMonthsByKey->get($monthKey);
                $monthData[$category] += (float) $invoice->amount / 1_000_000;
                $chartMonthsByKey->put($monthKey, $monthData);
            });
        $revenueChart = $chartMonthsByKey->values();

        $attentionProjects = Project::clientWork()->whereIn('status', ['request', 'in_progress'])
            ->latest()
            ->take(6)
            ->get();

        // Aktivitas riset kompetitor tidak ditampilkan di dashboard klien.
        $recentActivities = ActivityLog::query()
            ->where(fn ($query) => $query->whereNull('project_id')
                ->orWhereNotIn('project_id', Project::competitorResearch()->select('id')))
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.index', compact(
            'totalProject',
            'projectByStatus',
            'requestProjectCount',
            'activeProjectCount',
            'overdueInvoiceCount',
            'overdueInvoiceAmount',
            'failedReminderCount',
            'monthlyRevenue',
            'paidRevenue',
            'paidRevenueChange',
            'activeClientCount',
            'activeSeoClientCount',
            'activeWebClientCount',
            'averageSeoScore',
            'pendingInvoiceAmount',
            'pendingInvoiceCount',
            'revenueChart',
            'attentionProjects',
            'recentActivities',
        ));
    }
}
