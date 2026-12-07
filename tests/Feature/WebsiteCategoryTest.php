<?php

use App\Models\Project;
use App\Models\User;
use App\Services\MockupBrief;

/**
 * Kategori website resmi (config/website_categories.php) dipilih di form
 * Tambah Klien, disimpan terpisah dari "Jenis Website", dan ikut terbaca
 * oleh daftar proyek serta brief mockup.
 */
function websiteCategoryPayload(array $overrides = []): array
{
    return array_merge([
        'client_name' => 'Wayan Uji',
        'company_name' => 'Bali Dive Uji',
        'service_type' => ['website'],
        'project_name' => 'Website Bali Dive Uji',
        'website_category' => 'diving',
        'website_type' => 'Diving Center',
        'user_story' => 'Menjual paket diving ke wisatawan.',
        'website_features' => 'Beranda, paket, galeri, booking.',
        'has_client_assets' => '0',
    ], $overrides);
}

it('has the 14 official website categories with their website types', function () {
    $categories = config('website_categories');

    expect($categories)->toHaveCount(14)
        ->and($categories['hospitality']['types'])->toBe(['Hotel', 'Resort', 'Villa', 'Guest House'])
        ->and($categories['non_profit']['label'])->toBe('Non-Profit & Organization');
});

it('saves the chosen category and website type on a new website project', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('clients.store'), websiteCategoryPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $project = Project::where('name', 'Website Bali Dive Uji')->sole();

    expect($project->website_category)->toBe('diving')
        ->and($project->type)->toBe('Diving Center')
        ->and($project->websiteCategoryLabel())->toBe('Diving & Marine Tourism');
});

it('requires a category for website projects', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('clients.store'), websiteCategoryPayload(['website_category' => null]))
        ->assertSessionHasErrors('website_category');
});

it('rejects a category that is not in the official list', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('clients.store'), websiteCategoryPayload(['website_category' => 'casino']))
        ->assertSessionHasErrors('website_category');
});

it('does not require a category for SEO-only projects', function () {
    // Jalur SEO memicu job analisa kata kunci (memanggil API luar); cukup dicegah di test ini.
    \Illuminate\Support\Facades\Bus::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('clients.store'), websiteCategoryPayload([
            'service_type' => ['seo'],
            'website_category' => null,
            'website_type' => null,
            'seo_target_url' => 'https://balidiveuji.example',
            'seo_cms_platform' => 'wordpress',
        ]))
        ->assertSessionHasNoErrors();

    expect(Project::where('name', 'Website Bali Dive Uji')->sole()->website_category)->toBeNull();
});

it('filters the project list by category', function () {
    $user = User::factory()->create();
    Project::create(['name' => 'Proyek Hotel Uji', 'client_name' => 'A', 'code' => 'CAT-0001', 'status' => 'request', 'website_category' => 'hospitality', 'type' => 'Hotel']);
    Project::create(['name' => 'Proyek Sekolah Uji', 'client_name' => 'B', 'code' => 'CAT-0002', 'status' => 'request', 'website_category' => 'education', 'type' => 'Sekolah']);

    $this->actingAs($user)
        ->get(route('pages.projects', ['category' => 'hospitality']))
        ->assertOk()
        ->assertSee('Proyek Hotel Uji')
        ->assertDontSee('Proyek Sekolah Uji');
});

it('tells the mockup brief which category the website belongs to', function () {
    $project = Project::create(['name' => 'Villa Uji', 'client_name' => 'C', 'code' => 'CAT-0003', 'status' => 'request', 'website_category' => 'hospitality', 'type' => 'Villa']);

    expect(MockupBrief::dataProyek($project)[0])->toBe('Proyek: Villa Uji (kategori: Hospitality & Hotel, jenis: Villa)');
});
