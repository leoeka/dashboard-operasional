<?php

use App\Jobs\GenerateKeywordRecommendationsJob;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\SeoAnalysisRun;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

/*
 * Permintaan tim, 8 Des 2026:
 * 1. Analisa SEO kompetitor harus terpisah dari analisa klien Exito.
 * 2. Setiap Generate Audit Baru selalu menampilkan hasil baru; hasil lama
 *    tetap tersimpan sebagai riwayat dan bisa dibuka lagi.
 */

function exitoClientWithSeoProject(array $seo = []): Project
{
    $client = Client::create(['company_name' => 'Exotic Wonders', 'contact_name' => 'Exotic Wonders', 'website' => 'https://exoticwonders.test']);

    return $client->projects()->create([
        'name' => 'Exotic Wonders - Analisa SEO',
        'client_name' => 'Exotic Wonders',
        'status' => 'request',
        'wants_seo' => true,
        'seo_requirements' => array_merge(['target_url' => 'https://exoticwonders.test', 'cms_platform' => 'wordpress'], $seo),
    ]);
}

it('saves a competitor analysis apart from Exito clients', function () {
    Queue::fake();
    $exito = exitoClientWithSeoProject();

    $this->actingAs(User::factory()->create())
        ->post(route('pages.seo-analysis.analyze'), [
            'url' => 'balisafari.test',
            'analysis_type' => 'competitor',
            'competitor_for_client_id' => $exito->client_id,
        ])
        ->assertSessionHasNoErrors();

    $competitor = Project::competitorResearch()->sole();

    expect(Client::count())->toBe(1)
        ->and($competitor->client_id)->toBeNull()
        ->and($competitor->competitor_for_client_id)->toBe($exito->client_id)
        ->and($competitor->isCompetitorResearch())->toBeTrue()
        ->and($competitor->name)->toBe('Balisafari - Riset Kompetitor')
        ->and($competitor->seo_requirements['target_url'])->toBe('https://balisafari.test');

    Queue::assertPushed(GenerateKeywordRecommendationsJob::class, fn ($job) => true);
});

it('requires the Exito client a competitor is researched for', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('pages.seo-analysis.analyze'), ['url' => 'balisafari.test', 'analysis_type' => 'competitor'])
        ->assertSessionHasErrors('competitor_for_client_id');

    expect(Project::count())->toBe(0);
});

it('never reuses a client project for a competitor with the same domain, or the other way round', function () {
    Queue::fake();
    $exito = exitoClientWithSeoProject();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('pages.seo-analysis.analyze'), [
        'url' => 'exoticwonders.test',
        'analysis_type' => 'competitor',
        'competitor_for_client_id' => $exito->client_id,
    ]);

    expect(Project::clientWork()->count())->toBe(1)
        ->and(Project::competitorResearch()->count())->toBe(1);
});

it('keeps competitor research out of the project list, dashboard and activity feed', function () {
    Queue::fake();
    $exito = exitoClientWithSeoProject();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('pages.seo-analysis.analyze'), [
        'url' => 'balisafari.test',
        'analysis_type' => 'competitor',
        'competitor_for_client_id' => $exito->client_id,
    ]);

    $this->get(route('pages.projects'))
        ->assertOk()
        ->assertSee('Exotic Wonders - Analisa SEO')
        ->assertDontSee('Balisafari - Riset Kompetitor');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Riset kompetitor SEO dimulai');

    expect(ActivityLog::where('action', 'Riset kompetitor SEO dimulai dari URL website')->count())->toBe(1);

    $this->get(route('pages.projects', ['view' => 'kompetitor']))
        ->assertOk()
        ->assertSee('Riset Kompetitor')
        ->assertSee('Kompetitor dari Exotic Wonders')
        ->assertSee('Balisafari');
});

it('offers the client or competitor choice on the SEO analysis form', function () {
    exitoClientWithSeoProject();

    $this->actingAs(User::factory()->create())
        ->get(route('pages.seo-analysis', ['type' => 'competitor']))
        ->assertOk()
        ->assertSee('Klien Exito')
        ->assertSee('Kompetitor (riset)')
        ->assertSee('Kompetitor dari klien')
        ->assertSee('URL website client');
});

