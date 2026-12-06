<?php

use App\Models\Category;
use Database\Seeders\WetAndDryVacuumCategorySeeder;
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

it('seeds the wet and dry vacuum subcategories under their root', function () {
    $this->seed(WetAndDryVacuumCategorySeeder::class);

    $root = Category::query()->where('slug', 'wet-and-dry-vacuum-cleaners')->firstOrFail();

    expect($root->parent_id)->toBeNull()
        ->and($root->code)->toBe('WDV')
        ->and($root->description)->not->toBeNull();

    $children = $root->children()->orderBy('sort_order')->get();

    expect($children)->toHaveCount(3)
        ->and($children->pluck('name')->all())->toBe([
            'Standard class',
            'Ap class',
            'Safety vacuum cleaners',
        ])
        ->and($children->pluck('slug')->all())->toBe([
            'standard-class',
            'ap-class',
            'safety-vacuum-cleaners',
        ])
        ->and($children->pluck('code')->all())->toBe([
            'WDV-STANDARD',
            'WDV-AP',
            'WDV-SAFETY',
        ])
        ->and($children->every(fn (Category $child): bool => filled($child->description)))->toBeTrue()
        ->and($children->every(fn (Category $child): bool => $child->is_active))->toBeTrue();

    foreach ($children as $child) {
        expect($child->logo_path)->toBe("categories/wet-and-dry-vacuum-cleaners/{$child->slug}.jpg");

        Storage::disk('public')->assertExists($child->logo_path);
    }
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(WetAndDryVacuumCategorySeeder::class);
    $this->seed(WetAndDryVacuumCategorySeeder::class);

    $root = Category::query()->where('slug', 'wet-and-dry-vacuum-cleaners')->firstOrFail();

    expect($root->children()->count())->toBe(3)
        ->and(Category::query()->count())->toBe(4);
});

it('renders the wet and dry vacuum category page with its subcategories', function () {
    $this->seed(WetAndDryVacuumCategorySeeder::class);

    get('/categories/wet-and-dry-vacuum-cleaners')
        ->assertOk()
        ->assertSee('Wet and dry vacuum cleaners')
        ->assertSee('Kelompok Produk')
        ->assertSee('Standard class')
        ->assertSee('Ap class')
        ->assertSee('Safety vacuum cleaners');
});

it('renders a wet and dry vacuum subcategory page with the parent breadcrumb', function () {
    $this->seed(WetAndDryVacuumCategorySeeder::class);

    get('/categories/standard-class')
        ->assertOk()
        ->assertSee('Standard class')
        ->assertSee('Wet and dry vacuum cleaners');
});
