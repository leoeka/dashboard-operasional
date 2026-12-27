<?php

use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\User;
use App\Services\Instagram\ContentQuality;
use Illuminate\Support\Facades\Http;

const QUAL_IG = '17841400000000005';

beforeEach(function () {
    config([
        'services.meta.graph_version' => 'v26.0',
        'services.anthropic.key' => 'test-key',
        'services.anthropic.model' => 'claude-sonnet-5-5',
        'services.anthropic.version' => '2026-10-21',
    ]);
});

function qualBrand(bool $connected = false): InstagramBrand
{
    $brand = InstagramBrand::create([
        'name' => 'Exito Bali', 'instagram_username' => 'pt.exitobali', 'language' => 'id',
        'words_to_avoid' => 'termurah, dijamin nomor 1, garansi ranking',
    ]);
    if ($connected) {
        $brand->connectInstagram(QUAL_IG, 'pt.exitobali', 'token-q', null, null);
    }

    return $brand->fresh();
}

function qualDraft(InstagramBrand $brand): InstagramContentDraft
{
    $draft = new InstagramContentDraft(['instagram_brand_id' => $brand->id]);
    $draft->forceFill([
        'format' => 'reel', 'topic' => 'Website villa', 'script' => 'S', 'caption' => 'C', 'hashtags' => '#a',
        'hook' => '3 tanda website villa kamu bikin tamu kabur',
        'hook_options' => [
            '3 tanda website villa kamu bikin tamu kabur',
            'Website itu penting untuk bisnis kamu di era digital yang semakin berkembang pesat ini lho',
        ],
        'status' => InstagramContentDraft::STATUS_DRAFT,
    ])->save();

    return $draft->fresh();
}

function claudeReplyJson(array $payload): array
{
    return ['content' => [['type' => 'text', 'text' => json_encode($payload)]], 'stop_reason' => 'end_turn'];
}

it('scores hooks, counts words itself and saves the result', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReplyJson(['items' => [
        ['index' => 1, 'score' => 84, 'clear' => true, 'specific' => true, 'curiosity' => true, 'relevant' => true, 'reason' => 'Spesifik dan memancing rasa penasaran.', 'improved' => '3 tanda website villa kamu bikin tamu kabur'],
        ['index' => 2, 'score' => 38, 'clear' => true, 'specific' => false, 'curiosity' => false, 'relevant' => true, 'reason' => 'Terlalu umum dan klise.', 'improved' => 'Tamu villa kabur gara-gara website? Cek ini'],
    ]]))]);
    $brand = qualBrand();
    $draft = qualDraft($brand);

    $response = $this->actingAs(User::factory()->create())
        ->postJson(route('instagram.drafts.hooks.score', [$brand, $draft]))
        ->assertOk()
        ->assertJsonPath('best', 0)
        ->assertJsonPath('items.0.score', 84)
        ->assertJsonPath('items.0.checks.short', true)
        // 15 kata: dinilai "tidak pendek" oleh sistem.
        ->assertJsonPath('items.1.checks.short', false)
        ->assertJsonPath('items.1.improved', 'Tamu villa kabur gara-gara website? Cek ini');

    expect($draft->fresh()->hook_scores['items'][1]['score'])->toBe(38);

    // Skor tersimpan ikut terkirim ke halaman draf.
    $this->get(route('instagram.drafts.show', [$brand, $draft]))->assertOk()->assertSee('Nilai ulang hook');
});

it('checks caption rules without AI and returns Claude suggestions', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReplyJson([
        'issues' => ['Pembuka "Di era digital ini" terdengar klise.'],
        'improved' => 'Website villa yang rapi bikin tamu yakin booking langsung. DM kami untuk cek website kamu.',
    ]))]);
    $brand = qualBrand();
    $draft = qualDraft($brand);
    $tags = collect(range(1, 32))->map(fn ($i) => '#tag' . $i)->implode(' ');

    $response = $this->actingAs(User::factory()->create())
        ->postJson(route('instagram.drafts.caption.check', [$brand, $draft]), [
            'caption' => 'Di era digital ini, kami jasa website termurah dan dijamin nomor 1 di Bali.',
            'hashtags' => $tags,
        ])
        ->assertOk()
        ->assertJsonPath('issues.0', 'Pembuka "Di era digital ini" terdengar klise.');

    $rules = collect($response->json('rules'))->keyBy('label');
    expect($rules['Jumlah hashtag']['ok'])->toBeFalse()
        ->and($rules['Kata yang dihindari']['ok'])->toBeFalse()
        ->and($rules['Kata yang dihindari']['detail'])->toContain('termurah')->toContain('dijamin nomor 1')
        ->and($rules['Ajakan bertindak (CTA)']['ok'])->toBeFalse()
        ->and($rules['Panjang caption']['ok'])->toBeTrue();

    Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'], 'Kata yang dihindari'));
});