it('archives the previous results and clears them before a new analysis runs', function () {
    Queue::fake();
    $project = exitoClientWithSeoProject([
        'pagespeed' => ['mobile' => ['score' => 40], 'analyzed_at' => '2026-11-20 14:05:00'],
        'onpage_audit' => ['score' => 70, 'checked_at' => '2026-11-20 14:06:00'],
        'semrush_report' => ['metrics' => ['organic_traffic' => 1200]],
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('pages.seo-analysis.analyze'), ['url' => 'exoticwonders.test'])
        ->assertRedirect(route('pages.project-workspace', ['project' => $project->id]));

    $run = SeoAnalysisRun::sole();
    $seo = $project->fresh()->seo_requirements;

    expect($run->project_id)->toBe($project->id)
        ->and($run->snapshot['pagespeed']['mobile']['score'])->toBe(40)
        ->and($run->snapshot['onpage_audit']['score'])->toBe(70)
        ->and($run->analyzed_at->format('Y-m-d H:i'))->toBe('2026-11-20 14:06')
        ->and($seo)->not->toHaveKey('pagespeed')
        ->and($seo)->not->toHaveKey('onpage_audit')
        ->and($seo['semrush_report']['metrics']['organic_traffic'])->toBe(1200)
        ->and($seo['target_url'])->toBe('https://exoticwonders.test');
});

it('does not create an empty history entry for a first analysis', function () {
    Queue::fake();
    exitoClientWithSeoProject();

    $this->actingAs(User::factory()->create())
        ->post(route('pages.seo-analysis.analyze'), ['url' => 'exoticwonders.test']);

    expect(SeoAnalysisRun::count())->toBe(0);
});

it('opens an archived analysis in the workspace and downloads its report', function () {
    $project = exitoClientWithSeoProject();
    $run = SeoAnalysisRun::create([
        'project_id' => $project->id,
        'snapshot' => [
            'target_url' => 'https://exoticwonders.test',
            'onpage_audit' => [
                'summary' => ['pages_checked' => 1, 'avg_score' => 70, 'pages_with_issues' => 0],
                'recommendation' => 'Halaman utama sudah rapi.',
                'pages' => [
                    ['url' => 'https://exoticwonders.test/', 'score' => 70, 'fetch_status' => 'ok', 'issues' => [], 'checks' => []],
                ],
                'checked_at' => '2026-11-20 14:06:00',
            ],
        ],
        'analyzed_at' => '2026-11-20 14:06:00',
        'archived_at' => now(),
    ]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('pages.project-workspace', ['project' => $project->id]))
        ->assertOk()
        ->assertSee('Riwayat Analisa')
        ->assertSee($run->label());

    $this->get(route('pages.project-workspace', ['project' => $project->id, 'run' => $run->id]))
        ->assertOk()
        ->assertSee('riwayat analisa ' . $run->label(), false)
        ->assertSee('Kembali ke hasil terbaru');

    $response = $this->get(route('pages.projects.seo-sxo-geo.report.download', ['project' => $project->id, 'run' => $run->id]));
    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('riwayat-20261120');

    // Membuka riwayat tidak mengubah data proyek yang tersimpan.
    expect($project->fresh()->seo_requirements)->not->toHaveKey('onpage_audit');
});

it('refuses a history entry that belongs to another project', function () {
    $project = exitoClientWithSeoProject();
    $other = Project::create(['name' => 'Lain', 'client_name' => 'Lain', 'status' => 'request', 'wants_seo' => true, 'seo_requirements' => ['target_url' => 'https://lain.test']]);
    $foreignRun = SeoAnalysisRun::create(['project_id' => $other->id, 'snapshot' => ['target_url' => 'https://lain.test'], 'archived_at' => now()]);

    $this->actingAs(User::factory()->create())
        ->get(route('pages.project-workspace', ['project' => $project->id, 'run' => $foreignRun->id]))
        ->assertNotFound();
});

it('highlights Analisa Kompetitor in the sidebar on a competitor workspace and shows the progress banner cleanly', function () {
    Queue::fake();
    $client = exitoClientWithSeoProject()->client;

    $this->actingAs(User::factory()->create())
        ->post(route('pages.seo-analysis.analyze'), [
            'url' => 'balisafari.test',
            'analysis_type' => 'competitor',
            'competitor_for_client_id' => $client->id,
        ]);
    $competitor = Project::competitorResearch()->sole();

    $html = $this->get(route('pages.project-workspace', ['project' => $competitor->id]))
        ->assertOk()
        ->assertSee('Analisa baru sedang berjalan')
        ->getContent();

    expect($html)->not->toContain('@if')
        ->and($html)->not->toContain('@endif')
        ->and($html)->toMatch('/<a [^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*Analisa Kompetitor/s')
        ->and($html)->not->toMatch('/<a [^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*Proyek Web &amp; SEO/s');
});

it('shows no Exito client project on the competitor page unless it has chosen competitors', function () {
    $exito = exitoClientWithSeoProject();

    $this->actingAs(User::factory()->create())
        ->get(route('pages.projects', ['view' => 'kompetitor']))
        ->assertOk()
        ->assertDontSee('Exotic Wonders - Analisa SEO')
        ->assertDontSee('Kompetitor Pembanding di Workspace Klien');

    $exito->update(['seo_requirements' => array_merge($exito->seo_requirements, [
        'selected_competitors' => ['https://www.balisafari.test/'],
    ])]);

    $this->get(route('pages.projects', ['view' => 'kompetitor']))
        ->assertSee('Kompetitor Pembanding di Workspace Klien')
        ->assertSee('balisafari.test')
        ->assertDontSee('Exotic Wonders - Analisa SEO');
});

it('moves an analysis made as a client by mistake into competitor research', function () {
    Queue::fake();
    $exito = exitoClientWithSeoProject();
    $user = User::factory()->create();

    // Tim terlanjur menganalisa website pesaing sebagai "Klien Exito".
    $this->actingAs($user)->post(route('pages.seo-analysis.analyze'), ['url' => 'balikomodo.test']);
    $wrong = Project::clientWork()->where('client_name', 'like', 'Balikomodo%')->sole();
    $autoClientId = $wrong->client_id;
    expect($autoClientId)->not->toBeNull();

    $this->get(route('pages.project-workspace', ['project' => $wrong->id]))
        ->assertOk()
        ->assertSee('Pindahkan ke Riset Kompetitor');

    $this->post(route('pages.projects.move-to-competitor', $wrong), ['competitor_for_client_id' => $exito->client_id])
        ->assertRedirect(route('pages.project-workspace', ['project' => $wrong->id]));

    $moved = $wrong->fresh();
    expect($moved->isCompetitorResearch())->toBeTrue()
        ->and($moved->competitor_for_client_id)->toBe($exito->client_id)
        ->and($moved->client_id)->toBeNull()
        ->and($moved->name)->toBe('Balikomodo - Riset Kompetitor')
        ->and($moved->seo_requirements['target_url'])->toBe('https://balikomodo.test')
        ->and(Client::find($autoClientId))->toBeNull();

    $this->get(route('pages.projects'))->assertDontSee('Balikomodo - ');
    $this->get(route('pages.projects', ['view' => 'kompetitor']))
        ->assertSee('Kompetitor dari Exotic Wonders')
        ->assertSee('https://balikomodo.test');
});

it('refuses to move a project with a website service or one that is already competitor research', function () {
    $exito = exitoClientWithSeoProject();
    $other = Client::create(['company_name' => 'Lain', 'contact_name' => 'Lain']);
    $this->actingAs(User::factory()->create());

    $exito->forceFill(['type' => 'company_profile'])->save();
    $this->post(route('pages.projects.move-to-competitor', $exito), ['competitor_for_client_id' => $other->id])
        ->assertSessionHas('error');
    expect($exito->fresh()->isCompetitorResearch())->toBeFalse();

    $exito->forceFill(['type' => null, 'analysis_type' => 'competitor', 'competitor_for_client_id' => $other->id])->save();
    $this->post(route('pages.projects.move-to-competitor', $exito), ['competitor_for_client_id' => $other->id])
        ->assertNotFound();
});
