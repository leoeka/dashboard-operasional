<?php

use App\Jobs\PublishInstagramDraftJob;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

const PUB_IG = '17841400000000002';

beforeEach(function () {
    config([
        'services.meta.graph_version' => 'v26.0',
        'services.anthropic.key' => 'test-key',
        'app.url' => 'https://contoh.ngrok-free.app',
    ]);
    // Storage::fake tidak membawa 'url' dari config, jadi diberikan langsung.
    Storage::fake('public', ['url' => 'https://contoh.ngrok-free.app/storage']);
});

function pubBrand(bool $connected = true): InstagramBrand
{
    $brand = InstagramBrand::create(['name' => 'Exito Bali', 'instagram_username' => 'pt.exitobali', 'language' => 'id']);
    if ($connected) {
        $brand->connectInstagram(PUB_IG, 'pt.exitobali', 'token-pub', null, null);
    }

    return $brand->fresh();
}

function pubDraft(InstagramBrand $brand, array $overrides = []): InstagramContentDraft
{
    // Kolom posting tidak ada di fillable, jadi diisi lewat forceFill.
    $draft = new InstagramContentDraft(['instagram_brand_id' => $brand->id]);
    $draft->forceFill(array_merge([
        'format' => 'single',
        'topic' => 'Website villa',
        'hook' => 'Hook',
        'script' => 'Script',
        'caption' => 'Caption villa',
        'hashtags' => '#villabali #website',
        'status' => InstagramContentDraft::STATUS_APPROVED,
    ], $overrides))->save();

    return $draft->fresh();
}

it('refuses to publish a draft that is not approved', function () {
    Queue::fake();
    $brand = pubBrand();
    $draft = pubDraft($brand, ['status' => InstagramContentDraft::STATUS_DRAFT]);

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.publish', [$brand, $draft]), ['media' => [UploadedFile::fake()->image('a.jpg')], 'confirm' => '1'])
        ->assertSessionHas('error', 'Setujui konten dulu sebelum diposting.');

    Queue::assertNothingPushed();
});

it('requires the confirmation checkbox', function () {
    Queue::fake();
    $brand = pubBrand();
    $draft = pubDraft($brand);

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.publish', [$brand, $draft]), ['media' => [UploadedFile::fake()->image('a.jpg')]])
        ->assertSessionHasErrors('confirm');

    Queue::assertNothingPushed();
});

it('stores the files, converts PNG to JPEG and queues the publish job', function () {
    Queue::fake();
    $brand = pubBrand();
    $draft = pubDraft($brand);

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.publish', [$brand, $draft]), [
            'media' => [UploadedFile::fake()->image('a.png', 600, 600)],
            'confirm' => '1',
        ])
        ->assertRedirect(route('instagram.drafts.show', [$brand, $draft]));

    $draft->refresh();
    expect($draft->publish_status)->toBe('queued')
        ->and($draft->media_paths)->toBe(['instagram/drafts/' . $draft->id . '/1.jpg']);
    Storage::disk('public')->assertExists('instagram/drafts/' . $draft->id . '/1.jpg');
    Queue::assertPushed(PublishInstagramDraftJob::class);
});

it('publishes a single photo with caption and hashtags', function () {
    $brand = pubBrand();
    $draft = pubDraft($brand, ['media_paths' => ['instagram/drafts/1/1.jpg'], 'publish_status' => 'queued']);

    Http::fake([
        'graph.facebook.com/v26.0/' . PUB_IG . '/media_publish*' => Http::response(['id' => '9001']),
        'graph.facebook.com/v26.0/' . PUB_IG . '/media*' => Http::response(['id' => '7001']),
        'graph.facebook.com/v26.0/7001?*' => Http::response(['status_code' => 'FINISHED']),
        'graph.facebook.com/v26.0/9001?*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
    ]);

    (new PublishInstagramDraftJob($draft))->handle(app(\App\Services\Instagram\InstagramPublisher::class), app(\App\Services\Instagram\InstagramInsights::class));

    $draft->refresh();
    expect($draft->isPublished())->toBeTrue()
        ->and($draft->ig_media_id)->toBe('9001')
        ->and($draft->ig_permalink)->toBe('https://www.instagram.com/p/abc/');

    Http::assertSent(fn ($r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), PUB_IG . '/media')
        && $r['image_url'] === 'https://contoh.ngrok-free.app/storage/instagram/drafts/1/1.jpg'
        && $r['caption'] === "Caption villa\n\n#villabali #website"
        && $r['access_token'] === 'token-pub');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'media_publish') && $r['creation_id'] === '7001');
});

