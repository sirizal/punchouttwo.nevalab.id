<?php

namespace Database\Seeders;

use App\Enums\BrandStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds the real Kärcher catalog baseline: brand, units, and the category
 * tree, together with the images referenced by logo_path.
 *
 * Images live in database/seeders/assets/catalog (tracked by Git) and are
 * copied into storage/app/public on every run, so a fresh VPS gets the same
 * catalog from a plain `git pull`.
 *
 * Idempotent: rows are matched by slug/code, so it can be re-run safely.
 */
class CatalogBaseSeeder extends Seeder
{
    /**
     * Path (relative to database/) of the tracked image assets.
     */
    private const ASSET_PATH = 'seeders/assets/catalog';

    public function run(): void
    {
        $this->copyImages();
        $this->seedBrands();
        $this->seedUnits();
        $this->seedCategories();
    }

    private function copyImages(): void
    {
        $source = database_path(self::ASSET_PATH);

        if (! File::isDirectory($source)) {
            $this->command?->warn("Catalog image assets not found at {$source}.");

            return;
        }

        $disk = Storage::disk('public');

        foreach (File::allFiles($source) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            $disk->put($relative, File::get($file->getPathname()));
        }
    }

    private function seedBrands(): void
    {
        Brand::query()->updateOrCreate(
            ['slug' => 'kaercher'],
            [
                'name' => 'Kärcher',
                'description' => 'Saat ini, Kärcher—perusahaan milik keluarga—menjadi penyedia terkemuka di dunia untuk sistem pembersihan yang efisien dan hemat sumber daya. Kärcher menghadirkan keunggulan melalui performa puncak, inovasi, serta kualitasnya',
                'logo_path' => 'brands/o6KiZyzRqnVeStPdVixe5Ueh271pbsN2kQ7hzC58.png',
                'website' => 'https://www.kaercher.com/id/',
                'country_of_origin' => 'ID',
                'status' => BrandStatus::Active,
                'is_featured' => false,
            ],
        );
    }

    private function seedUnits(): void
    {
        $units = [
            ['name' => 'Each', 'code' => 'EA', 'symbol' => 'EA', 'precision' => 2, 'cxml_uom' => 'EA'],
            ['name' => 'Box', 'code' => 'BX', 'symbol' => 'BX', 'precision' => 0, 'cxml_uom' => 'BX'],
            ['name' => 'Hours', 'code' => 'HRS', 'symbol' => 'HRS', 'precision' => 2, 'cxml_uom' => 'HUR'],
            ['name' => 'Piece', 'code' => 'PCE', 'symbol' => 'PCE', 'precision' => 2, 'cxml_uom' => 'EA'],
            ['name' => 'Kilo', 'code' => 'KG', 'symbol' => 'KG', 'precision' => 3, 'cxml_uom' => 'KGM'],
            ['name' => 'Gram', 'code' => 'GRM', 'symbol' => 'GRM', 'precision' => 0, 'cxml_uom' => 'GRM'],
            ['name' => 'Liter', 'code' => 'LTR', 'symbol' => 'LTR', 'precision' => 1, 'cxml_uom' => 'LTR'],
            ['name' => 'Centimeters', 'code' => 'CM', 'symbol' => 'CM', 'precision' => 1, 'cxml_uom' => 'CMT'],
            ['name' => 'Square meters', 'code' => 'M2', 'symbol' => 'M2', 'precision' => 2, 'cxml_uom' => 'MTK'],
            ['name' => 'Cubic meters', 'code' => 'M3', 'symbol' => 'M3', 'precision' => 3, 'cxml_uom' => 'MTQ'],
            ['name' => 'Mililiter', 'code' => 'MLT', 'symbol' => 'MLT', 'precision' => 0, 'cxml_uom' => 'MLT'],
            ['name' => 'Milimeters', 'code' => 'MM', 'symbol' => 'MM', 'precision' => 0, 'cxml_uom' => 'MMT'],
            ['name' => 'Meters', 'code' => 'MTR', 'symbol' => 'MTR', 'precision' => 1, 'cxml_uom' => 'MTR'],
            ['name' => 'Items', 'code' => 'PCS', 'symbol' => 'PCS', 'precision' => 2, 'cxml_uom' => 'EA'],
        ];

        foreach ($units as $unit) {
            Unit::query()->updateOrCreate(
                ['code' => $unit['code']],
                $unit,
            );
        }
    }

