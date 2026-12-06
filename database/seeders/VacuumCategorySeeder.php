<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class VacuumCategorySeeder extends Seeder
{
    /**
     * Seed the Vacuums subcategories from the Kärcher Professional page.
     */
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('categories/vacuums');

        $root = Category::query()->updateOrCreate(
            ['slug' => 'vacuums'],
            [
                'name' => 'Vacuums',
                'code' => 'VAC',
                'description' => 'Vacuum cleaner kering Kärcher Profesional dirancang untuk menangkap debu dan kotoran kering secara efektif di hotel, kantor, ritel, dan jasa kebersihan gedung. Perangkat yang senyap dan ringkas ini mendukung pembersihan perawatan harian, sementara rangkaian bertenaga baterai menghadirkan fleksibilitas tanpa kabel.',
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => 2,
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
        $path = "categories/vacuums/{$slug}.jpg";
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
                'name' => 'Dry vacuum cleaners',
                'slug' => 'dry-vacuum-cleaners',
                'code' => 'VAC-DRY',
                'description' => 'Vacuum cleaner kering Kärcher andal untuk menyedot debu dan kotoran kering di hotel, kantor, ritel, dan jasa kebersihan gedung. Perangkat yang senyap dan ringkas ini mendukung pembersihan harian dengan teknologi filtrasi yang menjaga kualitas udara dalam ruangan.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/T_15_1_Bp_challenge_hospitality_lobby_app_03_CI20_PKB_1.jpg',
            ],
            [
                'name' => 'Upright brush type vacuum cleaners',
                'slug' => 'upright-brush-type-vacuum-cleaners',
                'code' => 'VAC-UPRIGHT-BRUSH',
                'description' => 'Vacuum cleaner sikat Kärcher menggabungkan daya sedot kuat dengan aksi sikat listrik untuk mengangkat kotoran membandel dari serat karpet dan permukaan keras.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/CV_48_2_hospitality_lobby_app_01_CI20_PKB_1.jpg',
            ],
            [
                'name' => 'Carpet vacuum sweeper',
                'slug' => 'carpet-vacuum-sweeper',
                'code' => 'VAC-CARPET-SWEEPER',
                'description' => 'Carpet vacuum sweeper memberikan hasil pembersihan optimal pada permukaan karpet luas berukuran sedang hingga besar, ekonomis, dan cocok untuk penggunaan profesional maupun rumah.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/CVS_65_1_office_app_02_CI20_96_dpi_620x310.jpg',
            ],
            [
                'name' => 'Battery-powered dry vacuum cleaners',
                'slug' => 'battery-powered-dry-vacuum-cleaners',
                'code' => 'VAC-BATTERY-DRY',
                'description' => 'Vacuum cleaner kering nirkabel dari platform Kärcher Battery Power+ menawarkan fleksibilitas tanpa kabel, performa sedot kuat, produktivitas tinggi, dan operasi senyap dengan mode eco!efficiency.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/T_15_1_Bp_challenge_hospitality_lobby_app_02_CI20_PKB_1.jpg',
            ],
            [
                'name' => 'Battery-powered upright brush type vacuum cleaners',
                'slug' => 'battery-powered-upright-brush-type-vacuum-cleaners',
                'code' => 'VAC-BATTERY-UPRIGHT-BRUSH',
                'description' => 'Vacuum cleaner sikat tegak nirkabel Kärcher berperforma tinggi pada lantai keras dan karpet, fleksibel, dan kokoh. Sikat roller membersihkan lebih teliti dan menyejajarkan serat karpet, didukung deteksi lantai otomatis, fungsi pembersihan sikat, display LED, dan jarak rendah ke lantai.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/208657_620x310.jpg',
            ],
        ];
    }
}
