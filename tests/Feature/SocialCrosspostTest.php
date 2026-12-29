<?php

use App\Jobs\CrosspostDraftJob;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\SocialAccount;
use App\Models\SocialCrosspost;
use App\Models\User;
use App\Services\Social\CrosspostManager;
use App\Services\Social\CrossPublisher;
use App\Services\Social\MediaSet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config([
        'services.meta.graph_version' => 'v26.0',
        'services.threads' => ['app_id' => 'th-app', 'app_secret' => 'th-secret', 'redirect_uri' => 'https://tools.test/instagram/kanal/threads/callback',
            'auth_url' => 'https://threads.com/oauth/authorize', 'graph_url' => 'https://graph.threads.com', 'version' => 'v1.0'],
        'services.tiktok' => ['client_key' => 'tt-key', 'client_secret' => 'tt-secret', 'redirect_uri' => 'https://tools.test/instagram/kanal/tiktok/callback'],
        'services.youtube' => ['client_id' => 'yt-id', 'client_secret' => 'yt-secret', 'redirect_uri' => 'https://tools.test/instagram/kanal/youtube/callback'],
    ]);
    Storage::fake('public', ['url' => 'https://tools.test/storage']);
});

function cpBrand(): InstagramBrand
{
    $brand = InstagramBrand::create(['name' => 'Exito Bali', 'instagram_username' => 'pt.exitobali', 'language' => 'id']);
    $brand->connectInstagram('1784100', 'pt.exitobali', 'ig-token', null, null);

    return $brand->fresh();
}

function cpAccount(InstagramBrand $brand, string $platform, array $overrides = []): SocialAccount
{
    return SocialAccount::create(array_merge([
        'instagram_brand_id' => $brand->id, 'platform' => $platform, 'account_id' => strtoupper($platform) . '1',
        'account_name' => $platform, 'access_token' => "{$platform}-token",
    ], $overrides));
}

function cpDraft(InstagramBrand $brand, array $media, array $overrides = []): InstagramContentDraft
{
    $draft = new InstagramContentDraft(['instagram_brand_id' => $brand->id]);
    $draft->forceFill(array_merge([
        'format' => 'single', 'topic' => 'Website villa', 'hook' => 'Website villa tanpa komisi OTA',
        'script' => 'Script', 'caption' => 'Caption villa yang panjang', 'hashtags' => '#villabali #website',
        'status' => InstagramContentDraft::STATUS_APPROVED, 'media_paths' => $media,
        'publish_status' => InstagramContentDraft::PUBLISH_PUBLISHED, 'published_at' => now(),
    ], $overrides))->save();

    return $draft->fresh();
}

function cpPost(InstagramContentDraft $draft, string $platform, array $settings = []): SocialCrosspost
{
    return $draft->crossposts()->create(['platform' => $platform, 'status' => SocialCrosspost::QUEUED, 'settings' => $settings]);
}

function cpRun(SocialCrosspost $post): SocialCrosspost
{
    (new CrosspostDraftJob($post))->handle(app(CrosspostManager::class));

    return $post->fresh();
}

// ------------------------------------------------------------ alur utama ---

it('records the chosen platforms when publishing and only for connected accounts', function () {
    Queue::fake();
    $brand = cpBrand();
    cpAccount($brand, 'facebook');
    cpAccount($brand, 'tiktok', ['meta' => ['privacy_level_options' => ['PUBLIC_TO_EVERYONE', 'SELF_ONLY']]]);
    $draft = cpDraft($brand, [], ['publish_status' => null, 'published_at' => null]);
    $this->actingAs(User::factory()->create());

    $this->get(route('instagram.drafts.show', [$brand, $draft]))->assertOk()->assertSee('Bagikan juga ke')->assertSee('Hanya saya (privat)');

    $this->post(route('instagram.drafts.publish', [$brand, $draft]), [
        'media' => [UploadedFile::fake()->create('a.mp4', 200, 'video/mp4')],
        'confirm' => '1', 'when' => 'now',
        'crosspost' => ['facebook' => '1', 'tiktok' => '1', 'youtube' => '1'],
        'tiktok_privacy' => 'PUBLIC_TO_EVERYONE', 'tiktok_promote_own' => '1',
    ])->assertRedirect();

    $posts = $draft->crossposts()->get()->keyBy('platform');
    expect($posts->keys()->all())->toBe(['facebook', 'tiktok'])
        ->and($posts['tiktok']->status)->toBe(SocialCrosspost::WAITING)
        ->and($posts['tiktok']->settings)->toBe(['privacy_level' => 'PUBLIC_TO_EVERYONE', 'promote_own_business' => true]);
});

