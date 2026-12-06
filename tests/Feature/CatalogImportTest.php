<?php

use App\Filament\Products\Pages\ImportCatalog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Products\CatalogImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    actingAs(User::factory()->admin()->create());
    filament()->setCurrentPanel('products');
});

function writeCatalogCsv(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'cat-').'.csv';
    $handle = fopen($path, 'w');

    foreach ($rows as $row) {
        fputcsv($handle, $row, ',', '"', '\\');
    }

    fclose($handle);

    return $path;
}

it('validates and commits units', function () {
    $path = writeCatalogCsv([
        ['name', 'code', 'symbol'],
        ['Piece', 'PCS', 'pcs'],
        ['Box', 'BOX', 'box'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'unit');

    expect($preview['valid'])->toBe(2)
        ->and($preview['invalid'])->toBe(0);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'unit');

    expect(Unit::where('code', 'PCS')->firstOrFail()->name)->toBe('Piece')
        ->and(Unit::where('code', 'BOX')->exists())->toBeTrue();

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'unit');

    expect(Unit::where('code', 'PCS')->count())->toBe(1);

    unlink($path);
});

it('validates and commits brands', function () {
    $path = writeCatalogCsv([
        ['name', 'website', 'country_of_origin', 'status', 'is_featured'],
        ['Acme', 'https://acme.test', 'US', 'active', '1'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'brand');

    expect($preview['valid'])->toBe(1);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'brand');

    $brand = Brand::where('slug', 'acme')->firstOrFail();

    expect($brand->country_of_origin)->toBe('US')
        ->and($brand->status->value)->toBe('active')
        ->and($brand->is_featured)->toBeTrue();

    unlink($path);
});

it('validates and commits categories with a parent', function () {
    Category::factory()->create(['code' => 'ELEC', 'name' => 'Electronics', 'slug' => 'electronics']);

    $path = writeCatalogCsv([
        ['name', 'code', 'parent_code'],
        ['Laptops', 'LAP', 'ELEC'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'category');

    expect($preview['valid'])->toBe(1);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'category');

    $category = Category::where('code', 'LAP')->firstOrFail();

    expect($category->parent->code)->toBe('ELEC')
        ->and($category->is_active)->toBeTrue();

    unlink($path);
});

it('validates and commits products with resolved references', function () {
    $brand = Brand::factory()->create(['slug' => 'acme', 'name' => 'Acme']);
    $category = Category::factory()->create(['code' => 'ELEC', 'name' => 'Electronics', 'slug' => 'electronics']);
    $unit = Unit::factory()->create(['code' => 'PCS', 'name' => 'Piece']);

    $path = writeCatalogCsv([
        ['name', 'sku', 'brand', 'category', 'unit', 'price', 'selling_price', 'quantity_on_hand', 'size', 'supply_city', 'is_sellable', 'status'],
        ['Laptop 14', 'LAP-001', 'Acme', 'ELEC', 'PCS', '15000000', '18500000', '5', '14 inch', 'Jakarta', '1', 'active'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'product');

    expect($preview['valid'])->toBe(1);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'product');

    $product = Product::where('sku', 'LAP-001')->firstOrFail();

    expect($product->brand_id)->toBe($brand->id)
        ->and($product->category_id)->toBe($category->id)
        ->and($product->unit_id)->toBe($unit->id)
        ->and((float) $product->price)->toBe(15000000.0)
        ->and((float) $product->selling_price)->toBe(18500000.0)
        ->and((float) $product->quantity_on_hand)->toBe(5.0)
        ->and($product->size)->toBe('14 inch')
        ->and($product->supply_city)->toBe('Jakarta')
        ->and($product->is_sellable)->toBeTrue()
        ->and($product->status->value)->toBe('active');

    unlink($path);
});

it('flags missing required fields and unknown references', function () {
    Unit::factory()->create(['code' => 'PCS', 'name' => 'Piece']);

    $path = writeCatalogCsv([
        ['name', 'sku', 'unit', 'price'],
        ['No Sku But Named', '', 'PCS', '100'],
        ['Bad Unit', 'SKU-2', 'NOPE', '100'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'product');

    expect($preview['valid'])->toBe(1)
        ->and($preview['invalid'])->toBe(1);

    $messages = array_column($preview['errors'], 'message');

    expect(implode(' ', $messages))
        ->toContain('Unit "NOPE" could not be found');

    unlink($path);
});

it('generates a sku when the product row has none', function () {
    $category = Category::factory()->create(['code' => '11130', 'name' => 'Graffiti Removal']);
    $unit = Unit::factory()->create(['code' => 'PCS', 'name' => 'Piece']);

    $path = writeCatalogCsv([
        ['name', 'sku', 'category', 'unit', 'price', 'status'],
        ['Graffiti Wipes', '', '11130', 'PCS', '25000', 'active'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'product');

    expect($preview['valid'])->toBe(1);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'product');

    $this->assertDatabaseHas('products', [
        'name' => 'Graffiti Wipes',
        'sku' => '11130-00001',
        'category_id' => $category->id,
    ]);

    unlink($path);
});

it('flags duplicate keys in the same file', function () {
    $path = writeCatalogCsv([
        ['name', 'code'],
        ['Piece', 'PCS'],
        ['Pieces', 'PCS'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'unit');

    expect($preview['valid'])->toBe(1)
        ->and($preview['invalid'])->toBe(1)
        ->and($preview['errors'][0]['message'])->toContain('Duplicate');

    unlink($path);
});

it('previews and commits through the import page', function () {
    $file = UploadedFile::fake()->createWithContent('units.csv', "name,code,symbol\nPiece,PCS,pcs\nBox,BOX,box\n");

    $component = Livewire::test(ImportCatalog::class)
        ->set('data.type', 'unit')
        ->set('data.file', $file)
        ->call('preview');

    $component
        ->assertSet('previewSummary.valid', 2)
        ->assertSet('previewSummary.invalid', 0);

    $component->call('import');

    expect(Unit::where('code', 'PCS')->exists())->toBeTrue()
        ->and(Unit::where('code', 'BOX')->exists())->toBeTrue();
});

it('rejects an unknown catalog type', function () {
    expect(fn () => app(CatalogImportService::class)->bulkValidate('/tmp/nope.csv', 'widget'))
        ->toThrow(InvalidArgumentException::class, 'Unknown catalog type "widget".');
});

it('opens the catalog import page preselected to categories', function () {
    Livewire::withQueryParams(['type' => 'category'])
        ->test(ImportCatalog::class)
        ->assertSet('data.type', 'category');
});

it('shows an import csv action on the categories list page', function () {
    \Pest\Laravel\get('/catalog/categories')
        ->assertOk()
        ->assertSee('Import CSV');
});

it('imports categories from a CSV through the service', function () {
    Category::factory()->create(['code' => 'PARENT', 'name' => 'Parent', 'slug' => 'parent']);

    $path = writeCatalogCsv([
        ['name', 'code', 'parent_code'],
        ['Child A', 'CH-A', 'PARENT'],
        ['Child B', 'CH-B', 'PARENT'],
    ]);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'category');

    expect($preview['valid'])->toBe(2)
        ->and($preview['invalid'])->toBe(0);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'category');

    unlink($path);

    expect(Category::where('code', 'CH-A')->firstOrFail()->parent->code)->toBe('PARENT')
        ->and(Category::where('code', 'CH-B')->exists())->toBeTrue();
});

it('imports a semicolon-delimited categories CSV', function () {
    Category::factory()->create(['code' => '11200', 'name' => 'Cleaning Equipment', 'slug' => 'cleaning-equipment']);

    $path = tempnam(sys_get_temp_dir(), 'cat-semi-').'.csv';
    $handle = fopen($path, 'w');
    fputcsv($handle, ['name', 'code', 'unspsc', 'parent_code', 'description', 'is_active', 'sort_order'], ';', '"', '\\');
    fputcsv($handle, ['Scrubber Driers', '11220', '47121605', '11200', '', '1', '0'], ';', '"', '\\');
    fputcsv($handle, ['Vacuums - Industrial', '11224', '47121604', '11200', '', '1', '0'], ';', '"', '\\');
    fclose($handle);

    $preview = app(CatalogImportService::class)->bulkValidate($path, 'category');

    expect($preview['valid'])->toBe(2)
        ->and($preview['invalid'])->toBe(0);

    app(CatalogImportService::class)->bulkCommit($preview['rows'], 'category');

    unlink($path);

    $category = Category::where('code', '11220')->firstOrFail();

    expect($category->name)->toBe('Scrubber Driers')
        ->and($category->unspsc)->toBe('47121605')
        ->and($category->parent->code)->toBe('11200');
});
