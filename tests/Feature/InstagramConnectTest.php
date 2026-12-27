<?php

use App\Models\InstagramBrand;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const IG_ID = '17841400000000001';

beforeEach(function () {
    config([
        'services.meta.app_id' => '111',
        'services.meta.app_secret' => 'secret-xyz',
        'services.meta.config_id' => '222',
        'services.meta.redirect_uri' => 'https://contoh.ngrok-free.app/instagram/callback',
        'services.meta.graph_version' => 'v26.0',
    ]);
});

function connectBrand(array $overrides = []): InstagramBrand
{
    return InstagramBrand::create(array_merge([
        'name' => 'Master Web Bali',
        'instagram_username' => 'masterwebbali',
        'language' => 'id',
    ], $overrides));
}

function connectedBrand(): InstagramBrand
{
    $brand = connectBrand();
    $brand->connectInstagram(IG_ID, 'masterwebbali', 'token-abc', null, null);

    return $brand->fresh();
}

it('sends the user to the Meta login page with the configuration id and a state', function () {
    $brand = connectBrand();

    $response = $this->actingAs(User::factory()->create())->get(route('instagram.connect', $brand));

    $location = $response->headers->get('Location');
    $state = session('instagram_oauth.state');

    expect($location)->toStartWith('https://www.facebook.com/v26.0/dialog/oauth?')
        ->and($location)->toContain('client_id=111')
        ->and($location)->toContain('config_id=222')
        ->and($location)->toContain('response_type=code')
        ->and($location)->toContain('state=' . $state)
        ->and($location)->toContain(urlencode('https://contoh.ngrok-free.app/instagram/callback'))
        ->and($location)->not->toContain('secret-xyz');
});

it('explains what is missing when Meta is not configured', function () {
    config(['services.meta.config_id' => null]);
    $brand = connectBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.connect', $brand))
        ->assertRedirect(route('instagram.brands.show', $brand))
        ->assertSessionHas('error', fn ($message) => str_contains($message, 'META_CONFIG_ID'));
});

it('rejects a callback whose state does not match', function () {
    $brand = connectBrand();
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->withSession(['instagram_oauth' => ['state' => 'benar', 'brand_id' => $brand->id]])
        ->get(route('instagram.callback', ['code' => 'x', 'state' => 'salah']))
        ->assertRedirect(route('instagram.index'))
        ->assertSessionHas('error');

    Http::assertNothingSent();
    expect($brand->fresh()->isConnected())->toBeFalse();
});

it('connects the matching Instagram account and stores the token encrypted', function () {
    Http::fake([
        'graph.facebook.com/v26.0/oauth/access_token*' => Http::response(['access_token' => 'token-abc', 'token_type' => 'bearer']),
        'graph.facebook.com/v26.0/me/assigned_instagram_accounts*' => Http::response(['data' => [
            ['id' => '999', 'username' => 'akunlain'],
            ['id' => IG_ID, 'username' => 'MasterWebBali'],
        ]]),
    ]);

    $user = User::factory()->create();
    $brand = connectBrand();

    $this->actingAs($user)
        ->withSession(['instagram_oauth' => ['state' => 'abc', 'brand_id' => $brand->id]])
        ->get(route('instagram.callback', ['code' => 'kode-meta', 'state' => 'abc']))
        ->assertRedirect(route('instagram.insights', $brand))
        ->assertSessionHas('success', fn ($m) => str_contains($m, '@MasterWebBali terhubung') && !str_contains($m, 'Perhatian'));

    $brand->refresh();
    expect($brand->isConnected())->toBeTrue()
        ->and($brand->ig_user_id)->toBe(IG_ID)
        ->and($brand->ig_access_token)->toBe('token-abc')
        ->and($brand->ig_connected_by)->toBe($user->id)
        ->and($brand->toArray())->not->toHaveKey('ig_access_token')
        ->and(DB::table('instagram_brands')->value('ig_access_token'))->not->toBe('token-abc');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'oauth/access_token')
        && $request['code'] === 'kode-meta'
        && $request['client_secret'] === 'secret-xyz'
        && $request['redirect_uri'] === 'https://contoh.ngrok-free.app/instagram/callback');
});