it('waits while Instagram is still processing a reel', function () {
    $brand = pubBrand();
    $draft = pubDraft($brand, ['format' => 'reel', 'media_paths' => ['instagram/drafts/1/1.mp4'], 'publish_status' => 'queued']);

    Http::fake([
        'graph.facebook.com/v26.0/' . PUB_IG . '/media*' => Http::response(['id' => '7002']),
        'graph.facebook.com/v26.0/7002?*' => Http::response(['status_code' => 'IN_PROGRESS']),
    ]);

    $result = app(\App\Services\Instagram\InstagramPublisher::class)->advance($draft);

    expect($result)->toBe('wait')
        ->and($draft->fresh()->ig_container_id)->toBe('7002')
        ->and($draft->fresh()->isPublished())->toBeFalse();
    Http::assertSent(fn ($r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), PUB_IG . '/media') && $r['media_type'] === 'REELS');
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'media_publish'));
});

it('builds a carousel from several files', function () {
    $brand = pubBrand();
    $draft = pubDraft($brand, ['format' => 'carousel', 'media_paths' => ['instagram/drafts/1/1.jpg', 'instagram/drafts/1/2.jpg'], 'publish_status' => 'queued']);

    $ids = ['8001', '8002', '8003'];
    Http::fake([
        'graph.facebook.com/v26.0/' . PUB_IG . '/media_publish*' => Http::response(['id' => '9002']),
        'graph.facebook.com/v26.0/' . PUB_IG . '/media*' => function () use (&$ids) {
            return Http::response(['id' => array_shift($ids)]);
        },
        'graph.facebook.com/v26.0/800*' => Http::response(['status_code' => 'FINISHED']),
        'graph.facebook.com/v26.0/9002?*' => Http::response(['permalink' => 'https://www.instagram.com/p/car/']),
    ]);

    expect(app(\App\Services\Instagram\InstagramPublisher::class)->advance($draft))->toBe('done');

    $draft->refresh();
    expect($draft->ig_child_container_ids)->toBe(['8001', '8002'])
        ->and($draft->ig_container_id)->toBe('8003')
        ->and($draft->isPublished())->toBeTrue();
    Http::assertSent(fn ($r) => ($r['media_type'] ?? null) === 'CAROUSEL' && $r['children'] === '8001,8002');
});

it('marks the draft failed with a readable reason when Instagram rejects the media', function () {
    $brand = pubBrand();
    $draft = pubDraft($brand, ['media_paths' => ['instagram/drafts/1/1.jpg'], 'publish_status' => 'queued']);

    Http::fake([
        'graph.facebook.com/v26.0/' . PUB_IG . '/media*' => Http::response(['id' => '7003']),
        'graph.facebook.com/v26.0/7003?*' => Http::response(['status_code' => 'ERROR', 'status' => 'Error: unsupported format']),
    ]);

    (new PublishInstagramDraftJob($draft))->handle(app(\App\Services\Instagram\InstagramPublisher::class), app(\App\Services\Instagram\InstagramInsights::class));

    $draft->refresh();
    expect($draft->publish_status)->toBe('failed')
        ->and($draft->publish_error)->toContain('gagal memproses media');

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.drafts.show', [$brand, $draft]))
        ->assertOk()
        ->assertSee('Posting gagal')
        ->assertSee('Coba lagi dengan file yang sama');
});

it('shows the upload form only for approved drafts of a connected brand', function () {
    $brand = pubBrand();
    $draft = pubDraft($brand);

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.drafts.show', [$brand, $draft]))
        ->assertOk()
        ->assertSee('Posting sekarang');

    $other = pubBrand(false);
    $otherDraft = pubDraft($other);
    $this->get(route('instagram.drafts.show', [$other, $otherDraft]))
        ->assertOk()
        ->assertDontSee('Posting sekarang')
        ->assertSee('Hubungkan akun Instagram brand ini');
});
