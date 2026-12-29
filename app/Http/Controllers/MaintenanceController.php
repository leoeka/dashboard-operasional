<?php

namespace App\Http\Controllers;

use App\Models\ClientWebsite;
use App\Models\MaintenanceLog;
use App\Models\User;
use App\Services\Finance\FinanceClock;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar & riwayat pekerjaan maintenance (REN-06, REN-08).
 */
class MaintenanceController extends Controller
{
    public function index(Request $request, FinanceClock $clock)
    {
        $logs = $this->filtered($request, $clock)
            ->with(['website:id,domain,client_id', 'website.client:id,company_name', 'assignee:id,name'])
            ->orderByRaw("case when status in ('todo','in_progress') then 0 else 1 end")
            ->orderBy('due_on')
            ->paginate(25)
            ->withQueryString();

        return view('renewal.maintenance', [
            'logs' => $logs,
            'websites' => ClientWebsite::orderBy('domain')->get(['id', 'domain']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_website_id' => ['required', 'exists:client_websites,id'],
            'type' => ['required', Rule::in(array_keys(config('renewal.maintenance_types')))],
            'title' => ['required', 'string', 'max:255'],
            'due_on' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(config('renewal.maintenance_statuses')))],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'result' => ['nullable', 'string', 'max:5000'],
        ]);

        $log = MaintenanceLog::create($data + [
            'created_by' => $request->user()->id,
            'done_at' => $data['status'] === 'done' ? now() : null,
        ]);
        $log->events()->create(['to_status' => $log->status, 'note' => 'Dicatat manual.', 'user_id' => $request->user()->id]);

        return redirect()->route('renewal.maintenance.show', $log)->with('success', 'Pekerjaan maintenance dicatat.');
    }

    public function show(MaintenanceLog $log)
    {
        $log->load(['website.client', 'task', 'assignee:id,name', 'events.user:id,name']);

        return view('renewal.maintenance-log', ['log' => $log, 'users' => User::orderBy('name')->get(['id', 'name'])]);
    }

    public function update(Request $request, MaintenanceLog $log)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('renewal.maintenance_statuses')))],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'result' => ['nullable', 'string', 'max:5000'],
            'note' => ['required_unless:status,' . $log->status, 'nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,webp,txt,zip'],
        ], [
            'note.required_unless' => 'Tulis catatan singkat setiap kali status berubah.',
        ]);

        $from = $log->status;
        $updates = [
            'status' => $data['status'],
            'assignee_id' => $data['assignee_id'] ?? null,
            'result' => $data['result'] ?? $log->result,
            'done_at' => $data['status'] === 'done' ? ($log->done_at ?? now()) : null,
        ];
        if ($request->hasFile('attachment')) {
            $updates['attachment_path'] = $request->file('attachment')->store('renewal/maintenance/' . $log->id, 'local');
        }
        $log->update($updates);

        if ($from !== $data['status'] || filled($data['note'] ?? null)) {
            $log->events()->create(['from_status' => $from, 'to_status' => $data['status'], 'note' => $data['note'] ?? null, 'user_id' => $request->user()->id]);
        }

        return back()->with('success', 'Pekerjaan maintenance diperbarui.');
    }

    public function attachment(MaintenanceLog $log)
    {
        abort_unless($log->attachment_path && Storage::disk('local')->exists($log->attachment_path), 404);

        return Storage::disk('local')->response($log->attachment_path);
    }

    public function export(Request $request, FinanceClock $clock): StreamedResponse
    {
        $logs = $this->filtered($request, $clock)
            ->with(['website:id,domain,client_id', 'website.client:id,company_name', 'assignee:id,name'])
            ->orderBy('due_on')
            ->get();

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal jatuh tempo', 'Klien', 'Website', 'Jenis', 'Pekerjaan', 'Status', 'PIC', 'Selesai', 'Deskripsi', 'Hasil'], ';');
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->due_on?->format('Y-m-d'), $log->website?->client?->company_name, $log->website?->domain, $log->typeLabel(), $log->title,
                    $log->statusLabel(), $log->assignee?->name, $log->done_at ? LocalTime::format($log->done_at) : '', $log->description, $log->result,
                ], ';');
            }
            fclose($out);
        }, 'riwayat-maintenance-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request, FinanceClock $clock): Builder
    {
        return MaintenanceLog::query()
            ->when($request->filled('website'), fn ($q) => $q->where('client_website_id', $request->query('website')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->query('status') === null && $request->query('show') === 'open', fn ($q) => $q->whereIn('status', ['todo', 'in_progress']))
            ->when($request->query('show') === 'overdue', fn ($q) => $q->whereIn('status', ['todo', 'in_progress'])->whereDate('due_on', '<', $clock->today()->toDateString()))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('assignee'), fn ($q) => $q->where('assignee_id', $request->query('assignee')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('due_on', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('due_on', '<=', $request->query('to')));
    }
}
