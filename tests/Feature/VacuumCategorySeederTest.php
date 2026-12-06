<?php

use App\Models\Category;
use Database\Seeders\VacuumCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    Http::fake([
        's1.kaercher-media.com/*' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
    ]);
});

it('seeds the vacuum subcategories under the vacuums root', function () {
    $this->seed(VacuumCategorySeeder::class);

    $root = Category::query()->where('slug', 'vacuums')->firstOrFail();

    expect($root->parent_id)->toBeNull()
        ->and($root->code)->toBe('VAC')
        ->and($root->description)->not->toBeNull();

    $children = $root->children()->orderBy('sort_order')->get();

    expect($children)->toHaveCount(5)
        ->and($children->pluck('name')->all())->toBe([
            'Dry vacuum cleaners',
            'Upright brush type vacuum cleaners',
            'Carpet vacuum sweeper',
            'Battery-powered dry vacuum cleaners',
            'Battery-powered upright brush type vacuum cleaners',
        ])
        ->and($children->pluck('slug')->all())->toBe([
            'dry-vacuum-cleaners',
            'upright-brush-type-vacuum-cleaners',
            'carpet-vacuum-sweeper',
            'battery-powered-dry-vacuum-cleaners',
            'battery-powered-upright-brush-type-vacuum-cleaners',
        ])
        ->and($children->pluck('code')->all())->toBe([
            'VAC-DRY',
            'VAC-UPRIGHT-BRUSH',
            'VAC-CARPET-SWEEPER',
            'VAC-BATTERY-DRY',
            'VAC-BATTERY-UPRIGHT-BRUSH',
        ])
        ->and($children->every(fn (Category $child): bool => filled($child->description)))->toBeTrue()
        ->and($children->every(fn (Category $child): bool => $child->is_active))->toBeTrue();

    foreach ($children as $child) {
        expect($child->logo_path)->toBe("categories/vacuums/{$child->slug}.jpg");

        Storage::disk('public')->assertExists($child->logo_path);
    }
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(VacuumCategorySeeder::class);
    $this->seed(VacuumCategorySeeder::class);

    $root = Category::query()->where('slug', 'vacuums')->firstOrFail();

    expect($root->children()->count())->toBe(5)
        ->and(Category::query()->count())->toBe(6);
});

it('renders the vacuums category page with its subcategories', function () {
    $this->seed(VacuumCategorySeeder::class);

    get('/categories/vacuums')
        ->assertOk()
        ->assertSee('Vacuums')
        ->assertSee('Kelompok Produk')
        ->assertSee('Dry vacuum cleaners')
        ->assertSee('Upright brush type vacuum cleaners')
        ->assertSee('Carpet vacuum sweeper')
        ->assertSee('Battery-powered dry vacuum cleaners')
        ->assertSee('Battery-powered upright brush type vacuum cleaners');
});

it('renders a vacuum subcategory page with the parent breadcrumb', function () {
    $this->seed(VacuumCategorySeeder::class);

    get('/categories/dry-vacuum-cleaners')
        ->assertOk()
        ->assertSee('Dry vacuum cleaners')
        ->assertSee('Vacuums');
});
