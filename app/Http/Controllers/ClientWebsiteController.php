<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientWebsite;
use App\Models\MaintenanceTask;
use App\Models\Project;
use App\Models\User;
use App\Services\Finance\FinanceCycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Database aset website klien (REN-01) dan jadwal maintenance per website (REN-06).
 */
class ClientWebsiteController extends Controller
{
    public function index(Request $request, FinanceCycle $cycle)
    {
        $websites = ClientWebsite::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->query('q') . '%';
                $q->where(fn ($w) => $w->where('domain', 'like', $term)->orWhere('name', 'like', $term)
                    ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', $term)));
            })
            ->when($request->filled('client'), fn ($q) => $q->where('client_id', $request->query('client')))
            ->with(['client:id,company_name', 'subscriptions' => fn ($q) => $q->where('status', 'active')->orderBy('next_renewal_date')])
            ->orderBy('domain')
            ->paginate(20)
            ->withQueryString();

        return view('renewal.websites', [
            'websites' => $websites,
            'clients' => Client::orderBy('company_name')->get(['id', 'company_name']),
            'cycle' => $cycle,
            'stats' => [
                'incidents' => \App\Models\WebsiteIncident::whereNull('resolved_at')->count(),
                'overdue_maintenance' => \App\Models\MaintenanceLog::whereIn('status', ['todo', 'in_progress'])
                    ->whereDate('due_on', '<', app(\App\Services\Finance\FinanceClock::class)->today()->toDateString())->count(),
                'ssl_soon' => ClientWebsite::where('status', 'active')->whereNotNull('ssl_expires_at')->where('ssl_expires_at', '<=', now()->addDays(30))->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $website = new ClientWebsite(['client_id' => $request->query('client')]);

        return view('renewal.website-form', ['website' => $website] + $this->options());
    }

    public function store(Request $request)
    {
        $website = ClientWebsite::create($this->validated($request));

        return redirect()->route('renewal.websites.show', $website)->with('success', 'Website ditambahkan. Lanjutkan dengan menambah layanan (domain, hosting, SSL, maintenance) dan jadwal maintenance.');
    }

    public function show(ClientWebsite $website, FinanceCycle $cycle)
    {
        $website->load(['client', 'project', 'subscriptions' => fn ($q) => $q->orderByRaw("status = 'active' desc")->orderBy('next_renewal_date'),
            'maintenanceTasks.assignee:id,name', 'incidents' => fn ($q) => $q->latest('started_at')->limit(5)]);

        return view('renewal.website', [
            'website' => $website,
            'cycle' => $cycle,
            'recentLogs' => $website->maintenanceLogs()->with('assignee:id,name')->latest('due_on')->limit(8)->get(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(ClientWebsite $website)
    {
        return view('renewal.website-form', ['website' => $website] + $this->options());
    }

    public function update(Request $request, ClientWebsite $website)
    {
        $website->update($this->validated($request));

        return redirect()->route('renewal.websites.show', $website)->with('success', 'Data website diperbarui.');
    }

    public function destroy(Request $request, ClientWebsite $website)
    {
        $request->validate(['confirm_domain' => ['required', Rule::in([$website->domain])]], [
            'confirm_domain.in' => 'Ketik domain persis untuk menghapus.',
        ]);
        $domain = $website->domain;
        $website->delete();

        return redirect()->route('renewal.websites.index')->with('success', "Website {$domain} dihapus. Layanan di Finance tetap ada, hanya tidak lagi terhubung ke website ini.");
    }

    public function storeTask(Request $request, ClientWebsite $website)
    {
        $data = $this->validatedTask($request);
        $website->maintenanceTasks()->create($data + ['active' => true]);

        return back()->with('success', 'Jadwal maintenance ditambahkan. Tugas dibuat otomatis ' . config('renewal.maintenance_lead_days') . ' hari sebelum jatuh tempo.');
    }

    public function updateTask(Request $request, ClientWebsite $website, MaintenanceTask $task)
    {
        abort_unless($task->client_website_id === $website->id, 404);
        $task->update($this->validatedTask($request) + ['active' => $request->boolean('active')]);

        return back()->with('success', 'Jadwal maintenance diperbarui.');
    }

    public function destroyTask(ClientWebsite $website, MaintenanceTask $task)
    {
        abort_unless($task->client_website_id === $website->id, 404);
        $task->delete();

        return back()->with('success', 'Jadwal maintenance dihapus. Riwayat pekerjaan yang sudah tercatat tetap ada.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'project_id' => ['nullable', Rule::exists('projects', 'id')->where(fn ($q) => $q->where('client_id', $request->input('client_id')))],
            'name' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'project_id.exists' => 'Project yang dipilih bukan milik klien ini.',
        ]);

        $data['url'] = ClientWebsite::normalizeUrl($data['url']);
        if (!filter_var($data['url'], FILTER_VALIDATE_URL)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['url' => 'Alamat website tidak valid.']);
        }
        $data['domain'] = ClientWebsite::domainFromUrl($data['url']);
        $data['name'] = filled($data['name'] ?? null) ? $data['name'] : $data['domain'];
        $data['monitor_uptime'] = $request->boolean('monitor_uptime');

        return $data;
    }

    private function validatedTask(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(config('renewal.maintenance_types')))],
            'title' => ['required', 'string', 'max:255'],
            'frequency' => ['required', Rule::in(array_keys(config('renewal.maintenance_frequencies')))],
            'next_due_on' => ['required', 'date'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function options(): array
    {
        return [
            'clients' => Client::orderBy('company_name')->get(['id', 'company_name']),
            'projects' => Project::clientWork()->orderBy('name')->get(['id', 'name', 'client_id']),
        ];
    }
}
