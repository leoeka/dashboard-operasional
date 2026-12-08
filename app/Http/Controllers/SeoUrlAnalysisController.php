<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Services\SeoAnalysisHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SeoUrlAnalysisController extends Controller
{
    public function create(Request $request)
    {
        $seoProjects = Project::with('client')
            ->clientWork()
            ->where('wants_seo', true)
            ->latest('updated_at')
            ->get();

        $clients = Client::orderBy('company_name')->get(['id', 'company_name', 'website']);

        $analysisType = $request->query('type') === Project::ANALYSIS_COMPETITOR
            ? Project::ANALYSIS_COMPETITOR
            : Project::ANALYSIS_CLIENT;
        $competitorForClientId = $request->integer('client') ?: null;

        return view('pages.seo-analysis', compact('seoProjects', 'clients', 'analysisType', 'competitorForClientId'));
    }

    public function analyze(Request $request, SeoAnalysisHistory $history)
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'analysis_type' => ['nullable', Rule::in([Project::ANALYSIS_CLIENT, Project::ANALYSIS_COMPETITOR])],
            'competitor_for_client_id' => [
                Rule::requiredIf($request->input('analysis_type') === Project::ANALYSIS_COMPETITOR),
                'nullable',
                'integer',
                Rule::exists('clients', 'id'),
            ],
        ], [
            'competitor_for_client_id.required' => 'Pilih klien Exito yang menjadi pembanding kompetitor ini.',
        ]);

        $isCompetitor = ($data['analysis_type'] ?? Project::ANALYSIS_CLIENT) === Project::ANALYSIS_COMPETITOR;
        $competitorForClientId = $isCompetitor ? (int) $data['competitor_for_client_id'] : null;

        $url = $this->normalizeUrl($data['url']);
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL) || !$this->isPublicWebsiteUrl($url)) {
            return back()->withInput()->withErrors([
                'url' => 'Masukkan URL website publik yang valid dan dapat diakses.',
            ]);
        }

        $host = $this->normalizedHost($url);

        // Cocokkan hanya dengan proyek sejenis: URL klien tidak pernah memakai
        // proyek riset kompetitor, dan sebaliknya.
        $candidates = $isCompetitor
            ? Project::competitorResearch()->where('competitor_for_client_id', $competitorForClientId)
            : Project::clientWork();

        $project = $candidates->with('client')->latest()->get()->first(function (Project $candidate) use ($host) {
            $urls = [
                $candidate->seo_requirements['target_url'] ?? null,
                $candidate->backlink_requirements['target_url'] ?? null,
                $candidate->client?->website,
            ];

            foreach ($urls as $candidateUrl) {
                if (is_string($candidateUrl) && $candidateUrl !== '' && $this->normalizedHost($candidateUrl) === $host) {
                    return true;
                }
            }

            return false;
        });

        if (!$project && $isCompetitor) {
            // Riset kompetitor sengaja TIDAK membuat baris klien, supaya kompetitor
            // tidak pernah muncul di Clients & CRM maupun hitungan klien.
            $competitorName = $this->companyNameFromHost($host);
            $project = Project::create([
                'name' => $competitorName . ' - Riset Kompetitor',
                'client_name' => $competitorName,
                'status' => 'request',
                'analysis_type' => Project::ANALYSIS_COMPETITOR,
                'competitor_for_client_id' => $competitorForClientId,
                'wants_seo' => true,
                'wants_backlink' => false,
                'seo_requirements' => [
                    'target_url' => $url,
                    'cms_platform' => 'lainnya',
                ],
            ]);
        } elseif (!$project) {
            $client = Client::query()->get()->first(fn ($candidate) =>
                filled($candidate->website) && $this->normalizedHost($candidate->website) === $host
            );

            if (!$client) {
                $client = Client::create([
                    'company_name' => $this->companyNameFromHost($host),
                    'contact_name' => $this->companyNameFromHost($host),
                    'website' => $url,
                    'created_by' => Auth::id(),
                ]);
            }

            $project = $client->projects()->create([
                'name' => $client->company_name . ' - Analisa SEO',
                'client_name' => $client->contact_name,
                'status' => 'request',
                'analysis_type' => Project::ANALYSIS_CLIENT,
                'wants_seo' => true,
                'wants_backlink' => false,
                'seo_requirements' => [
                    'target_url' => $url,
                    'cms_platform' => 'lainnya',
                ],
            ]);
        } else {
            // Proyek sudah pernah dianalisa: simpan hasil lama ke riwayat dan
            // kosongkan dulu, supaya yang tampil selalu hasil analisa baru.
            $history->archiveAndReset($project, Auth::id());

            $project = $project->fresh();
            $seo = $project->seo_requirements ?? [];
            $seo['target_url'] = $url;
            $seo['cms_platform'] = $seo['cms_platform'] ?? 'lainnya';
            $project->update([
                'wants_seo' => true,
                'seo_requirements' => $seo,
            ]);
            if (!$isCompetitor && $project->client && blank($project->client->website)) {
                $project->client->update(['website' => $url]);
            }
        }

        $project = $project->fresh();

        foreach (SeoAnalysisHistory::ANALYSIS_JOBS as $jobClass) {
            Cache::put($jobClass::cacheKey($project->id), [
                'status' => 'queued',
                'progress' => 0,
                'message' => 'Menunggu analisa dimulai...',
            ], now()->addMinutes(30));
            $jobClass::dispatch($project);
        }

        $project->logActivity($isCompetitor
            ? 'Riset kompetitor SEO dimulai dari URL website'
            : 'Analisa SEO / SXO / GEO dimulai dari URL website');

        return redirect()
            ->route('pages.project-workspace', ['project' => $project->id])
            ->with('success', $isCompetitor
                ? 'Riset kompetitor sudah disiapkan dan pemeriksaan berjalan. Hasilnya terpisah dari data klien.'
                : 'Project analisa sudah disiapkan dan pemeriksaan berjalan.');
    }

    private function normalizeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    /**
     * Memindahkan analisa yang terlanjur dibuat sebagai "Klien Exito" menjadi riset
     * kompetitor. Klien otomatis yang ikut terbentuk dihapus bila tidak dipakai di
     * proyek, langganan, atau invoice lain, sehingga tidak tercatat sebagai klien.
     */
    public function moveToCompetitor(Request $request, Project $project)
    {
        abort_if($project->isCompetitorResearch(), 404);

        if (in_array('website', $project->serviceTypes(), true) || $project->invoices()->exists()) {
            return back()->with('error', 'Proyek ini punya layanan website atau invoice, jadi tidak bisa dipindahkan ke riset kompetitor.');
        }

        $validated = $request->validate([
            'competitor_for_client_id' => ['required', 'integer', 'exists:clients,id', Rule::notIn(array_filter([$project->client_id]))],
        ], [
            'competitor_for_client_id.required' => 'Pilih klien Exito yang menjadi pembanding kompetitor ini.',
            'competitor_for_client_id.not_in' => 'Pilih klien Exito lain, bukan website ini sendiri.',
        ]);

        $removedClient = DB::transaction(function () use ($project, $validated) {
            $oldClient = $project->client;
            $host = $this->normalizedHost((string) ($project->seo_requirements['target_url'] ?? $project->client?->website ?? ''));
            $label = $host !== '' ? $this->companyNameFromHost($host) : ($project->client_name ?: $project->name);

            $project->update([
                'analysis_type' => Project::ANALYSIS_COMPETITOR,
                'competitor_for_client_id' => $validated['competitor_for_client_id'],
                'client_id' => null,
                'client_name' => $label,
                'name' => $label . ' - Riset Kompetitor',
            ]);

            $unused = $oldClient
                && !$oldClient->projects()->exists()
                && !$oldClient->subscriptions()->exists()
                && !$oldClient->invoices()->exists();

            if ($unused) {
                $oldClient->delete();
            }

            return $unused ? $oldClient->company_name : null;
        });

        Cache::forget('sidebar.navigation.badges.v3');

        $message = 'Analisa dipindahkan ke Riset Kompetitor dan tidak lagi tercampur dengan data klien.';
        if ($removedClient) {
            $message .= " Data klien otomatis \"{$removedClient}\" juga dihapus dari Clients & CRM.";
        }

        return redirect()->route('pages.project-workspace', ['project' => $project->id])->with('success', $message);
    }

    private function normalizedHost(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private function isPublicWebsiteUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || isset($parts['user']) || isset($parts['pass']) || in_array($host, ['localhost', 'localhost.localdomain'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return str_contains($host, '.') && !str_ends_with($host, '.local');
    }

    private function companyNameFromHost(string $host): string
    {
        $label = explode('.', $host)[0] ?? $host;
        return Str::of($label)->replace(['-', '_'], ' ')->title()->toString();
    }
}
