<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class WetAndDryVacuumCategorySeeder extends Seeder
{
    /**
     * Seed the Wet and dry vacuum cleaners subcategories from the Kärcher Professional page.
     */
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('categories/wet-and-dry-vacuum-cleaners');

        $root = Category::query()->updateOrCreate(
            ['slug' => 'wet-and-dry-vacuum-cleaners'],
            [
                'name' => 'Wet and dry vacuum cleaners',
                'code' => 'WDV',
                'description' => 'Vacuum cleaner basah dan kering Kärcher mampu menangani segala jenis kotoran—kering, lembap, maupun cair. Mesin ini dapat digunakan untuk penyedotan basah, penyedotan kering, atau keduanya, dan menjadi perangkat wajib untuk perdagangan, industri, serta sektor hotel dan restoran.',
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => 3,
            ],
        );

        foreach ($this->subcategories() as $index => $subcategory) {
            $logoPath = $this->storeImage($subcategory['slug'], $subcategory['image_url']);

            Category::query()->updateOrCreate(
                ['slug' => $subcategory['slug']],
                [
                    'name' => $subcategory['name'],
                    'code' => $subcategory['code'],
                    'description' => $subcategory['description'],
                    'logo_path' => $logoPath,
                    'parent_id' => $root->id,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }
    }

    /**
     * Download a category image from the Kärcher site if it is not stored yet.
     */
    private function storeImage(string $slug, string $url): ?string
    {
        $path = "categories/wet-and-dry-vacuum-cleaners/{$slug}.jpg";
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            return $path;
        }

        try {
            $response = Http::timeout(15)->get($url);

            if ($response->successful()) {
                $disk->put($path, $response->body());

                return $path;
            }
        } catch (Throwable) {
            // Keep the category usable even when the image cannot be downloaded.
        }

        return null;
    }

    /**
     * @return array<int, array{name: string, slug: string, code: string, description: string, image_url: string}>
     */
    private function subcategories(): array
    {
        return [
            [
                'name' => 'Standard class',
                'slug' => 'standard-class',
                'code' => 'WDV-STANDARD',
                'description' => 'Vacuum cleaner kelas standar dirancang khusus untuk kotoran kasar dan volume cairan besar. Mesin yang sangat kokoh, tahan lama, dan mudah digunakan ini dipakai setiap hari oleh penyedia jasa kebersihan.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/620x310_NT_70_3.jpg',
            ],
            [
                'name' => 'Ap class',
                'slug' => 'ap-class',
                'code' => 'WDV-AP',
                'description' => 'Vacuum cleaner serbaguna kelas Ap mengangkat kotoran cair dan lembap serta debu sedang. Berkat pembersihan filter semi-otomatis, filter tetap bersih dan daya sedot tetap tinggi untuk sesi kerja yang panjang dan efisien.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/NT_22_1_Ap_Bp_L_caretaker_BSC_app_03.jpg',
            ],
            [
                'name' => 'Safety vacuum cleaners',
                'slug' => 'safety-vacuum-cleaners',
                'code' => 'WDV-SAFETY',
                'description' => 'Vacuum cleaner keselamatan Kärcher melindungi kesehatan operator dari debu halus yang terhirup atau debu berbahaya bagi kesehatan seperti debu asbes, dengan sertifikasi filter untuk debu kelas M dan H.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Produktklasse_Sicherheitssauger.jpg',
            ],
        ];
    }
}
