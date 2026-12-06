<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HighPressureCleanerCategorySeeder extends Seeder
{
    /**
     * Seed the High-pressure cleaners category tree from the Kärcher Professional page.
     */
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('categories/high-pressure');

        $root = Category::query()->updateOrCreate(
            ['slug' => 'high-pressure-cleaners'],
            [
                'name' => 'High-pressure cleaners',
                'code' => 'HPC',
                'description' => 'Kärcher menciptakan high-pressure cleaner pada tahun 1950 dan terus menyempurnakan teknologi pembersihan tekanan tinggi. Performa lebih tinggi dengan konsumsi lebih rendah, umur pakai lebih panjang, dan waktu pembersihan lebih singkat. Tersedia untuk air panas maupun dingin, digerakkan motor listrik atau mesin pembakaran, serta mobile atau stasioner.',
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        foreach ($this->groups() as $groupIndex => $group) {
            $logoPath = $this->storeImage($group['slug'], $group['image_url']);

            $child = Category::query()->updateOrCreate(
                ['slug' => $group['slug']],
                [
                    'name' => $group['name'],
                    'code' => $group['code'],
                    'description' => $group['description'],
                    'logo_path' => $logoPath,
                    'parent_id' => $root->id,
                    'is_active' => true,
                    'sort_order' => $groupIndex + 1,
                ],
            );

            foreach ($group['children'] as $childIndex => $subgroup) {
                Category::query()->updateOrCreate(
                    ['slug' => $subgroup['slug']],
                    [
                        'name' => $subgroup['name'],
                        'code' => $subgroup['code'],
                        'parent_id' => $child->id,
                        'is_active' => true,
                        'sort_order' => $childIndex + 1,
                    ],
                );
            }
        }
    }

    /**
     * Download a group image from the Kärcher site if it is not stored yet.
     */
    private function storeImage(string $slug, string $url): ?string
    {
        $path = "categories/high-pressure/{$slug}.jpg";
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
     * @return array<int, array{name: string, slug: string, code: string, description: string, image_url: string, children: array<int, array{name: string, slug: string, code: string}>}>
     */
    private function groups(): array
    {
        return [
            [
                'name' => 'Cold water high-pressure cleaners',
                'slug' => 'cold-water-high-pressure-cleaners',
                'code' => 'HPC-CW',
                'description' => 'Bersihkan mesin, kendaraan, dan bangunan setiap hari. Dengan tekanan dan aliran air yang tinggi, cold water high-pressure cleaner mampu mengangkat kotoran membandel dan ideal untuk area permukaan yang luas.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/Easyforce_concrete_factory_app_13_CI15_620x310.jpg',
                'children' => [
                    ['name' => 'Compact class', 'slug' => 'cold-water-compact-class', 'code' => 'HPC-CW-COMPACT'],
                    ['name' => 'Portable', 'slug' => 'cold-water-portable', 'code' => 'HPC-CW-PORTABLE'],
                    ['name' => 'Middle class', 'slug' => 'cold-water-middle-class', 'code' => 'HPC-CW-MIDDLE'],
                    ['name' => 'Super class', 'slug' => 'cold-water-super-class', 'code' => 'HPC-CW-SUPER'],
                    ['name' => 'Special class', 'slug' => 'cold-water-special-class', 'code' => 'HPC-CW-SPECIAL'],
                    ['name' => 'Battery powered high-pressure cleaners', 'slug' => 'cold-water-battery-powered', 'code' => 'HPC-CW-BATTERY'],
                    ['name' => 'Combustion engine', 'slug' => 'cold-water-combustion-engine', 'code' => 'HPC-CW-COMBUSTION'],
                ],
            ],
            [
                'name' => 'Hot water high-pressure cleaners',
                'slug' => 'hot-water-high-pressure-cleaners',
                'code' => 'HPC-HW',
                'description' => 'Dengan air panas, high-pressure cleaner membersihkan lebih maksimal pada tekanan yang sama. Mesin Kärcher menawarkan kenyamanan penggunaan tertinggi dan teknologi paling mutakhir.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/category-picture-hot-water-high-pressure-cleaners.jpg',
                'children' => [
                    ['name' => 'Compact class', 'slug' => 'hot-water-compact-class', 'code' => 'HPC-HW-COMPACT'],
                    ['name' => 'Middle Class hot water high-pressure cleaners', 'slug' => 'hot-water-middle-class', 'code' => 'HPC-HW-MIDDLE'],
                    ['name' => 'Super Class hot water high-pressure cleaners', 'slug' => 'hot-water-super-class', 'code' => 'HPC-HW-SUPER'],
                    ['name' => 'Special class', 'slug' => 'hot-water-special-class', 'code' => 'HPC-HW-SPECIAL'],
                    ['name' => 'Combustion engine', 'slug' => 'hot-water-combustion-engine', 'code' => 'HPC-HW-COMBUSTION'],
                ],
            ],
            [
                'name' => 'Ultra-high pressure cleaning systems',
                'slug' => 'ultra-high-pressure-cleaners',
                'code' => 'HPC-UHP',
                'description' => 'Saat performa high-pressure cleaner konvensional tidak lagi cukup, ultra high-pressure cleaner hadir. Berkat tekanan ultra tinggi (UHP), kotoran dan lapisan paling membandel dapat diangkat dengan andal.',
                'image_url' => 'https://s1.kaercher-media.com/image/pim/Ultra_high_pressure_cleaner.jpg',
                'children' => [
                    ['name' => 'Cold water cage machines', 'slug' => 'ultra-high-pressure-cold-water-cage-machines', 'code' => 'HPC-UHP-CAGE'],
                    ['name' => 'UHP Compact class', 'slug' => 'ultra-high-pressure-compact-class', 'code' => 'HPC-UHP-COMPACT'],
                ],
            ],
            [
                'name' => 'Stationary high-pressure cleaners',
                'slug' => 'stationary-high-pressure-cleaners',
                'code' => 'HPC-STA',
                'description' => 'Stationary high-pressure cleaner ideal untuk berbagai aplikasi. Air bertekanan tinggi dialirkan langsung ke titik penggunaan melalui jaringan perpipaan permanen.',
                'image_url' => 'https://s1.kaercher-media.com/images/pim/41e51623-45b8-4674-af4f-c4b85821517c_620x310.jpg',
                'children' => [
                    ['name' => 'Hot water', 'slug' => 'stationary-high-pressure-hot-water', 'code' => 'HPC-STA-HOTWATER'],
                ],
            ],
        ];
    }
}
