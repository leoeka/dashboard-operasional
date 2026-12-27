<?php

use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\InstagramWeeklyPlan;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/*
 * Instagram Studio tahap 1: profil brand, konten dari Claude, rencana mingguan.
 * Claude API selalu dipalsukan; test tidak pernah memakai saldo.
 */

beforeEach(function () {
    config([
        'services.anthropic.key' => 'test-key',
        'services.anthropic.model' => 'claude-sonnet-5-5',
        'services.anthropic.version' => '2026-10-21',
    ]);
});

function claudeReply(array $json): array
{
    return [
        'id' => 'msg_test',
        'type' => 'message',
        'role' => 'assistant',
        'content' => [['type' => 'text', 'text' => json_encode($json)]],
        'stop_reason' => 'end_turn',
    ];
}

function studioBrand(array $overrides = []): InstagramBrand
{
    return InstagramBrand::create(array_merge([
        'name' => 'Master Web Bali',
        'instagram_username' => 'masterwebbali',
        'language' => 'id',
        'audience' => 'Pemilik hotel dan tour di Bali',
        'voice' => 'Santai dan profesional',
        'hook_formulas' => "Kesalahan [X] yang bikin [masalah]",
        'words_to_avoid' => 'termurah',
    ], $overrides));
}

it('shows Instagram Studio in the sidebar and lists brands', function () {
    studioBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.index'))
        ->assertOk()
        ->assertSee('Instagram Studio')
        ->assertSee('Master Web Bali')
        ->assertSee('@masterwebbali');
});

it('creates and edits a brand profile', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('instagram.brands.store'), [
        'name' => 'Master Web Bali',
        'instagram_username' => '@masterwebbali',
        'language' => 'bilingual',
        'audience' => 'Turis dan pemilik villa',
    ])->assertRedirect();

    $brand = InstagramBrand::sole();
    expect($brand->language)->toBe('bilingual')
        ->and($brand->promptProfile())->toContain('Target audiens: Turis dan pemilik villa')
        ->and($brand->promptProfile())->not->toContain('Pilar konten');

    $this->put(route('instagram.brands.update', $brand), ['name' => 'MWB', 'language' => 'en'])
        ->assertRedirect(route('instagram.brands.show', $brand));
    expect($brand->fresh()->name)->toBe('MWB');

    $this->post(route('instagram.brands.store'), ['name' => 'X', 'language' => 'id', 'instagram_username' => 'bad name!'])
        ->assertSessionHasErrors('instagram_username');
});

it('generates a content draft with Claude and sends the brand profile', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReply([
        'topic' => 'Booking langsung di website hotel',
        'hook_options' => ['Kesalahan website hotel yang bikin tamu kabur', '3 tanda website hotel Anda rugi', 'Sebelum vs sesudah booking langsung'],
        'recommended_hook' => 1,
        'script' => "Adegan 1 (0-3 detik): ...",
        'caption' => 'Website hotel harus bisa booking langsung. DM kami.',
        'hashtags' => ['websitehotel', '#balihotel'],
        'visual_notes' => 'Rekam layar HP',
    ]))]);

    $brand = studioBrand();

    $response = $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.generate', $brand), ['format' => 'reel', 'goal' => 'leads', 'topic' => '']);

    $draft = InstagramContentDraft::sole();
    $response->assertRedirect(route('instagram.drafts.show', [$brand, $draft]));

    expect($draft->hook)->toBe('3 tanda website hotel Anda rugi')
        ->and($draft->hook_options)->toHaveCount(3)
        ->and($draft->hashtags)->toBe('#websitehotel #balihotel')
        ->and($draft->status)->toBe('draft');

    Http::assertSent(function ($request) {
        $body = $request->data();

        return $request->url() === 'https://api.anthropic.com/v1/messages'
            && $request->hasHeader('x-api-key', 'test-key')
            && $request->hasHeader('anthropic-version', '2026-10-21')
            && $body['model'] === 'claude-sonnet-5-5'
            && str_contains($body['messages'][0]['content'], 'Nama brand: Master Web Bali')
            && str_contains($body['messages'][0]['content'], 'Kata/frasa yang dihindari: termurah')
            && str_contains($body['messages'][0]['content'], 'Format: Reels');
    });

    $this->get(route('instagram.drafts.show', [$brand, $draft]))
        ->assertOk()
        ->assertSee('Kesalahan website hotel yang bikin tamu kabur')
        ->assertSee('Setujui konten')
        // x-data harus berisi data yang sudah dirender, bukan teks "@js(" mentah.
        ->assertSee('x-data="draftEditor(', false)
        ->assertDontSee('@js(', false);
});

it('cleans double-escaped quotes from Claude output', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReply([
        'hook_options' => ['Hook satu', 'Hook dua'],
        'script' => 'Komen \\"VILLA\\" untuk konsultasi',
        'caption' => 'Ketik \\"VILLA\\" di komentar',
        'hashtags' => ['#villabali'],
    ]))]);

    $brand = studioBrand();
    $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.generate', $brand), ['format' => 'reel'])
        ->assertRedirect();

    $draft = InstagramContentDraft::sole();
    expect($draft->script)->toBe('Komen "VILLA" untuk konsultasi')
        ->and($draft->caption)->toBe('Ketik "VILLA" di komentar')
        ->and($draft->hook)->toBe('Hook satu');
});

