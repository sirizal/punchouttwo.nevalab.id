<?php

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a product with default status draft', function () {
    $product = Product::factory()->create(['status' => ProductStatus::Draft, 'is_featured' => false]);

    expect($product->status)->toBe(ProductStatus::Draft)
        ->and($product->is_featured)->toBeFalse();
});

it('belongs to brand, category and unit', function () {
    $brand = Brand::factory()->create();
    $category = Category::factory()->create();
    $unit = Unit::factory()->create();

    $product = Product::factory()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit_id' => $unit->id,
    ]);

    expect($product->brand->is($brand))->toBeTrue()
        ->and($product->category->is($category))->toBeTrue()
        ->and($product->unit->is($unit))->toBeTrue();
});

it('orders images by sort order', function () {
    $product = Product::factory()->create();

    $product->images()->create(['image_path' => 'a.jpg', 'sort_order' => 2]);
    $product->images()->create(['image_path' => 'b.jpg', 'sort_order' => 1]);

    expect($product->images->pluck('image_path')->values()->all())->toBe(['b.jpg', 'a.jpg']);
});

it('enforces a unique sku', function () {
    Product::factory()->create(['sku' => 'SKU-001']);

    $this->expectException(QueryException::class);

    Product::factory()->create(['sku' => 'SKU-001']);
});

it('casts metadata to an array', function () {
    $product = Product::factory()->create(['metadata' => ['voltage' => '220V']]);

    expect($product->metadata)->toBe(['voltage' => '220V']);
});

it('soft deletes a product', function () {
    $product = Product::factory()->create();
    $product->delete();

    expect(Product::find($product->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id))->not->toBeNull();
});

it('stores cost, selling price and sales attributes on the product sku', function () {
    $product = Product::factory()->create([
        'price' => 100000,
        'selling_price' => 125000,
        'model_number' => 'MOD-1',
        'size' => '12 mm',
        'color' => 'Black',
        'customer_sku' => 'CUST-1',
        'leadtime' => 3,
        'supply_city' => 'Jakarta',
        'is_sellable' => false,
    ]);

    expect($product->price)->toBe('100000.00')
        ->and($product->selling_price)->toBe('125000.00')
        ->and($product->model_number)->toBe('MOD-1')
        ->and($product->size)->toBe('12 mm')
        ->and($product->color)->toBe('Black')
        ->and($product->customer_sku)->toBe('CUST-1')
        ->and($product->leadtime)->toBe(3)
        ->and($product->supply_city)->toBe('Jakarta')
        ->and($product->is_sellable)->toBeFalse();
});

it('scopes sellable and in stock products', function () {
    Product::factory()->create(['is_sellable' => true, 'quantity_on_hand' => 10]);
    Product::factory()->create(['is_sellable' => false, 'quantity_on_hand' => 5]);
    Product::factory()->create(['is_sellable' => true, 'quantity_on_hand' => 0]);

    expect(Product::query()->sellable()->count())->toBe(2)
        ->and(Product::query()->inStock()->count())->toBe(2)
        ->and(Product::query()->sellable()->inStock()->count())->toBe(1);
});

it('defaults a new product to sellable with a zero selling price', function () {
    $product = Product::query()->create([
        'name' => 'Bare Product',
        'slug' => 'bare-product',
        'sku' => 'BARE-1',
        'unit_id' => Unit::factory()->create()->id,
        'price' => 0,
    ]);

    expect($product->selling_price)->toBe('0.00')
        ->and($product->is_sellable)->toBeTrue();
});

it('generates a category-prefixed sku on create', function () {
    $category = Category::factory()->create(['code' => '11130']);

    $product = Product::factory()->create(['category_id' => $category->id, 'sku' => null]);

    expect($product->sku)->toBe('11130-00001');
});

it('increments the sku sequence within the same category', function () {
    $category = Category::factory()->create(['code' => '11130']);

    Product::factory()->create(['category_id' => $category->id, 'sku' => null]);
    $second = Product::factory()->create(['category_id' => $category->id, 'sku' => null]);

    expect($second->sku)->toBe('11130-00002');
});

it('keeps separate sequences per category', function () {
    $a = Category::factory()->create(['code' => 'AAA']);
    $b = Category::factory()->create(['code' => 'BBB']);

    Product::factory()->create(['category_id' => $a->id, 'sku' => null]);
    Product::factory()->create(['category_id' => $b->id, 'sku' => null]);

    expect(Product::generateSku($a->id))->toBe('AAA-00002')
        ->and(Product::generateSku($b->id))->toBe('BBB-00002');
});

it('falls back to a GEN prefix when the product has no category', function () {
    $product = Product::factory()->create(['category_id' => null, 'sku' => null]);

    expect($product->sku)->toBe('GEN-00001');
});

it('includes soft-deleted products when generating a sku so numbers are never reused', function () {
    $category = Category::factory()->create(['code' => '11130']);

    $first = Product::factory()->create(['category_id' => $category->id, 'sku' => null]);
    $first->delete();

    $second = Product::factory()->create(['category_id' => $category->id, 'sku' => null]);

    expect($first->sku)->toBe('11130-00001')
        ->and($second->sku)->toBe('11130-00002');
});

it('honours an explicit sku instead of generating one', function () {
    $product = Product::factory()->create(['sku' => 'CUSTOM-SKU-1']);

    expect($product->sku)->toBe('CUSTOM-SKU-1');
});