it('starts crossposting only after Instagram is live and skips formats a platform cannot take', function () {
    Queue::fake();
    $brand = cpBrand();
    foreach (['facebook', 'youtube'] as $p) {
        cpAccount($brand, $p);
    }
    $draft = cpDraft($brand, ['instagram/drafts/1/1.jpg']);
    foreach (['facebook', 'youtube'] as $p) {
        $draft->crossposts()->create(['platform' => $p, 'status' => SocialCrosspost::WAITING]);
    }

    expect(app(CrosspostManager::class)->release($draft))->toBe(1);

    $posts = $draft->crossposts()->get()->keyBy('platform');
    expect($posts['facebook']->status)->toBe(SocialCrosspost::QUEUED)
        ->and($posts['youtube']->status)->toBe(SocialCrosspost::SKIPPED)
        ->and($posts['youtube']->error)->toContain('YouTube hanya untuk video');
    Queue::assertPushed(CrosspostDraftJob::class, 1);

    // Dipanggil lagi tidak membuat job ganda.
    expect(app(CrosspostManager::class)->release($draft))->toBe(0);
});

// --------------------------------------------------------------- Facebook ---

it('posts a single photo to the Facebook Page', function () {
    $brand = cpBrand();
    cpAccount($brand, 'facebook', ['account_id' => 'PAGE1', 'access_token' => 'page-token']);
    $post = cpPost(cpDraft($brand, ['instagram/drafts/1/1.jpg']), 'facebook');
    Http::fake(['graph.facebook.com/v26.0/PAGE1/photos' => Http::response(['id' => 'ph1', 'post_id' => 'PAGE1_55'])]);

    $post = cpRun($post);

    expect($post->status)->toBe('published')->and($post->permalink)->toBe('https://www.facebook.com/PAGE1_55');
    Http::assertSent(fn ($r) => $r['url'] === 'https://tools.test/storage/instagram/drafts/1/1.jpg'
        && str_contains($r['message'], 'Caption villa') && $r['access_token'] === 'page-token');
});

it('posts several photos to Facebook as one post without duplicating uploads on retry', function () {
    $brand = cpBrand();
    cpAccount($brand, 'facebook', ['account_id' => 'PAGE1']);
    $post = cpPost(cpDraft($brand, ['instagram/drafts/1/1.jpg', 'instagram/drafts/1/2.jpg']), 'facebook');
    $ids = ['f1', 'f2'];
    Http::fake([
        'graph.facebook.com/v26.0/PAGE1/photos' => function () use (&$ids) {
            return Http::response(['id' => array_shift($ids)]);
        },
        'graph.facebook.com/v26.0/PAGE1/feed' => Http::response(['id' => 'PAGE1_77']),
    ]);

    $post = cpRun($post);

    expect($post->status)->toBe('published')->and($post->remote_id)->toBe('PAGE1_77');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/feed') && ($r['attached_media[1]'] ?? ($r['attached_media'][1] ?? null)) === '{"media_fbid":"f2"}');
    Http::assertSentCount(3);
});

// ---------------------------------------------------------------- Threads ---

