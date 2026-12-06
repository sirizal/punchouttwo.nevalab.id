<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfessionalCategorySeeder extends Seeder
{
    /**
     * Seed the Kärcher Professional product-group categories.
     */
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('categories');

        foreach ($this->definitions() as $index => $definition) {
            $logoPath = $this->storeImage($definition['slug'], $definition['image_url']);

            Category::query()->updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'code' => $definition['code'],
                    'logo_path' => $logoPath,
                    'parent_id' => null,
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
        $path = "categories/{$slug}.jpg";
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
     * @return array<int, array{name: string, slug: string, code: string, image_url: string}>
     */
    private function definitions(): array
    {
        return [
            [
                'name' => 'High-pressure cleaners',
                'slug' => 'high-pressure-cleaners',
                'code' => 'HPC',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Produktgruppenbild_1169921_std_01_300x200px.jpg',
            ],
            [
                'name' => 'Vacuums',
                'slug' => 'vacuums',
                'code' => 'VAC',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Produktgruppenbild_T_1527352_300x200.jpg',
            ],
            [
                'name' => 'Wet and dry vacuum cleaners',
                'slug' => 'wet-and-dry-vacuum-cleaners',
                'code' => 'WDV',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Produktgruppenbild_NT_1148211_300x200.jpg',
            ],
            [
                'name' => 'Cleaning robots',
                'slug' => 'cleaning-robots',
                'code' => 'ROB',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Reinigungsroboter_Kachelbild.jpg',
            ],
            [
                'name' => 'Industrial Vacuuming / Dedusting Solutions',
                'slug' => 'industrial-vacuuming-dedusting-solutions',
                'code' => 'IVD',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/industrial_vacuums.jpg',
            ],
            [
                'name' => 'Floor scrubbers / scrubber driers',
                'slug' => 'floor-scrubbers-scrubber-driers',
                'code' => 'FSD',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/1553222_std_1_300x200_1.jpg',
            ],
            [
                'name' => 'Carpet cleaner',
                'slug' => 'carpet-cleaner',
                'code' => 'CPT',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/1100130_std_1.jpg',
            ],
            [
                'name' => 'Sweepers and vacuum sweepers',
                'slug' => 'sweepers-and-vacuum-sweepers',
                'code' => 'SWP',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/208916_All_300x200.jpg',
            ],
            [
                'name' => 'Municipal Equipment',
                'slug' => 'municipal-equipment',
                'code' => 'MUN',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/1442260_std_01_MC250_300x200.jpg',
            ],
            [
                'name' => 'Vehicle Wash Systems',
                'slug' => 'vehicle-wash-systems',
                'code' => 'VWS',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Vehicel_Wash_01.jpg',
            ],
            [
                'name' => 'Steam cleaners & steam vacuum cleaners',
                'slug' => 'steam-cleaners-steam-vacuum-cleaners',
                'code' => 'STM',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/1092010_std_1_300x200.jpg',
            ],
            [
                'name' => 'Dry ice cleaning',
                'slug' => 'dry-ice-cleaning',
                'code' => 'DIC',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Trockeneisreinigung_1574200_std_01_96.jpg',
            ],
            [
                'name' => 'Container cleaning',
                'slug' => 'container-cleaning',
                'code' => 'CNT',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/HKF-50.jpg',
            ],
            [
                'name' => 'Air Purifier',
                'slug' => 'air-purifier',
                'code' => 'AIR',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/AF_100.jpg',
            ],
        ];
    }
}
