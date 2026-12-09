<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        $data = $this->gatherData(Period::start());

        // Arsip 12 bulan terakhir supaya laporan bulan sebelumnya mudah diunduh lagi.
        $data['monthlyArchive'] = collect(range(0, 11))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));

        return view('pages.reports', $data);
    }

    public function downloadPdf(Request $request)
    {
        $period = $this->periodFrom($request);
        $data = $this->gatherData($period);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.report', $data);

        return $pdf->download('Laporan-Bulanan-' . $period->format('Y-m') . '.pdf');
    }

    public function downloadExcel(Request $request)
    {
        $period = $this->periodFrom($request);
        $data = $this->gatherData($period);
        $filename = 'Laporan-Bulanan-' . $period->format('Y-m') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');

            // BOM supaya Excel baca karakter (mis. "Rp") dengan benar
            fputs($handle, "\xEF\xBB\xBF");

            $statusLabels = [
                'request' => 'Request',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
            ];

            fputcsv($handle, ['MONTHLY REPORT', $data['periodLabel']]);
            fputcsv($handle, []);

            fputcsv($handle, ['PROJECT SUMMARY']);
            fputcsv($handle, ['Status', 'Count']);
            foreach ($statusLabels as $key => $label) {
                fputcsv($handle, [$label, $data['projectByStatus'][$key] ?? 0]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['FINANCIAL SUMMARY']);
            fputcsv($handle, ['Item', 'Value']);
            fputcsv($handle, ['Income ' . $data['periodLabel'], $data['paidThisMonth']]);
            fputcsv($handle, ['New Clients ' . $data['periodLabel'], $data['newClientsThisMonth']]);
            fputcsv($handle, ['Unpaid', $data['unpaidTotal']]);
            fputcsv($handle, ['Overdue Invoices', $data['overdueInvoiceCount']]);
            fputcsv($handle, []);

            fputcsv($handle, ['INCOME - 6 MONTHS UP TO ' . mb_strtoupper($data['periodLabel'])]);
            fputcsv($handle, ['Month', 'Total']);
            foreach ($data['incomeChart'] as $item) {
                fputcsv($handle, [$item['label'], $item['total']]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['MOST ACTIVE CLIENTS']);
            fputcsv($handle, ['Company', 'Project Count']);
            foreach ($data['topClients'] as $client) {
                fputcsv($handle, [$client->company_name, $client->projects_count]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['PERFORMANCE']);
            fputcsv($handle, [
                'Average Completed Project Duration (days)',
                $data['avgDuration'] ?? 'no completed projects yet',
            ]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Bulan laporan: ?bulan=YYYY-MM bila sah dan tidak di masa depan, selain itu pilihan kalender. */
    private function periodFrom(Request $request): Carbon
    {
        $bulan = (string) $request->query('bulan', '');

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $month = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfMonth();
            if ($month->lessThanOrEqualTo(now()->startOfMonth())) {
                return $month;
            }
        }

        return Period::start();
    }

    private function gatherData(Carbon $period): array
    {
        $periodLabel = $period->copy()->locale('id')->translatedFormat('F Y');
        // ===== RINGKASAN PROJECT =====
        $projectByStatus = Project::clientWork()->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // ===== RINGKASAN KEUANGAN =====
        $paidThisMonth = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', $period->month)
            ->whereYear('paid_at', $period->year)
            ->sum('amount');

        $unpaidTotal = Invoice::where('status', 'unpaid')->sum('amount');
        $overdueInvoiceCount = Invoice::where('status', 'unpaid')->whereDate('due_date', '<', now())->count();

        // Grafik pemasukan 6 bulan terakhir
        $incomeChart = collect(range(5, 0))->map(function ($i) use ($period) {
            $month = $period->copy()->subMonthsNoOverflow($i);
            $total = Invoice::where('status', 'paid')
                ->whereMonth('paid_at', $month->month)
                ->whereYear('paid_at', $month->year)
                ->sum('amount');

            return [
                // The single label is what the CSV export prints; the view
                // splits it over two lines because six columns cannot fit
                // "May 2026" on one row without truncating it.
                'label' => $month->translatedFormat('M Y'),
                'month' => $month->translatedFormat('M'),
                'year' => $month->year,
                'total' => (float) $total,
            ];
        });
        $maxIncome = $incomeChart->max('total') ?: 1;

        // ===== RINGKASAN CLIENT =====
        $topClients = Client::withCount('projects')
            ->orderByDesc('projects_count')
            ->take(5)
            ->get();

        $newClientsThisMonth = Client::whereMonth('created_at', $period->month)
            ->whereYear('created_at', $period->year)
            ->count();

        // ===== PERFORMA =====
        // 'completed' is the status the pipeline actually writes; 'done' never
        // matched a row, so the average below silently reported 0 days.
        $doneProjects = Project::clientWork()->where('status', 'completed')->get();
        $completedProjectCount = $doneProjects->count();
        $avgDuration = $doneProjects->isNotEmpty()
            ? round($doneProjects->avg(fn($p) => $p->created_at->diffInDays($p->updated_at)))
            : null;

        return compact(
            'period',
            'periodLabel',
            'projectByStatus',
            'paidThisMonth',
            'unpaidTotal',
            'overdueInvoiceCount',
            'incomeChart',
            'maxIncome',
            'topClients',
            'newClientsThisMonth',
            'avgDuration',
            'completedProjectCount',
        );
    }
}