it('shows a readable error when Claude is not configured or out of credit', function () {
    $brand = studioBrand();
    $this->actingAs(User::factory()->create());

    config(['services.anthropic.key' => '']);
    $this->post(route('instagram.drafts.generate', $brand), ['format' => 'reel'])
        ->assertSessionHas('error', fn ($message) => str_contains($message, 'API key Claude belum diisi'));

    config(['services.anthropic.key' => 'test-key']);
    Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'Your credit balance is too low to access the Anthropic API.']], 400)]);
    $this->post(route('instagram.drafts.generate', $brand), ['format' => 'reel'])
        ->assertSessionHas('error');

    expect(InstagramContentDraft::count())->toBe(0);
});

it('requires re-approval after a draft is edited', function () {
    $brand = studioBrand();
    $user = User::factory()->create();
    $draft = $brand->drafts()->create([
        'format' => 'carousel', 'hook' => 'Hook', 'script' => 'Slide 1', 'caption' => 'Caption', 'status' => 'draft',
    ]);
    $this->actingAs($user);

    $this->post(route('instagram.drafts.approve', [$brand, $draft]))->assertRedirect();
    expect($draft->fresh()->isApproved())->toBeTrue()
        ->and($draft->fresh()->approved_by)->toBe($user->id);

    $this->put(route('instagram.drafts.update', [$brand, $draft]), [
        'hook' => 'Hook baru', 'script' => 'Slide 1', 'caption' => 'Caption',
    ])->assertRedirect();

    expect($draft->fresh()->status)->toBe('draft')
        ->and($draft->fresh()->approved_at)->toBeNull()
        ->and($draft->fresh()->hook)->toBe('Hook baru');
});

it('refuses a draft that belongs to another brand', function () {
    $brand = studioBrand();
    $other = studioBrand(['name' => 'Lain']);
    $draft = $other->drafts()->create(['format' => 'reel', 'hook' => 'H', 'script' => 'S', 'caption' => 'C']);

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.drafts.show', [$brand, $draft]))
        ->assertNotFound();
});

it('builds a seven day plan in the queue and lets the team edit, approve and copy a day', function () {
    $days = collect(range(1, 7))->map(fn ($d) => [
        'day' => $d, 'format' => $d % 2 ? 'reel' : 'carousel', 'pillar' => 'Edukasi', 'topic' => "Topik $d",
        'hook' => "Hook $d", 'script' => "Script $d", 'caption' => "Caption $d", 'hashtags' => ['#bali'], 'best_time' => '19.00',
    ])->all();
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReply(['summary' => 'Fokus edukasi.', 'days' => $days]))]);

    $brand = studioBrand();
    $this->actingAs(User::factory()->create());

    $this->post(route('instagram.plans.generate', $brand), ['week_start' => '2026-12-21', 'goal' => 'Dapat 5 DM']);

    // QUEUE_CONNECTION=sync di test: job langsung selesai.
    $plan = InstagramWeeklyPlan::sole();
    expect($plan->status)->toBe('ready')
        ->and($plan->days)->toHaveCount(7)
        ->and($plan->days[0]['date'])->toBe('2026-12-21')
        ->and($plan->days[6]['date'])->toBe('2026-12-27')
        ->and($plan->days[0]['best_time'])->toBe('19:00');

    $this->get(route('instagram.plans.show', [$brand, $plan]))
        ->assertOk()
        ->assertSee('Fokus edukasi.')
        ->assertSee('Hook 7')
        ->assertSee('Setujui rencana');

    $edited = collect($plan->days)->map(fn ($d) => collect($d)->only(['format', 'pillar', 'topic', 'hook', 'script', 'caption', 'hashtags', 'best_time'])->all())->all();
    $edited[2]['hook'] = 'Hook hari tiga diedit';
    $this->put(route('instagram.plans.update', [$brand, $plan]), ['summary' => 'Fokus edukasi.', 'days' => $edited])->assertRedirect();
    expect($plan->fresh()->days[2]['hook'])->toBe('Hook hari tiga diedit');

    $this->post(route('instagram.plans.approve', [$brand, $plan]));
    expect($plan->fresh()->status)->toBe('approved');

    $this->post(route('instagram.plans.day-to-draft', [$brand, $plan, 3]))->assertRedirect();
    $draft = InstagramContentDraft::sole();
    expect($draft->hook)->toBe('Hook hari tiga diedit')
        ->and($draft->format)->toBe('reel');
});

it('marks a plan as failed with a reason and lets the team try again', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(claudeReply(['summary' => 'x', 'days' => [['day' => 1]]]))]);
    $brand = studioBrand();
    $this->actingAs(User::factory()->create());

    $this->post(route('instagram.plans.generate', $brand), ['week_start' => '2026-12-21']);
    $plan = InstagramWeeklyPlan::sole();
    expect($plan->status)->toBe('failed');

    $this->get(route('instagram.plans.show', [$brand, $plan]))->assertSee('Buat ulang');

    $this->post(route('instagram.plans.regenerate', [$brand, $plan]))->assertRedirect();
    expect($plan->fresh()->status)->toBe('failed'); // jawaban palsu masih tidak lengkap
});

it('keeps Instagram Studio behind login', function () {
    $this->get(route('instagram.index'))->assertRedirect(route('login'));
});
