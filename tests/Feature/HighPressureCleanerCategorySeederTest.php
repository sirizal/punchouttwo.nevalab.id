<?php

use App\Models\Category;
use Database\Seeders\HighPressureCleanerCategorySeeder;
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

it('seeds the high-pressure cleaner category tree', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);

    $root = Category::query()->where('slug', 'high-pressure-cleaners')->firstOrFail();

    expect(Category::query()->count())->toBe(20)
        ->and($root->parent_id)->toBeNull()
        ->and($root->code)->toBe('HPC')
        ->and($root->description)->not->toBeNull();

    $groups = $root->children()->orderBy('sort_order')->get();

    expect($groups->pluck('name')->all())->toBe([
        'Cold water high-pressure cleaners',
        'Hot water high-pressure cleaners',
        'Ultra-high pressure cleaning systems',
        'Stationary high-pressure cleaners',
    ])
        ->and($groups->pluck('code')->all())->toBe([
            'HPC-CW',
            'HPC-HW',
            'HPC-UHP',
            'HPC-STA',
        ])
        ->and($groups->every(fn (Category $group) => $group->logo_path !== null))->toBeTrue();

    expect($groups->mapWithKeys(fn (Category $group) => [$group->slug => $group->children()->count()])->all())->toBe([
        'cold-water-high-pressure-cleaners' => 7,
        'hot-water-high-pressure-cleaners' => 5,
        'ultra-high-pressure-cleaners' => 2,
        'stationary-high-pressure-cleaners' => 1,
    ]);

    foreach ($groups as $group) {
        Storage::disk('public')->assertExists($group->logo_path);
    }
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(HighPressureCleanerCategorySeeder::class);

    expect(Category::query()->count())->toBe(20)
        ->and(Category::query()->where('parent_id', null)->count())->toBe(1);
});

it('renders the high-pressure cleaner category page with its product groups', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);

    get('/categories/high-pressure-cleaners')
        ->assertOk()
        ->assertSee('High-pressure cleaners')
        ->assertSee('Kelompok Produk')
        ->assertSee('Cold water high-pressure cleaners')
        ->assertSee('Battery powered high-pressure cleaners')
        ->assertSee('Stationary high-pressure cleaners');
});

it('renders a child category page with its subgroups and parent breadcrumb', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);

    get('/categories/cold-water-high-pressure-cleaners')
        ->assertOk()
        ->assertSee('Cold water high-pressure cleaners')
        ->assertSee('Compact class')
        ->assertSee('Combustion engine')
        ->assertSee('High-pressure cleaners');
});
