<?php

use App\Filament\Products\Resources\Products\Pages\CreateProduct;
use App\Filament\Products\Resources\Products\Pages\EditProduct;
use App\Filament\Products\Resources\Products\Pages\ListProducts;
use App\Filament\Products\Resources\Products\ProductResource;
use App\Filament\Products\Resources\Products\Schemas\ProductForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    actingAs(User::factory()->admin()->create());
    filament()->setCurrentPanel('products');
});

it('renders the product list page', function () {
    Product::factory()->count(3)->create();

    Livewire::test(ListProducts::class)
        ->assertSuccessful();
});

it('shows the product main image in the table', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/imported.jpg', 'image');

    $product = Product::factory()->create(['image_path' => 'products/imported.jpg']);

    Livewire::test(ListProducts::class)
        ->assertTableColumnStateSet('image_path', 'products/imported.jpg', $product);
});

it('prefers the first gallery image in the table', function () {
    Storage::fake('public');

    $product = Product::factory()->create(['image_path' => 'products/main.jpg']);
    $product->images()->create(['image_path' => 'products/gallery.jpg', 'sort_order' => 0]);

    Livewire::test(ListProducts::class)
        ->assertTableColumnStateSet('image_path', 'products/gallery.jpg', $product->fresh());
});

it('hides cost, sellable and featured columns from the table', function () {
    Livewire::test(ListProducts::class)
        ->assertTableColumnExists('selling_price')
        ->assertTableColumnDoesNotExist('price')
        ->assertTableColumnDoesNotExist('is_sellable')
        ->assertTableColumnDoesNotExist('is_featured');
});

it('can create a product', function () {
    $brand = Brand::factory()->create();
    $category = Category::factory()->create(['code' => 'ELEC']);
    $unit = Unit::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => 'Cordless Drill 18V',
            'slug' => 'cordless-drill-18v',
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'price' => 2500000,
            'selling_price' => 3200000,
            'list_price' => 3500000,
            'quantity_on_hand' => 25,
            'model_number' => 'DRL-18V',
            'size' => '18V',
            'color' => 'Blue',
            'leadtime' => 4,
            'supply_city' => 'Jakarta',
            'is_sellable' => true,
            'status' => 'active',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('products', [
        'name' => 'Cordless Drill 18V',
        'sku' => 'ELEC-00001',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'quantity_on_hand' => 25,
        'selling_price' => 3200000,
        'model_number' => 'DRL-18V',
        'supply_city' => 'Jakarta',
        'is_sellable' => true,
        'status' => 'active',
    ]);
});

