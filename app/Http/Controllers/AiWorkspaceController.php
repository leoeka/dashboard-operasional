<?php

namespace App\Http\Controllers;

use App\Models\ClientProposal;
use App\Models\Project;
use App\Models\WpBuild;
use App\Services\SeoAnalysisHistory;
use App\Support\MockupCodexState;
use App\Support\MockupGate;
use Illuminate\Http\Request;

class AiWorkspaceController extends Controller
{
    public function aiWorkspace(Request $request, MockupGate $gate, SeoAnalysisHistory $history)
    {
        $projects = Project::clientWork()->latest()->get();
        $seoRuns = collect();
        $moveTargets = collect();
        $viewingRun = null;
        $seoProgress = null;
        $project = null;
        $mockupSet = collect();
        $clientProposal = null;
        $wpBuild = null;
        $codexStatus = null;
        $seoReport = null;
        if ($request->project) {
            $project = Project::find($request->project);
            if ($project && in_array('website', $project->serviceTypes())) {
                $mockupSet = $gate->currentSet($project);
                $clientProposal = ClientProposal::where('project_id', $project->id)->latest('id')->first();
                $wpBuild = WpBuild::where('project_id', $project->id)->first();

                $codexState = app(MockupCodexState::class);
                $codexStatus = $codexState->visible($project);

                if (is_array($codexStatus)) {
                    $codexStatus['heartbeat_seconds'] = $codexState->heartbeatAgeSeconds($project);
                    $codexStatus['alive'] = $codexState->sedangDiproses($project);
                }
            }

            if ($project && ($project->wants_seo || $project->wants_backlink)) {
                $seoRuns = $project->seoAnalysisRuns()->get(['id', 'project_id', 'analyzed_at', 'archived_at']);
                $seoProgress = $history->progress($project);
                // ?run=ID menampilkan hasil analisa lama (hanya dibaca, tidak disimpan).
                $viewingRun = $history->applyRun($project, $request->query('run'));
                $seoReport = app(\App\Services\SeoSxoGeoReportService::class)->assemble($project);

                // Analisa yang terlanjur dibuat sebagai klien bisa dipindah ke riset kompetitor.
                if (!$project->isCompetitorResearch() && !in_array('website', $project->serviceTypes(), true)) {
                    $moveTargets = \App\Models\Client::query()
                        ->when($project->client_id, fn ($q, $id) => $q->whereKeyNot($id))
                        ->orderBy('company_name')
                        ->get(['id', 'company_name']);
                }
            }
        }

        return view('pages.project-workspace', compact('projects', 'project', 'mockupSet', 'clientProposal', 'wpBuild', 'codexStatus', 'seoReport', 'seoRuns', 'viewingRun', 'seoProgress', 'moveTargets'));
    }

    public function proposalWorkshop(Request $request)
    {
        // Keep old /workshop bookmarks working.
        return redirect()->route('pages.project-workspace', $request->filled('project') ? [
            'project' => $request->integer('project'),
        ] : []);
    }
}
