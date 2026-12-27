<?php

use App\Models\InstagramBrand;
use App\Models\InstagramCompetitor;
use App\Models\InstagramContentDraft;
use App\Models\InstagramWeeklyPlan;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

function cleanBrand(string $name = 'Exito Bali'): InstagramBrand
{
    return InstagramBrand::create(['name' => $name, 'language' => 'id']);
}

function cleanDraft(InstagramBrand $brand, array $attributes = []): InstagramContentDraft
{
    $draft = new InstagramContentDraft(['instagram_brand_id' => $brand->id]);
    $draft->forceFill(array_merge([
        'format' => 'single', 'topic' => 'T', 'hook' => 'H', 'script' => 'S', 'caption' => 'C',
        'status' => InstagramContentDraft::STATUS_DRAFT,
    ], $attributes))->save();

    return $draft->fresh();
}

function cleanPlan(InstagramBrand $brand): InstagramWeeklyPlan
{
    return $brand->weeklyPlans()->create(['week_start' => '2026-12-28', 'status' => 'ready', 'days' => []]);
}

it('deletes a single draft together with its files', function () {
    $brand = cleanBrand();
    $draft = cleanDraft($brand, ['media_paths' => ['instagram/drafts/x/1.jpg']]);
    Storage::disk('public')->put('instagram/drafts/x/1.jpg', 'img');

    $this->actingAs(User::factory()->create())
        ->delete(route('instagram.drafts.destroy', [$brand, $draft]))
        ->assertSessionHas('success', 'Draf dihapus.');

    expect(InstagramContentDraft::find($draft->id))->toBeNull();
    Storage::disk('public')->assertMissing('instagram/drafts/x/1.jpg');
});

it('refuses to delete a single draft while it is being published', function () {
    $brand = cleanBrand();
    $draft = cleanDraft($brand, ['publish_status' => 'queued']);

    $this->actingAs(User::factory()->create())
        ->delete(route('instagram.drafts.destroy', [$brand, $draft]))
        ->assertSessionHas('error');

    expect($draft->fresh())->not->toBeNull();
});

it('deletes a plan from the plan page', function () {
    $brand = cleanBrand();
    [$a, $b] = [cleanPlan($brand), cleanPlan($brand)];
    $this->actingAs(User::factory()->create());

    $this->delete(route('instagram.plans.destroy', [$brand, $a]))->assertRedirect(route('instagram.brands.show', $brand));

    expect(InstagramWeeklyPlan::pluck('id')->all())->toBe([$b->id]);
});

it('deletes a brand with everything in it only after the name is typed exactly', function () {
    $brand = cleanBrand();
    $brand->connectInstagram('1784', 'pt.exitobali', 'token', null, null);
    cleanDraft($brand, ['media_paths' => ['instagram/drafts/y/1.jpg']]);
    Storage::disk('public')->put('instagram/drafts/y/1.jpg', 'img');
    cleanPlan($brand);
    $brand->competitors()->create(['username' => 'saingan']);
    $this->actingAs(User::factory()->create());

    $this->delete(route('instagram.brands.destroy', $brand), ['confirm_name' => 'exito bali'])
        ->assertSessionHasErrors('confirm_name');
    expect($brand->fresh())->not->toBeNull();

    $this->delete(route('instagram.brands.destroy', $brand), ['confirm_name' => 'Exito Bali'])
        ->assertRedirect(route('instagram.index'));

    expect(InstagramBrand::count())->toBe(0)
        ->and(InstagramContentDraft::count())->toBe(0)
        ->and(InstagramWeeklyPlan::count())->toBe(0)
        ->and(InstagramCompetitor::count())->toBe(0);
    Storage::disk('public')->assertMissing('instagram/drafts/y/1.jpg');
});

it('shows the delete controls on the studio, plan and brand edit pages', function () {
    $brand = cleanBrand();
    cleanDraft($brand);
    $plan = cleanPlan($brand);
    $this->actingAs(User::factory()->create());

    $this->get(route('instagram.brands.show', $brand))->assertOk()->assertDontSee('Pilih semua');
    $this->get(route('instagram.plans.show', [$brand, $plan]))->assertOk()->assertSee('Hapus rencana ini');
    $this->get(route('instagram.brands.edit', $brand))->assertOk()->assertSee('Hapus profil brand');
});
