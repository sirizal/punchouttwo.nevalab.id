<?php

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Product;
use Database\Seeders\Hd512CProductSeeder;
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

it('seeds the HD 5/12 C product with its description and specifications', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(Hd512CProductSeeder::class);

    $product = Product::query()->where('sku', 'hd-5-12-c-15209000')->firstOrFail();

    expect($product->name)->toBe('HD 5/12 C')
        ->and($product->slug)->toBe('hd-5-12-c')
        ->and($product->status)->toBe(ProductStatus::Active)
        ->and($product->is_sellable)->toBeTrue()
        ->and($product->model_number)->toBe('1.520-900.0')
        ->and($product->size)->toBe('380 x 360 x 930 mm')
        ->and($product->color)->toBe('Anthracite')
        ->and($product->category->slug)->toBe('cold-water-compact-class')
        ->and($product->brand->name)->toBe('Kärcher')
        ->and($product->unit->code)->toBe('PCS')
        ->and($product->description)->toContain('EASY!Force')
        ->and($product->metadata)->toMatchArray([
            'Jumlah Fasa Arus' => '1 Ph',
            'Tegangan' => '230 V',
            'Frekuensi' => '50 Hz',
            'Laju Aliran' => '500 l/h',
            'Suhu Masuk' => '60 °C',
            'Tekanan Kerja' => '120 bar / 12 MPa',
            'Tekanan Maksimum' => '175 bar / 17,5 MPa',
            'Daya Tersambung' => '2,5 kW',
            'Kabel Daya' => '5 m',
            'Ukuran Nozzle' => '35 mm',
            'Inlet Air' => '3/4 inci',
            'Berat (dengan Aksesori)' => '24,4 kg',
            'Berat Termasuk Kemasan' => '26,8 kg',
            'Dimensi (P × L × T)' => '380 x 360 x 930 mm',
        ]);
});

it('reuses an existing Karcher brand and normalizes its name', function () {
    Brand::factory()->create(['name' => 'Kaercher', 'slug' => 'kaercher']);

    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(Hd512CProductSeeder::class);

    $product = Product::query()->where('sku', 'hd-5-12-c-15209000')->firstOrFail();

    expect(Brand::query()->count())->toBe(1)
        ->and($product->brand->name)->toBe('Kärcher')
        ->and($product->brand->slug)->toBe('kaercher');
});

it('is idempotent when seeded repeatedly', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(Hd512CProductSeeder::class);
    $this->seed(Hd512CProductSeeder::class);

    expect(Product::query()->count())->toBe(1)
        ->and(Product::query()->where('sku', 'hd-5-12-c-15209000')->count())->toBe(1);
});

it('renders the product page with the description and specifications', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(Hd512CProductSeeder::class);

    get('/products/hd-5-12-c')
        ->assertOk()
        ->assertSee('HD 5/12 C')
        ->assertSee('Deskripsi Produk')
        ->assertSee('Spesifikasi')
        ->assertSee('EASY!Force')
        ->assertSee('230 V')
        ->assertSee('175 bar / 17,5 MPa')
        ->assertSee('Harga belum tersedia')
        ->assertSee('Tambah ke Keranjang');
});

it('lists the product on the compact class category page', function () {
    $this->seed(HighPressureCleanerCategorySeeder::class);
    $this->seed(Hd512CProductSeeder::class);

    get('/categories/cold-water-compact-class')
        ->assertOk()
        ->assertSee('HD 5/12 C')
        ->assertSee('Harga belum tersedia');
});