it('publishes to Threads after the container is ready, and waits while it is processing', function () {
    $brand = cpBrand();
    cpAccount($brand, 'threads', ['account_id' => 'TUSER']);
    $draft = cpDraft($brand, ['instagram/drafts/1/1.jpg'], ['caption' => str_repeat('kata ', 150)]);
    $post = cpPost($draft, 'threads');
    $status = 'IN_PROGRESS';
    Http::fake([
        'graph.threads.com/v1.0/TUSER/threads_publish' => Http::response(['id' => 'P1']),
        'graph.threads.com/v1.0/TUSER/threads' => Http::response(['id' => 'C1']),
        'graph.threads.com/v1.0/C1*' => function () use (&$status) {
            return Http::response(['status' => $status]);
        },
        'graph.threads.com/v1.0/P1*' => Http::response(['permalink' => 'https://www.threads.com/@exito/post/abc']),
    ]);

    $publisher = app(CrosspostManager::class)->publisher('threads');
    expect($publisher->advance($post, new MediaSet($draft), $post->draft->brand->socialAccount('threads')))->toBe(CrossPublisher::WAIT);

    $status = 'FINISHED';
    $post = cpRun($post->fresh());

    expect($post->status)->toBe('published')->and($post->permalink)->toBe('https://www.threads.com/@exito/post/abc');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'TUSER/threads') && $r['media_type'] === 'IMAGE' && mb_strlen($r['text']) <= 500);
    // Container dibuat sekali saja walau dicek dua kali.
    Http::assertSentCount(5);
});

// ----------------------------------------------------------------- TikTok ---

it('direct-posts photos to TikTok with the chosen privacy after checking creator info', function () {
    $brand = cpBrand();
    cpAccount($brand, 'tiktok', ['token_expires_at' => now()->addHours(10)]);
    $post = cpPost(cpDraft($brand, ['instagram/drafts/1/1.jpg', 'instagram/drafts/1/2.jpg']), 'tiktok', ['privacy_level' => 'PUBLIC_TO_EVERYONE', 'promote_own_business' => true]);
    Http::fake([
        'open.tiktokapis.com/v2/post/publish/creator_info/query/' => Http::response(['data' => ['creator_username' => 'exitobali', 'privacy_level_options' => ['PUBLIC_TO_EVERYONE', 'SELF_ONLY']], 'error' => ['code' => 'ok']]),
        'open.tiktokapis.com/v2/post/publish/content/init/' => Http::response(['data' => ['publish_id' => 'pub1'], 'error' => ['code' => 'ok']]),
        'open.tiktokapis.com/v2/post/publish/status/fetch/' => Http::response(['data' => ['status' => 'PUBLISH_COMPLETE', 'publicaly_available_post_id' => ['7300']], 'error' => ['code' => 'ok']]),
    ]);

    $post = cpRun($post);

    expect($post->status)->toBe('published')->and($post->permalink)->toBe('https://www.tiktok.com/@exitobali/video/7300');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'content/init/')
        && $r['media_type'] === 'PHOTO' && $r['post_mode'] === 'DIRECT_POST'
        && $r['post_info']['privacy_level'] === 'PUBLIC_TO_EVERYONE' && $r['post_info']['brand_organic_toggle'] === true
        && count($r['source_info']['photo_images']) === 2);
});

it('explains the TikTok audit restriction in plain words', function () {
    $brand = cpBrand();
    cpAccount($brand, 'tiktok', ['token_expires_at' => now()->addHours(10)]);
    Storage::disk('public')->put('instagram/drafts/1/1.mp4', 'video');
    $post = cpPost(cpDraft($brand, ['instagram/drafts/1/1.mp4']), 'tiktok', ['privacy_level' => 'PUBLIC_TO_EVERYONE']);
    Http::fake([
        'open.tiktokapis.com/v2/post/publish/creator_info/query/' => Http::response(['data' => ['privacy_level_options' => ['PUBLIC_TO_EVERYONE']], 'error' => ['code' => 'ok']]),
        'open.tiktokapis.com/v2/post/publish/video/init/' => Http::response(['error' => ['code' => 'unaudited_client_can_only_post_to_private_accounts', 'message' => 'x']], 403),
    ]);

    $post = cpRun($post);

    expect($post->status)->toBe('failed')->and($post->error)->toContain('belum lolos audit');
});

