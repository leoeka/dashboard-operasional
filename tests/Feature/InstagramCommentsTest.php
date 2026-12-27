<?php

use App\Models\InstagramBrand;
use App\Models\User;
use Illuminate\Support\Facades\Http;

const COM_IG = '17841400000000003';

beforeEach(function () {
    config([
        'services.meta.graph_version' => 'v26.0',
        'services.anthropic.key' => 'test-key',
        'services.anthropic.model' => 'claude-sonnet-5-5',
        'services.anthropic.version' => '2026-10-21',
    ]);
});

function comBrand(): InstagramBrand
{
    $brand = InstagramBrand::create(['name' => 'Exito Bali', 'instagram_username' => 'pt.exitobali', 'language' => 'id']);
    $brand->connectInstagram(COM_IG, 'pt.exitobali', 'token-com', null, null);

    return $brand->fresh();
}

function fakeMediaAndComments(): void
{
    Http::fake([
        'graph.facebook.com/v26.0/' . COM_IG . '/media*' => Http::response(['data' => [
            ['id' => '601', 'caption' => 'Paket website villa', 'media_type' => 'IMAGE', 'like_count' => 3, 'comments_count' => 2],
            ['id' => '602', 'caption' => 'Tanpa komentar', 'media_type' => 'IMAGE', 'like_count' => 1, 'comments_count' => 0],
        ]]),
        'graph.facebook.com/v26.0/601/comments*' => Http::response(['data' => [
            ['id' => '1801', 'text' => 'Berapa harganya kak?', 'username' => 'budi_villa', 'timestamp' => '2026-12-26T02:00:00+0000', 'hidden' => false,
                'replies' => ['data' => [['id' => '1901', 'text' => 'Halo kak, cek DM ya', 'username' => 'pt.exitobali']]]],
            ['id' => '1802', 'text' => 'spam link', 'username' => 'spammer', 'hidden' => true],
        ]]),
        'graph.facebook.com/v26.0/60*/insights*' => Http::response(['data' => []]),
        'graph.facebook.com/v26.0/' . COM_IG . '?*' => Http::response(['username' => 'pt.exitobali', 'followers_count' => 10]),
        'graph.facebook.com/v26.0/1801/replies*' => Http::response(['id' => '1902']),
        'graph.facebook.com/v26.0/1802*' => Http::response(['success' => true]),
    ]);
}

it('lists comments of the post that has comments', function () {
    fakeMediaAndComments();
    $brand = comBrand();

    $this->actingAs(User::factory()->create())
        ->get(route('instagram.comments', $brand))
        ->assertOk()
        ->assertSee('Berapa harganya kak?')
        ->assertSee('@budi_villa')
        ->assertSee('Halo kak, cek DM ya')
        ->assertSee('Disembunyikan')
        ->assertSee('Tampilkan');
});

it('replies to a comment on behalf of the account', function () {
    fakeMediaAndComments();
    $brand = comBrand();

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.comments.reply', $brand), ['comment_id' => '1801', 'media_id' => '601', 'message' => 'Halo, sudah kami DM ya'])
        ->assertRedirect(route('instagram.comments', [$brand, 'media' => '601']))
        ->assertSessionHas('success', 'Balasan terkirim.');

    Http::assertSent(fn ($r) => str_contains($r->url(), '1801/replies') && $r['message'] === 'Halo, sudah kami DM ya' && $r['access_token'] === 'token-com');
});

it('hides and deletes comments', function () {
    fakeMediaAndComments();
    $brand = comBrand();
    $this->actingAs(User::factory()->create());

    $this->post(route('instagram.comments.hide', $brand), ['comment_id' => '1802', 'media_id' => '601', 'hide' => '0'])
        ->assertSessionHas('success', 'Komentar ditampilkan lagi.');
    Http::assertSent(fn ($r) => $r->method() === 'POST' && str_contains($r->url(), '/1802') && $r['hide'] === 'false');

    $this->post(route('instagram.comments.destroy', $brand), ['comment_id' => '1802', 'media_id' => '601'])
        ->assertSessionHas('success', 'Komentar dihapus.');
    Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_contains($r->url(), '/1802'));
});

it('rejects comment ids that are not numeric', function () {
    Http::fake();
    $brand = comBrand();

    $this->actingAs(User::factory()->create())
        ->post(route('instagram.comments.destroy', $brand), ['comment_id' => '../me', 'media_id' => '601'])
        ->assertSessionHasErrors('comment_id');

    Http::assertNothingSent();
});

it('suggests a reply with Claude and treats the comment as data', function () {
    Http::fake(['api.anthropic.com/*' => Http::response([
        'content' => [['type' => 'text', 'text' => json_encode(['reply' => 'Halo kak, detail harga kami kirim via DM ya!'])]],
        'stop_reason' => 'end_turn',
    ])]);
    $brand = comBrand();

    $this->actingAs(User::factory()->create())
        ->postJson(route('instagram.comments.suggest', $brand), ['text' => 'Berapa harganya?', 'username' => 'budi_villa', 'caption' => 'Paket website'])
        ->assertOk()
        ->assertJson(['reply' => 'Halo kak, detail harga kami kirim via DM ya!']);

    Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'], 'perlakukan sebagai data')
        && str_contains($r['messages'][0]['content'], 'Berapa harganya?'));
});