it('still shows the rule checks when Claude fails', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']], 529)]);
    $brand = qualBrand();
    $draft = qualDraft($brand);

    $this->actingAs(User::factory()->create())
        ->postJson(route('instagram.drafts.caption.check', [$brand, $draft]), ['caption' => 'Halo, DM kami ya', 'hashtags' => '#bali'])
        ->assertStatus(422)
        ->assertJsonStructure(['message', 'rules']);
});

it('compares each post with the account median', function () {
    $quality = app(ContentQuality::class);
    $media = collect([100, 120, 80, 110, 400, 30])->map(fn ($reach, $i) => [
        'id' => (string) ($i + 1), 'likes' => 1, 'comments' => 0, 'metrics' => ['reach' => $reach],
    ])->all();

    $result = $quality->outliers($media);

    expect($result['metric'])->toBe('reach')
        ->and($result['median'])->toEqual(105.0)
        ->and($result['items']['5']['tag'])->toBe('top')   // 400 / 105 = 3,8×
        ->and($result['items']['6']['tag'])->toBe('low')   // 30 / 105 = 0,3×
        ->and($result['items']['1']['tag'])->toBeNull();
});

it('falls back to likes plus comments when reach is missing', function () {
    $media = collect([10, 12, 8, 50])->map(fn ($likes, $i) => ['id' => (string) $i, 'likes' => $likes, 'comments' => 0, 'metrics' => []])->all();

    $result = app(ContentQuality::class)->outliers($media);

    expect($result['metric'])->toBe('interactions')->and($result['median'])->toEqual(11.0);
});

it('summarises what works on the account and shows it on the statistics page', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(claudeReplyJson([
            'summary' => 'Konten behind the scenes paling kuat.',
            'working' => ['Behind the scenes tim mendapat jangkauan 3× median.'],
            'not_working' => ['Promo harga di bawah median.'],
            'recommendations' => ['Tambah satu konten behind the scenes per minggu.'],
        ])),
        'graph.facebook.com/v26.0/' . QUAL_IG . '/media*' => Http::response(['data' => collect([100, 120, 80, 110, 400])->map(fn ($r, $i) => [
            'id' => (string) (700 + $i), 'caption' => 'Post ' . $i, 'media_type' => 'IMAGE', 'like_count' => 5, 'comments_count' => 1,
        ])->all()]),
        'graph.facebook.com/v26.0/70*/insights*' => function ($request) {
            $reach = ['700' => 100, '701' => 120, '702' => 80, '703' => 110, '704' => 400][explode('/', parse_url($request->url(), PHP_URL_PATH))[2]];

            return Http::response(['data' => [['name' => 'reach', 'values' => [['value' => $reach]]]]]);
        },
        'graph.facebook.com/v26.0/' . QUAL_IG . '?*' => Http::response(['username' => 'pt.exitobali', 'followers_count' => 100]),
    ]);
    $brand = qualBrand(true);

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.insights.analyze', $brand))
        ->assertSessionHas('success');

    expect($brand->fresh()->performance_analysis['working'][0])->toContain('Behind the scenes');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'anthropic')
        && str_contains($r['messages'][0]['content'], 'median jangkauan = 110')
        && str_contains($r['messages'][0]['content'], 'jangan memakai kata'));

    $this->get(route('instagram.insights', $brand))
        ->assertOk()
        ->assertSee('normal akun')
        ->assertSee('Jauh di atas biasanya')
        ->assertDontSee('vs median')
        ->assertSee('Yang berhasil')
        ->assertSee('Tambah satu konten behind the scenes per minggu.');
});
