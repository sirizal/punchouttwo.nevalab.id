<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
use Database\Seeders\CatalogBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

it('seeds the brand, units, and category tree with images', function () {
    $this->seed(CatalogBaseSeeder::class);

    $brand = Brand::query()->firstOrFail();

    expect(Brand::query()->count())->toBe(1)
        ->and($brand->slug)->toBe('kaercher')
        ->and($brand->logo_path)->toBe('brands/o6KiZyzRqnVeStPdVixe5Ueh271pbsN2kQ7hzC58.png')
        ->and(Unit::query()->count())->toBe(14)
        ->and(Unit::query()->where('code', 'PCS')->value('cxml_uom'))->toBe('EA')
        ->and(Category::query()->count())->toBe(25)
        ->and(Category::query()->whereNull('parent_id')->count())->toBe(25);

    Storage::disk('public')->assertExists($brand->logo_path);
    Storage::disk('public')->assertExists('categories/home-garden/pressure-washers.jpg');
});

it('seeds only top-level categories', function () {
    $this->seed(CatalogBaseSeeder::class);

    expect(Category::query()->whereNotNull('parent_id')->count())->toBe(0);
});

it('seeds the home and garden categories as root categories', function () {
    $this->seed(CatalogBaseSeeder::class);

    $slugs = [
        'pressure-washers',
        'vacuum-cleaners',
        'spray-extraction-cleaners',
        'steam-cleaners',
        'window-vacs',
        'pumps',
        'watering-systems',
        'steam-vacuum-cleaner',
        'floor-cleaner',
        'vacuum-mop',
        'air-treatment',
    ];

    foreach ($slugs as $slug) {
        $category = Category::query()->where('slug', $slug)->firstOrFail();

        expect($category->parent_id)->toBeNull()
            ->and($category->unspsc)->not->toBeNull()
            ->and($category->logo_path)->toBe("categories/home-garden/{$slug}.jpg");

        Storage::disk('public')->assertExists($category->logo_path);
    }

    expect(Category::query()->where('slug', 'wet-and-dry-vacuum-cleaners')->count())->toBe(1);
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(CatalogBaseSeeder::class);
    $this->seed(CatalogBaseSeeder::class);

    expect(Brand::query()->count())->toBe(1)
        ->and(Unit::query()->count())->toBe(14)
        ->and(Category::query()->count())->toBe(25);
});