it('refreshes an expiring TikTok token before posting', function () {
    $brand = cpBrand();
    $account = cpAccount($brand, 'tiktok', ['token_expires_at' => now()->subMinute(), 'refresh_token' => 'tt-refresh']);
    Http::fake(['open.tiktokapis.com/v2/oauth/token/' => Http::response(['access_token' => 'new-token', 'refresh_token' => 'new-refresh', 'expires_in' => 86400, 'open_id' => 'o1'])]);

    expect(app(\App\Services\Social\TikTokClient::class)->freshToken($account))->toBe('new-token');
    expect($account->fresh()->access_token)->toBe('new-token')->and($account->fresh()->refresh_token)->toBe('new-refresh');
});

// ---------------------------------------------------------------- YouTube ---

it('uploads a video to YouTube as a Short with a refreshed token', function () {
    $brand = cpBrand();
    cpAccount($brand, 'youtube', ['token_expires_at' => now()->subMinute(), 'refresh_token' => 'yt-refresh']);
    Storage::disk('public')->put('instagram/drafts/1/1.mp4', str_repeat('v', 1024));
    $post = cpPost(cpDraft($brand, ['instagram/drafts/1/1.mp4']), 'youtube', ['privacy' => 'unlisted']);
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'yt-new', 'expires_in' => 3600]),
        'www.googleapis.com/upload/youtube/v3/videos*' => Http::response('', 200, ['Location' => 'https://upload.test/session1']),
        'upload.test/*' => Http::response(['id' => 'yt123']),
    ]);

    $post = cpRun($post);

    expect($post->status)->toBe('published')->and($post->permalink)->toBe('https://youtube.com/shorts/yt123');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'uploadType=resumable')
        && $r['status']['privacyStatus'] === 'unlisted' && str_contains($r['snippet']['description'], '#Shorts')
        && $r->hasHeader('Authorization', 'Bearer yt-new'));
});

// -------------------------------------------------------------- koneksi ---

it('connects Threads through OAuth and stores an encrypted long-lived token', function () {
    $brand = cpBrand();
    $this->actingAs(User::factory()->create());
    Http::fake([
        'graph.threads.com/oauth/access_token' => Http::response(['access_token' => 'short', 'user_id' => 'TUSER']),
        'graph.threads.com/access_token*' => Http::response(['access_token' => 'long-token', 'expires_in' => 5184000]),
        'graph.threads.com/v1.0/me*' => Http::response(['id' => 'TUSER', 'username' => 'exitobali']),
    ]);

    $this->get(route('instagram.channels.connect', [$brand, 'threads']))->assertRedirectContains('threads.com/oauth/authorize');
    $state = session('social_oauth.state');

    $this->get(route('instagram.channels.callback', ['platform' => 'threads', 'code' => 'abc', 'state' => $state]))
        ->assertRedirect(route('instagram.channels', $brand));

    $account = SocialAccount::sole();
    expect($account->account_id)->toBe('TUSER')
        ->and($account->account_name)->toBe('@exitobali')
        ->and($account->access_token)->toBe('long-token')
        ->and($account->getRawOriginal('access_token'))->not->toContain('long-token');
});

it('rejects a callback whose state does not match', function () {
    cpBrand();
    $this->actingAs(User::factory()->create())
        ->withSession(['social_oauth' => ['state' => 'benar', 'brand_id' => 1, 'platform' => 'tiktok']])
        ->get(route('instagram.channels.callback', ['platform' => 'tiktok', 'code' => 'x', 'state' => 'salah']))
        ->assertRedirect(route('instagram.index'));

    expect(SocialAccount::count())->toBe(0);
});