it('tells the team when the login gave no Instagram account', function () {
    Http::fake([
        'graph.facebook.com/v26.0/oauth/access_token*' => Http::response(['access_token' => 'token-abc']),
        'graph.facebook.com/v26.0/me/assigned_instagram_accounts*' => Http::response(['data' => []]),
    ]);
    $brand = connectBrand();

    $this->actingAs(User::factory()->create())
        ->withSession(['instagram_oauth' => ['state' => 'abc', 'brand_id' => $brand->id]])
        ->get(route('instagram.callback', ['code' => 'x', 'state' => 'abc']))
        ->assertRedirect(route('instagram.brands.show', $brand))
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'tidak ada akun Instagram'));

    expect($brand->fresh()->isConnected())->toBeFalse();
});

it('shows the profile and recent posts with their metrics', function () {
    Http::fake([
        'graph.facebook.com/v26.0/' . IG_ID . '/media*' => Http::response(['data' => [
            ['id' => '501', 'caption' => 'Tips website villa', 'media_type' => 'IMAGE', 'media_product_type' => 'FEED', 'media_url' => 'https://cdn.test/a.jpg', 'permalink' => 'https://instagram.com/p/a', 'timestamp' => '2026-12-20T03:00:00+0000', 'like_count' => 42, 'comments_count' => 5],
            ['id' => '502', 'caption' => 'Reels portofolio', 'media_type' => 'VIDEO', 'media_product_type' => 'REELS', 'thumbnail_url' => 'https://cdn.test/b.jpg', 'like_count' => 10, 'comments_count' => 1],
        ]]),
        'graph.facebook.com/v26.0/501/insights*' => Http::response(['data' => [
            ['name' => 'reach', 'values' => [['value' => 1234]]],
            ['name' => 'saved', 'values' => [['value' => 7]]],
        ]]),
        'graph.facebook.com/v26.0/502/insights*' => Http::response(['error' => ['message' => 'metric not supported', 'code' => 100]], 400),
        'graph.facebook.com/v26.0/' . IG_ID . '?*' => Http::response([
            'username' => 'masterwebbali', 'name' => 'Master Web Bali', 'followers_count' => 2500, 'follows_count' => 80, 'media_count' => 120,
        ]),
    ]);

    $brand = connectedBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.insights', $brand))
        ->assertOk()
        ->assertSee('2.500')
        ->assertSee('Followers')
        ->assertSee('Tips website villa')
        ->assertSee('1.234')
        ->assertSee('Reels portofolio');

    // 1 profil + 1 daftar postingan + 2 insight. Membuka lagi memakai cache.
    Http::assertSentCount(4);
    $this->get(route('instagram.insights', $brand))->assertOk()->assertSee('1.234');
    Http::assertSentCount(4);
});

it('asks to reconnect when the Instagram token is no longer valid', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Error validating access token', 'type' => 'OAuthException', 'code' => 190]], 400),
    ]);
    $brand = connectedBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.insights', $brand))
        ->assertOk()
        ->assertSee('Hubungkan ulang');
});

it('disconnects and removes the token', function () {
    $brand = connectedBrand();

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.disconnect', $brand))
        ->assertRedirect(route('instagram.brands.show', $brand));

    $brand->refresh();
    expect($brand->isConnected())->toBeFalse()
        ->and($brand->ig_access_token)->toBeNull();
});

it('shows the connect button on the studio page', function () {
    $brand = connectBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.brands.show', $brand))
        ->assertOk()
        ->assertSee('Hubungkan Instagram');

    $brand->connectInstagram(IG_ID, 'masterwebbali', 'token-abc', null, null);

    $this->get(route('instagram.brands.show', $brand))
        ->assertOk()
        ->assertSee('Terhubung ke @masterwebbali')
        ->assertSee('Lihat statistik');
});