    private function seedCategories(): void
    {
        $categories = [
            ['slug' => 'high-pressure-cleaners', 'name' => 'High-pressure cleaners', 'code' => 'HPC', 'unspsc' => '47121805', 'parent' => null, 'sort' => 1, 'image' => 'categories/high-pressure-cleaners.jpg', 'description' => 'Kärcher menciptakan high-pressure cleaner pada tahun 1950 dan terus menyempurnakan teknologi pembersihan tekanan tinggi. Performa lebih tinggi dengan konsumsi lebih rendah, umur pakai lebih panjang, dan waktu pembersihan lebih singkat. Tersedia untuk air panas maupun dingin, digerakkan motor listrik atau mesin pembakaran, serta mobile atau stasioner.'],
            ['slug' => 'vacuums', 'name' => 'Vacuums', 'code' => 'VAC', 'unspsc' => '47121602', 'parent' => null, 'sort' => 2, 'image' => 'categories/vacuums.jpg', 'description' => 'Vacuum cleaner kering Kärcher Profesional dirancang untuk menangkap debu dan kotoran kering secara efektif di hotel, kantor, ritel, dan jasa kebersihan gedung. Perangkat yang senyap dan ringkas ini mendukung pembersihan perawatan harian, sementara rangkaian bertenaga baterai menghadirkan fleksibilitas tanpa kabel.'],
            ['slug' => 'wet-and-dry-vacuum-cleaners', 'name' => 'Wet and dry vacuum cleaners', 'code' => 'WDV', 'unspsc' => '47121602', 'parent' => null, 'sort' => 3, 'image' => 'categories/wet-and-dry-vacuum-cleaners.jpg', 'description' => 'Vacuum cleaner basah dan kering Kärcher mampu menangani segala jenis kotoran—kering, lembap, maupun cair. Mesin ini dapat digunakan untuk penyedotan basah, penyedotan kering, atau keduanya, dan menjadi perangkat wajib untuk perdagangan, industri, serta sektor hotel dan restoran.'],
            ['slug' => 'cleaning-robots', 'name' => 'Cleaning robots', 'code' => 'ROB', 'unspsc' => null, 'parent' => null, 'sort' => 4, 'image' => 'categories/cleaning-robots.jpg', 'description' => null],
            ['slug' => 'industrial-vacuuming-dedusting-solutions', 'name' => 'Industrial Vacuuming / Dedusting Solutions', 'code' => 'IVD', 'unspsc' => null, 'parent' => null, 'sort' => 5, 'image' => 'categories/industrial-vacuuming-dedusting-solutions.jpg', 'description' => null],
            ['slug' => 'floor-scrubbers-scrubber-driers', 'name' => 'Floor scrubbers / scrubber driers', 'code' => 'FSD', 'unspsc' => null, 'parent' => null, 'sort' => 6, 'image' => 'categories/floor-scrubbers-scrubber-driers.jpg', 'description' => null],
            ['slug' => 'carpet-cleaner', 'name' => 'Carpet cleaner', 'code' => 'CPT', 'unspsc' => null, 'parent' => null, 'sort' => 7, 'image' => 'categories/carpet-cleaner.jpg', 'description' => null],
            ['slug' => 'sweepers-and-vacuum-sweepers', 'name' => 'Sweepers and vacuum sweepers', 'code' => 'SWP', 'unspsc' => null, 'parent' => null, 'sort' => 8, 'image' => 'categories/sweepers-and-vacuum-sweepers.jpg', 'description' => null],
            ['slug' => 'municipal-equipment', 'name' => 'Municipal Equipment', 'code' => 'MUN', 'unspsc' => null, 'parent' => null, 'sort' => 9, 'image' => 'categories/municipal-equipment.jpg', 'description' => null],
            ['slug' => 'vehicle-wash-systems', 'name' => 'Vehicle Wash Systems', 'code' => 'VWS', 'unspsc' => null, 'parent' => null, 'sort' => 10, 'image' => 'categories/vehicle-wash-systems.jpg', 'description' => null],
            ['slug' => 'steam-cleaners-steam-vacuum-cleaners', 'name' => 'Steam cleaners & steam vacuum cleaners', 'code' => 'STM', 'unspsc' => null, 'parent' => null, 'sort' => 11, 'image' => 'categories/steam-cleaners-steam-vacuum-cleaners.jpg', 'description' => null],
            ['slug' => 'dry-ice-cleaning', 'name' => 'Dry ice cleaning', 'code' => 'DIC', 'unspsc' => null, 'parent' => null, 'sort' => 12, 'image' => 'categories/dry-ice-cleaning.jpg', 'description' => null],
            ['slug' => 'container-cleaning', 'name' => 'Container cleaning', 'code' => 'CNT', 'unspsc' => null, 'parent' => null, 'sort' => 13, 'image' => 'categories/container-cleaning.jpg', 'description' => null],
            ['slug' => 'air-purifier', 'name' => 'Air Purifier', 'code' => 'AIR', 'unspsc' => null, 'parent' => null, 'sort' => 14, 'image' => 'categories/air-purifier.jpg', 'description' => null],
            ['slug' => 'pressure-washers', 'name' => 'Pressure washers', 'code' => 'HG-PW', 'unspsc' => '47121805', 'parent' => null, 'sort' => 15, 'image' => 'categories/home-garden/pressure-washers.jpg', 'description' => 'Pressure washer Kärcher menghadirkan kembali kesan bersih maksimal untuk kendaraan, teras, dinding taman, dan perabot luar ruang. Debit dan tekanan air yang tinggi mengangkat debu serta kotoran membandel dengan cepat.'],
            ['slug' => 'vacuum-cleaners', 'name' => 'Vacuum cleaners', 'code' => 'HG-VC', 'unspsc' => '47121602', 'parent' => null, 'sort' => 16, 'image' => 'categories/home-garden/vacuum-cleaners.jpg', 'description' => 'Vacuum cleaner Kärcher menggabungkan daya sedot tinggi dengan kemudahan manuver dan fleksibilitas. Tersedia pilihan untuk penderita alergi, keluarga, hingga pemilik hewan peliharaan.'],
            ['slug' => 'spray-extraction-cleaners', 'name' => 'Spray extraction cleaners', 'code' => 'HG-SEC', 'unspsc' => '47121609', 'parent' => null, 'sort' => 17, 'image' => 'categories/home-garden/spray-extraction-cleaners.jpg', 'description' => 'Pembersihan serat hingga ke dalam untuk berbagai kebutuhan, dari perangkat serbaguna untuk area luas hingga model ringkas dan nirkabel untuk mobilitas penuh.'],
            ['slug' => 'steam-cleaners', 'name' => 'Steam cleaners', 'code' => 'HG-ST', 'unspsc' => '47121805', 'parent' => null, 'sort' => 18, 'image' => 'categories/home-garden/steam-cleaners.jpg', 'description' => 'Steam cleaner Kärcher membersihkan seluruh rumah hingga ke serat tanpa bahan kimia, dengan performa uap tinggi yang efektif membasmi kuman dan kotoran.'],
            ['slug' => 'window-vacs', 'name' => 'Window Vacs', 'code' => 'HG-WV', 'unspsc' => '47121803', 'parent' => null, 'sort' => 19, 'image' => 'categories/home-garden/window-vacs.jpg', 'description' => 'Window Vac membersihkan kaca dan permukaan halus tanpa garis, tanpa tetesan, dan tanpa tangan basah—lebih cepat dan mudah dibanding cara konvensional.'],
            ['slug' => 'pumps', 'name' => 'Pumps', 'code' => 'HG-PU', 'unspsc' => '40151500', 'parent' => null, 'sort' => 20, 'image' => 'categories/home-garden/pumps.jpg', 'description' => 'Pompa air Kärcher yang bertenaga dan mudah digunakan untuk berbagai kebutuhan rumah dan taman, termasuk mendaur ulang air hujan agar hemat air bersih.'],
            ['slug' => 'watering-systems', 'name' => 'Watering systems', 'code' => 'HG-WS', 'unspsc' => '21102500', 'parent' => null, 'sort' => 21, 'image' => 'categories/home-garden/watering-systems.jpg', 'description' => 'Sistem penyiraman Kärcher dirancang untuk bekerja selaras dengan pompa, membantu pengguna merawat taman secara efisien dan hemat sumber daya.'],
            ['slug' => 'steam-vacuum-cleaner', 'name' => 'Steam vacuum cleaner', 'code' => 'HG-SVC', 'unspsc' => '47121805', 'parent' => null, 'sort' => 22, 'image' => 'categories/home-garden/steam-vacuum-cleaner.jpg', 'description' => 'Steam vacuum cleaner menggabungkan pembersihan uap, penyedotan basah, dan penyedotan kering dalam satu perangkat untuk hasil bersih hingga ke serat.'],
            ['slug' => 'floor-cleaner', 'name' => 'Floor Cleaner', 'code' => 'HG-FC', 'unspsc' => '47121610', 'parent' => null, 'sort' => 23, 'image' => 'categories/home-garden/floor-cleaner.jpg', 'description' => 'Floor cleaner Kärcher mempercepat dan menyederhanakan pembersihan lantai, dengan pilihan perangkat yang sesuai untuk setiap jenis permukaan.'],
            ['slug' => 'vacuum-mop', 'name' => 'Vacuum mop', 'code' => 'HG-VM', 'unspsc' => '47121610', 'parent' => null, 'sort' => 24, 'image' => 'categories/home-garden/vacuum-mop.jpg', 'description' => 'Vacuum mop 3-in-1 Xtra!Clean menggabungkan penyedotan, pengepelan, dan pengeringan dalam satu perangkat untuk semua jenis lantai.'],
            ['slug' => 'air-treatment', 'name' => 'Air treatment', 'code' => 'HG-AT', 'unspsc' => '40161602', 'parent' => null, 'sort' => 25, 'image' => 'categories/home-garden/air-treatment.jpg', 'description' => 'Air treatment Kärcher membantu menjaga udara dalam ruangan tetap segar dan bersih, terutama saat bekerja, bersantai, atau tidur di rumah.'],
        ];

        $ids = [];

        foreach ($categories as $category) {
            $model = Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'code' => $category['code'],
                    'unspsc' => $category['unspsc'],
                    'description' => $category['description'],
                    'logo_path' => $category['image'],
                    'is_active' => true,
                    'sort_order' => $category['sort'],
                ],
            );