it('connects YouTube and TikTok accounts', function () {
    $brand = cpBrand();
    $this->actingAs(User::factory()->create());
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'yt-a', 'refresh_token' => 'yt-r', 'expires_in' => 3600]),
        'www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => 'UC1', 'snippet' => ['title' => 'Exito Bali']]]]),
        'open.tiktokapis.com/v2/oauth/token/' => Http::response(['access_token' => 'tt-a', 'refresh_token' => 'tt-r', 'expires_in' => 86400, 'refresh_expires_in' => 31536000, 'open_id' => 'OPEN1']),
        'open.tiktokapis.com/v2/user/info/*' => Http::response(['data' => ['user' => ['username' => 'exitobali', 'display_name' => 'Exito']], 'error' => ['code' => 'ok']]),
        'open.tiktokapis.com/v2/post/publish/creator_info/query/' => Http::response(['data' => ['privacy_level_options' => ['SELF_ONLY']], 'error' => ['code' => 'ok']]),
    ]);

    foreach (['youtube', 'tiktok'] as $platform) {
        $this->get(route('instagram.channels.connect', [$brand, $platform]));
        $this->get(route('instagram.channels.callback', ['platform' => $platform, 'code' => 'c', 'state' => session('social_oauth.state')]))->assertSessionHas('success');
    }

    $yt = $brand->socialAccounts()->where('platform', 'youtube')->sole();
    $tt = $brand->socialAccounts()->where('platform', 'tiktok')->sole();
    expect($yt->account_id)->toBe('UC1')->and($yt->refresh_token)->toBe('yt-r')
        ->and($tt->account_name)->toBe('@exitobali')->and($tt->meta['privacy_level_options'])->toBe(['SELF_ONLY']);

    $this->get(route('instagram.channels', $brand))->assertOk()->assertSee('Exito Bali')->assertSee('@exitobali');
});

it('lists the Facebook Pages of the Meta connection and connects the chosen one', function () {
    $brand = cpBrand();
    $this->actingAs(User::factory()->create());
    Http::fake([
        'graph.facebook.com/v26.0/me/accounts*' => Http::response(['data' => [['id' => 'PAGE1', 'name' => 'Master Web Bali', 'access_token' => 'pt', 'instagram_business_account' => ['id' => '1784100', 'username' => 'pt.exitobali']]]]),
        'graph.facebook.com/v26.0/PAGE1*' => Http::response(['id' => 'PAGE1', 'name' => 'Master Web Bali', 'access_token' => 'page-token']),
    ]);

    $this->from(route('instagram.channels', $brand))->post(route('instagram.channels.facebook.pages', $brand))->assertRedirect();
    $this->get(route('instagram.channels', $brand))->assertSee('Master Web Bali')->assertSee('@pt.exitobali');

    $this->post(route('instagram.channels.facebook.select', $brand), ['page_id' => 'PAGE1'])->assertRedirect(route('instagram.channels', $brand));
    expect(SocialAccount::sole()->access_token)->toBe('page-token');
});

it('retries a failed crosspost', function () {
    Queue::fake();
    $brand = cpBrand();
    cpAccount($brand, 'facebook');
    $draft = cpDraft($brand, ['instagram/drafts/1/1.jpg']);
    $post = $draft->crossposts()->create(['platform' => 'facebook', 'status' => SocialCrosspost::FAILED, 'error' => 'x']);

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.drafts.crosspost.retry', [$brand, $draft, $post]))
        ->assertSessionHas('success');

    expect($post->fresh()->status)->toBe(SocialCrosspost::QUEUED);
    Queue::assertPushed(CrosspostDraftJob::class);
});

it('refreshes Threads tokens before they expire', function () {
    $brand = cpBrand();
    cpAccount($brand, 'threads', ['token_expires_at' => now()->addDays(5)]);
    Http::fake(['graph.threads.com/refresh_access_token*' => Http::response(['access_token' => 'renewed', 'expires_in' => 5184000])]);

    $this->artisan('social:refresh-tokens')->assertSuccessful();

    expect(SocialAccount::sole()->access_token)->toBe('renewed')
        ->and(SocialAccount::sole()->token_expires_at->isAfter(now()->addDays(50)))->toBeTrue();
});
