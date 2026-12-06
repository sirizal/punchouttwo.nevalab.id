<?php

namespace Database\Seeders;

use App\Enums\BrandStatus;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class Hd512CProductSeeder extends Seeder
{
    /**
     * Seed the Kärcher HD 5/12 C product from its official description and specifications.
     */
    public function run(): void
    {
        $category = $this->compactClassCategory();
        $brand = $this->karcherBrand();
        $unit = $this->piecesUnit();

        Product::query()->updateOrCreate(
            ['sku' => 'hd-5-12-c-15209000'],
            [
                'name' => 'HD 5/12 C',
                'slug' => 'hd-5-12-c',
                'description' => 'HD 5/12 C adalah cold water high-pressure cleaner yang ringkas, ringan, dan serbaguna dengan mobilitas luar biasa, cocok untuk pengoperasian vertikal maupun horizontal. Mesin ini dilengkapi penyimpanan aksesori yang canggih, sementara kepala silinder kuningan dan automatic pressure relief memastikan masa pakai yang panjang. Paket peralatan juga mencakup EASY!Force high-pressure gun dan EASY!Lock quick-release fastener generasi baru. EASY!Force memanfaatkan gaya dorong balik dari jet bertekanan tinggi sehingga gaya pegangan menjadi nol, sedangkan EASY!Lock membuat penanganan lima kali lebih cepat dibandingkan sambungan sekrup konvensional tanpa mengurangi kekuatan atau ketahanannya. Pengoperasian yang ringan serta pemasangan dan pembongkaran yang hemat waktu menjadi standar dan mencerminkan konsep keseluruhan mesin yang sukses.',
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'model_number' => '1.520-900.0',
                'size' => '380 x 360 x 930 mm',
                'color' => 'Anthracite',
                'image_path' => null,
                'price' => 0,
                'selling_price' => 0,
                'quantity_on_hand' => 0,
                'is_sellable' => true,
                'status' => ProductStatus::Active,
                'is_featured' => false,
                'metadata' => $this->specifications(),
            ],
        );
    }

    private function compactClassCategory(): Category
    {
        $category = Category::query()->where('slug', 'cold-water-compact-class')->first();

        if ($category === null) {
            $this->call(HighPressureCleanerCategorySeeder::class);

            $category = Category::query()->where('slug', 'cold-water-compact-class')->firstOrFail();
        }

        return $category;
    }

    private function karcherBrand(): Brand
    {
        $brand = Brand::query()->whereIn('slug', ['karcher', 'kaercher'])->first()
            ?? Brand::query()->whereIn('name', ['Kärcher', 'Kaercher'])->first()
            ?? Brand::query()->create([
                'name' => 'Kärcher',
                'slug' => 'karcher',
                'description' => 'Kärcher — cleaning equipment from Germany.',
                'website' => 'https://www.kaercher.com',
                'country_of_origin' => 'DE',
                'status' => BrandStatus::Active,
                'is_featured' => true,
            ]);

        if ($brand->name === 'Kaercher') {
            $brand->update(['name' => 'Kärcher']);
        }

        return $brand;
    }

    private function piecesUnit(): Unit
    {
        return Unit::query()->firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'precision' => 0],
        );
    }

    /**
     * @return array<string, string>
     */
    private function specifications(): array
    {
        return [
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
            'Warna' => 'Anthracite',
            'Berat (dengan Aksesori)' => '24,4 kg',
            'Berat Termasuk Kemasan' => '26,8 kg',
            'Dimensi (P × L × T)' => '380 x 360 x 930 mm',
            'Isi Paket' => 'Spray gun EASY!Force; selang tekanan tinggi 10 m (DN 6, 200 bar); spray lance 840 mm',
            'Peralatan' => 'Fungsi deterjen: suction; pressure cut-off',
        ];
    }
}
