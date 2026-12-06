<?php

use App\Models\Category;
use Database\Seeders\ProfessionalCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('seeds the Kärcher professional categories as top-level categories with images', function () {
    Storage::fake('public');

    Http::fake([
        's1.kaercher-media.com/*' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->seed(ProfessionalCategorySeeder::class);

    expect(Category::query()->count())->toBe(14)
        ->and(Category::query()->whereNull('parent_id')->count())->toBe(14)
        ->and(Category::query()->orderBy('sort_order')->pluck('code')->all())
        ->toBe(['HPC', 'VAC', 'WDV', 'ROB', 'IVD', 'FSD', 'CPT', 'SWP', 'MUN', 'VWS', 'STM', 'DIC', 'CNT', 'AIR']);

    $category = Category::query()->where('slug', 'high-pressure-cleaners')->firstOrFail();

    expect($category->name)->toBe('High-pressure cleaners')
        ->and($category->logo_path)->toBe('categories/high-pressure-cleaners.jpg');

    Storage::disk('public')->assertExists('categories/high-pressure-cleaners.jpg');
});

it('is idempotent when seeded repeatedly', function () {
    Storage::fake('public');

    Http::fake([
        's1.kaercher-media.com/*' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->seed(ProfessionalCategorySeeder::class);
    $this->seed(ProfessionalCategorySeeder::class);

    expect(Category::query()->count())->toBe(14);
});
