<?php

use App\Enums\ProductStatus;
use App\Filament\Products\Pages\ImportFromLink;
use App\Filament\Products\Resources\Products\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Support\CategoryHierarchy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    actingAs(User::factory()->admin()->create());
    filament()->setCurrentPanel('products');

    Storage::fake('public');

    Http::fake([
        's1.kaercher-media.com/*' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        '*' => Http::response(file_get_contents(base_path('tests/Fixtures/hd-5-11-p-product.html'))),
    ]);

    $this->unit = Unit::factory()->create(['name' => 'Pieces', 'symbol' => 'pcs']);
    $this->brand = Brand::factory()->create(['name' => 'Kärcher', 'slug' => 'karcher']);

    $root = Category::factory()->create(['name' => 'High-pressure cleaners']);
    $group = Category::factory()->create([
        'name' => 'Cold water high-pressure cleaners',
        'parent_id' => $root->id,
    ]);

    $this->leafCategory = Category::factory()->create([
        'name' => 'Portable',
        'parent_id' => $group->id,
    ]);
});

it('renders the import from link page', function () {
    get('/catalog/import-from-link')->assertOk();
});

it('shows an import from link action on the products list page', function () {
    get('/catalog/products')
        ->assertOk()
        ->assertSee('Import from Link');

    Livewire::test(ListProducts::class)
        ->assertActionExists(
            'importFromLink',
            fn ($action): bool => $action->getUrl() === ImportFromLink::getUrl(),
        );
});

it('previews a linked product without saving it', function () {
    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->set('data.selling_price', 4500000)
        ->call('preview')
        ->assertHasNoFormErrors()
        ->assertSet('previewData.category', 'High-pressure cleaners / Cold water high-pressure cleaners / Portable')
        ->assertSet('previewData.brand', 'Kärcher')
        ->assertSet('previewData.name', 'High-pressure cleaner HD 5/11 P')
        ->assertSet('previewData.slug', 'high-pressure-cleaner-hd-5-11-p')
        ->assertSet('previewData.sku', 'hd-5-11-p-15209600')
        ->assertSet('previewData.model_number', 'HD-5-11-P')
        ->assertSet('previewData.image_path', 'https://s1.kaercher-media.com/mam/15209600/mainproduct/74876/d0.jpg')
        ->assertSet('previewData.unit', 'pcs')
        ->assertSet('previewData.selling_price', 4500000.0)
        ->assertSee('Import to Database')
        ->assertSee('Voltage (V)');

    expect(Product::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('shows an error notification when the link cannot be parsed', function () {
    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://example.com/product.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->call('preview')
        ->assertSet('previewData', null)
        ->assertNotified();

    expect(Product::query()->count())->toBe(0);
});

it('lists only leaf categories labeled with their full hierarchy', function () {
    $sibling = Category::factory()->create([
        'name' => 'Another leaf',
        'parent_id' => $this->leafCategory->parent_id,
    ]);

    $options = CategoryHierarchy::options(leavesOnly: true);

    expect($options)->toHaveCount(2)
        ->and($options[$this->leafCategory->id])->toBe('High-pressure cleaners / Cold water high-pressure cleaners / Portable')
        ->and($options[$sibling->id])->toBe('High-pressure cleaners / Cold water high-pressure cleaners / Another leaf')
        ->and(array_keys($options))->toBe([$sibling->id, $this->leafCategory->id]);
});

it('requires a category before previewing', function () {
    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->call('preview')
        ->assertHasFormErrors(['category_id' => 'required']);

    expect(Product::query()->count())->toBe(0);
});

it('validates that a product link is required before previewing', function () {
    Livewire::test(ImportFromLink::class)
        ->call('preview')
        ->assertHasFormErrors(['url' => 'required']);

    expect(Product::query()->count())->toBe(0);
});

it('imports the previewed product with its image and specifications', function () {
    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->set('data.selling_price', 4500000)
        ->call('preview')
        ->call('import')
        ->assertHasNoFormErrors()
        ->assertSet('previewData', null)
        ->assertNotified('Product imported');

    $product = Product::query()->where('sku', 'hd-5-11-p-15209600')->firstOrFail();

    expect($product->name)->toBe('High-pressure cleaner HD 5/11 P')
        ->and($product->slug)->toBe('high-pressure-cleaner-hd-5-11-p')
        ->and($product->brand_id)->toBe($this->brand->id)
        ->and($product->category_id)->toBe($this->leafCategory->id)
        ->and($product->unit_id)->toBe($this->unit->id)
        ->and((float) $product->selling_price)->toBe(4500000.0)
        ->and($product->model_number)->toBe('HD-5-11-P')
        ->and($product->status)->toBe(ProductStatus::Active)
        ->and($product->image_path)->toBe('products/hd-5-11-p-15209600.jpg')
        ->and($product->metadata)->toMatchArray([
            'Voltage (V)' => '230',
            'Flow rate (l/h)' => '490',
            'Scope of supply' => 'Spray gun: EASY!Force; High-pressure hose length: 10 m; High-pressure hose specification: DN 6, 250 bar; Spray lance: 840 mm',
        ]);

    Storage::disk('public')->assertExists('products/hd-5-11-p-15209600.jpg');
});

it('refuses to import a product whose SKU already exists', function () {
    Product::factory()->create([
        'sku' => 'hd-5-11-p-15209600',
        'brand_id' => $this->brand->id,
        'category_id' => $this->leafCategory->id,
        'unit_id' => $this->unit->id,
    ]);

    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->call('preview')
        ->call('import')
        ->assertSet('previewData.sku', 'hd-5-11-p-15209600')
        ->assertNotified('Could not import the product');

    expect(Product::query()->where('sku', 'hd-5-11-p-15209600')->count())->toBe(1)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('requires a matching preview before importing', function () {
    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->call('import')
        ->assertSet('previewData', null)
        ->assertNotified('Preview the product link first');

    expect(Product::query()->count())->toBe(0);
});

it('falls back to the only brand when no Karcher brand exists', function () {
    $this->brand->delete();

    $brand = Brand::factory()->create(['name' => 'Generic Equipment', 'slug' => 'generic-equipment']);

    Livewire::test(ImportFromLink::class)
        ->set('data.url', 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html')
        ->set('data.category_id', $this->leafCategory->id)
        ->set('data.unit_id', $this->unit->id)
        ->call('preview')
        ->assertSet('previewData.brand', 'Generic Equipment')
        ->call('import')
        ->assertNotified('Product imported');

    expect(Product::query()->firstOrFail()->brand_id)->toBe($brand->id);
});