it('hides the sku on create and generates it on save', function () {
    $category = Category::factory()->create(['code' => 'TOOLS']);
    $unit = Unit::factory()->create();

    Livewire::test(CreateProduct::class)
        ->assertFormFieldDoesNotExist('sku')
        ->fillForm([
            'name' => 'Spanner 10 mm',
            'slug' => 'spanner-10-mm',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'price' => 50000,
            'selling_price' => 60000,
            'status' => 'active',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('products', [
        'name' => 'Spanner 10 mm',
        'sku' => 'TOOLS-00001',
    ]);
});

it('shows the sku disabled on edit', function () {
    $product = Product::factory()->create(['sku' => 'ELEC-00001']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertFormFieldIsDisabled('sku');
});

it('can update a product', function () {
    $product = Product::factory()->create();

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm([
            'price' => 2200000,
            'selling_price' => 2750000,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'price' => 2200000,
        'selling_price' => 2750000,
    ]);
});

it('offers a copy action on the edit page that opens create pre-filled', function () {
    $product = Product::factory()->create(['slug' => 'cordless-drill-18v']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertSuccessful()
        ->assertActionExists(
            'copy',
            fn ($action): bool => $action->getUrl() === ProductResource::getUrl('create', ['copy' => $product->id]),
        );
});

it('copies the product details into the create form without the SKU, prices or images', function () {
    $brand = Brand::factory()->create();
    $category = Category::factory()->create(['code' => 'ELEC']);
    $unit = Unit::factory()->create();

    $source = Product::factory()->create([
        'name' => 'Cordless Drill 18V',
        'slug' => 'cordless-drill-18v',
        'customer_sku' => 'CUST-001',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'description' => 'A drill that drills.',
        'model_number' => 'DRL-18V',
        'size' => '18V',
        'color' => 'Blue',
        'leadtime' => 4,
        'supply_city' => 'Jakarta',
        'image_path' => 'products/drill.jpg',
        'price' => 2500000,
        'selling_price' => 3200000,
        'list_price' => 3500000,
        'quantity_on_hand' => 25,
        'metadata' => ['voltage' => '18V', 'chuck' => '13mm'],
    ]);

    $component = Livewire::withQueryParams(['copy' => $source->id])
        ->test(CreateProduct::class)
        ->assertSuccessful();

    $data = $component->instance()->data;

    expect($data['name'])->toBe('Cordless Drill 18V')
        ->and($data['slug'])->toBe('cordless-drill-18v-copy')
        ->and($data['customer_sku'])->toBe('CUST-001')
        ->and((int) $data['brand_id'])->toBe($brand->id)
        ->and((int) $data['category_id'])->toBe($category->id)
        ->and((int) $data['unit_id'])->toBe($unit->id)
        ->and($data['description'])->toBe('A drill that drills.')
        ->and($data['model_number'])->toBe('DRL-18V')
        ->and($data['size'])->toBe('18V')
        ->and($data['color'])->toBe('Blue')
        ->and((int) $data['leadtime'])->toBe(4)
        ->and($data['supply_city'])->toBe('Jakarta')
        // KeyValue state is a list of {key, value} rows.
        ->and($data['metadata'])->toBe([
            ['key' => 'voltage', 'value' => '18V'],
            ['key' => 'chuck', 'value' => '13mm'],
        ]);

    // Images, cost and stock start blank so the copy is its own SKU.
    expect(blank($data['image_path']))->toBeTrue()
        ->and((float) ($data['price'] ?? 0))->toBe(0.0)
        ->and((float) ($data['selling_price'] ?? 0))->toBe(0.0)
        ->and((float) ($data['quantity_on_hand'] ?? 0))->toBe(0.0);

    // Status is chosen by the user, as on the normal create page.
    expect($data['status'])->toBeNull()
        ->and($data['is_sellable'])->toBeTrue()
        ->and($data['is_featured'])->toBeFalse();
});

it('creates a second product from a copied form with its own generated SKU', function () {
    $unit = Unit::factory()->create();
    $category = Category::factory()->create(['code' => 'ELEC']);

    $source = Product::factory()->create([
        'name' => 'Cordless Drill 18V',
        'slug' => 'cordless-drill-18v',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'metadata' => ['voltage' => '18V'],
    ]);

    // Fill in the prices the copy left blank, then save.
    Livewire::withQueryParams(['copy' => $source->id])
        ->test(CreateProduct::class)
        ->fillForm([
            'price' => 2500000,
            'selling_price' => 3200000,
            'status' => 'draft',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $copy = Product::query()->where('slug', 'cordless-drill-18v-copy')->firstOrFail();

    expect($copy->id)->not->toBe($source->id)
        ->and($copy->name)->toBe('Cordless Drill 18V')
        ->and($copy->sku)->not->toBe($source->sku)
        ->and($copy->brand_id)->toBe($source->brand_id)
        ->and($copy->category_id)->toBe($source->category_id)
        ->and($copy->unit_id)->toBe($source->unit_id)
        ->and($copy->metadata)->toBe(['voltage' => '18V'])
        ->and((float) $copy->price)->toBe(2500000.0)
        ->and($copy->status->value)->toBe('draft');
});

it('keeps generated copy slugs unique and ignores a stale copy id', function () {
    Product::factory()->create(['slug' => 'drill-copy']);
    Product::factory()->create(['slug' => 'drill-copy-2']);
    $source = Product::factory()->create(['slug' => 'drill']);

    expect(ProductForm::uniqueSlug('drill'))->toBe('drill-copy-3')
        ->and(ProductForm::uniqueSlug('drill-copy-3'))->toBe('drill-copy-3')
        ->and(ProductForm::uniqueSlug(null))->toBe('product-copy');

    // A soft-deleted product still holds its slug in the unique index.
    $trashed = Product::factory()->create(['slug' => 'saw-copy']);
    $trashed->delete();

    expect(ProductForm::uniqueSlug('saw'))->toBe('saw-copy-2');

    // An unknown id must not break the plain create form.
    $component = Livewire::withQueryParams(['copy' => 999999])->test(CreateProduct::class)->assertSuccessful();

    expect($component->instance()->data['name'])->toBeNull()
        ->and($component->instance()->data['slug'])->toBeNull();
});