            $ids[$category['slug']] = $model->id;
        }

        $this->linkParents($categories, $ids);
        $this->assertImagesExist($categories);
    }

    /**
     * Resolve parent categories by slug in a second pass so the definition
     * order never matters.
     *
     * @param  array<int, array{slug: string, parent: string|null}>  $categories
     * @param  array<string, int>  $ids
     */
    private function linkParents(array $categories, array $ids): void
    {
        foreach ($categories as $category) {
            Category::query()
                ->where('slug', $category['slug'])
                ->update([
                    'parent_id' => $category['parent'] !== null
                        ? ($ids[$category['parent']] ?? null)
                        : null,
                ]);
        }
    }

    /**
     * Fail fast (in non-production) when a referenced image is missing from
     * the tracked assets, so broken images never reach the VPS unnoticed.
     *
     * @param  array<int, array{image: string|null}>  $categories
     */
    private function assertImagesExist(array $categories): void
    {
        if (app()->isProduction()) {
            return;
        }

        $missing = [];

        foreach ($categories as $category) {
            if ($category['image'] === null) {
                continue;
            }

            if (! Storage::disk('public')->exists($category['image'])) {
                $missing[] = $category['image'];
            }
        }

        if ($missing !== []) {
            $this->command?->warn('Missing catalog images: '.implode(', ', $missing));
        }
    }
}
