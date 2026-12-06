<?php

namespace Database\Seeders;

use App\Enums\BrandStatus;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShopSeeder extends Seeder
{
    /**
     * Seed the storefront with Karcher-focused demo categories, brands, units, and products.
     */
    public function run(): void
    {
        ProductImage::query()->delete();
        Product::query()->forceDelete();
        Unit::query()->delete();
        Category::query()->forceDelete();
        Brand::query()->delete();

        $this->seedUnits();
        $brands = $this->seedBrands();
        $categories = $this->seedCategories();

        $this->seedProducts($brands, $categories);
    }

    private function seedUnits(): void
    {
        foreach ([
            ['name' => 'Pieces', 'code' => 'PCS', 'symbol' => 'pcs', 'precision' => 0],
            ['name' => 'Box', 'code' => 'BOX', 'symbol' => 'box', 'precision' => 0],
            ['name' => 'Set', 'code' => 'SET', 'symbol' => 'set', 'precision' => 0],
            ['name' => 'Pair', 'code' => 'PR', 'symbol' => 'pair', 'precision' => 0],
            ['name' => 'Roll', 'code' => 'RL', 'symbol' => 'roll', 'precision' => 0],
            ['name' => 'Meter', 'code' => 'M', 'symbol' => 'm', 'precision' => 2],
            ['name' => 'Liter', 'code' => 'L', 'symbol' => 'l', 'precision' => 2],
        ] as $unit) {
            Unit::query()->create($unit);
        }
    }

    /**
     * @return array<string, Brand>
     */
    private function seedBrands(): array
    {
        $definitions = [
            'karcher' => ['name' => 'Kärcher', 'is_featured' => true, 'origin' => 'DE'],
            'nilfisk' => ['name' => 'Nilfisk', 'is_featured' => true, 'origin' => 'DK'],
            'makita' => ['name' => 'Makita', 'is_featured' => true, 'origin' => 'JP'],
            'bosch' => ['name' => 'Bosch', 'is_featured' => false, 'origin' => 'DE'],
        ];

        $brands = [];

        foreach ($definitions as $key => $definition) {
            $brands[$key] = Brand::query()->create([
                'name' => $definition['name'],
                'slug' => $key,
                'description' => "{$definition['name']} — cleaning equipment and accessories from {$definition['origin']}.",
                'logo_path' => null,
                'website' => 'https://www.karcher.com',
                'country_of_origin' => $definition['origin'],
                'status' => BrandStatus::Active,
                'is_featured' => $definition['is_featured'],
            ]);
        }

        return $brands;
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $categories = [];

        $roots = [
            'pressure-washers' => ['name' => 'Pressure Washers', 'code' => 'PW', 'sort' => 1],
            'vacuum-cleaners' => ['name' => 'Vacuum Cleaners', 'code' => 'VC', 'sort' => 2],
            'floor-care' => ['name' => 'Floor Care', 'code' => 'FC', 'sort' => 3],
            'garden' => ['name' => 'Garden & Outdoor', 'code' => 'GD', 'sort' => 4],
            'detergents' => ['name' => 'Detergents & Chemicals', 'code' => 'DT', 'sort' => 5],
            'accessories' => ['name' => 'Accessories & Spare Parts', 'code' => 'AC', 'sort' => 6],
        ];

        foreach ($roots as $slug => $root) {
            $categories[$slug] = Category::query()->create([
                'name' => $root['name'],
                'slug' => $slug,
                'code' => $root['code'],
                'description' => "{$root['name']} for professional and home cleaning.",
                'is_active' => true,
                'sort_order' => $root['sort'],
            ]);
        }

        $children = [
            'pressure-washers' => [
                'electric-pressure-washers' => ['name' => 'Electric Pressure Washers', 'code' => 'PW-ELEC'],
                'battery-pressure-washers' => ['name' => 'Battery Pressure Washers', 'code' => 'PW-BATT'],
                'pressure-washer-accessories' => ['name' => 'Pressure Washer Accessories', 'code' => 'PW-ACC'],
            ],
            'vacuum-cleaners' => [
                'canister-vacuums' => ['name' => 'Canister Vacuums', 'code' => 'VC-CAN'],
                'wet-dry-vacuums' => ['name' => 'Wet & Dry Vacuums', 'code' => 'VC-WD'],
                'cordless-vacuums' => ['name' => 'Cordless Vacuums', 'code' => 'VC-CORD'],
            ],
            'floor-care' => [
                'scrubber-driers' => ['name' => 'Scrubber Driers', 'code' => 'FC-SD'],
                'sweepers' => ['name' => 'Sweepers', 'code' => 'FC-SW'],
            ],
            'garden' => [
                'outdoor-cleaners' => ['name' => 'Outdoor Cleaners', 'code' => 'GD-OC'],
                'garden-hoses' => ['name' => 'Garden Hoses', 'code' => 'GD-HS'],
            ],
        ];

        foreach ($children as $parentSlug => $subs) {
            foreach ($subs as $key => $sub) {
                $categories[$key] = Category::query()->create([
                    'name' => $sub['name'],
                    'slug' => $key,
                    'code' => $sub['code'],
                    'description' => "{$sub['name']}.",
                    'parent_id' => $categories[$parentSlug]->id,
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
            }
        }

        return $categories;
    }

    /**
     * @param  array<string, Brand>  $brands
     * @param  array<string, Category>  $categories
     */
    private function seedProducts(array $brands, array $categories): void
    {
        $unit = fn (string $code) => Unit::query()->where('code', $code)->first();

        $definitions = [
            [
                'name' => 'K 2 Classic High Pressure Washer',
                'brand' => 'karcher', 'category' => 'electric-pressure-washers', 'unit' => 'PCS',
                'price' => 2900000, 'selling_price' => 3499000, 'list_price' => 3799000, 'featured' => true, 'stock' => 40,
                'model_number' => '1.673-100.0', 'size' => '120 bar', 'leadtime' => 2, 'city' => 'Jakarta',
                'metadata' => ['Pressure' => '120 bar', 'Flow rate' => '360 l/h', 'Power' => '1400 W'],
            ],
            [
                'name' => 'K 5 Premium Smart Control',
                'brand' => 'karcher', 'category' => 'electric-pressure-washers', 'unit' => 'PCS',
                'price' => 5800000, 'selling_price' => 6999000, 'list_price' => 7499000, 'featured' => true, 'stock' => 25,
                'model_number' => '1.324-700.0', 'size' => '145 bar', 'leadtime' => 2, 'city' => 'Jakarta',
                'metadata' => ['Pressure' => '145 bar', 'Flow rate' => '500 l/h', 'Power' => '2100 W'],
            ],
            [
                'name' => 'K 7 Premium Smart Control',
                'brand' => 'karcher', 'category' => 'electric-pressure-washers', 'unit' => 'PCS',
                'price' => 8900000, 'selling_price' => 10499000, 'list_price' => 11299000, 'featured' => true, 'stock' => 15,
                'model_number' => '1.317-150.0', 'size' => '180 bar', 'leadtime' => 3, 'city' => 'Jakarta',
                'metadata' => ['Pressure' => '180 bar', 'Flow rate' => '600 l/h', 'Power' => '3000 W'],
            ],
            [
                'name' => 'HD 5/15 Cage Professional',
                'brand' => 'karcher', 'category' => 'electric-pressure-washers', 'unit' => 'PCS',
                'price' => 12500000, 'selling_price' => 14900000, 'list_price' => 15900000, 'featured' => false, 'stock' => 8,
                'model_number' => '1.520-910.0', 'size' => '150 bar', 'leadtime' => 5, 'city' => 'Surabaya',
                'metadata' => ['Pressure' => '150 bar', 'Flow rate' => '500 l/h', 'Class' => 'Professional'],
            ],
            [
                'name' => 'KHB 5 Battery Pressure Washer',
                'brand' => 'karcher', 'category' => 'battery-pressure-washers', 'unit' => 'PCS',
                'price' => 2400000, 'selling_price' => 2999000, 'list_price' => 3299000, 'featured' => false, 'stock' => 30,
                'model_number' => '1.328-100.0', 'size' => '18 V', 'leadtime' => 2, 'city' => 'Bandung',
                'metadata' => ['Battery' => '18 V', 'Pressure' => '24 bar'],
            ],
            [
                'name' => 'T 350 Surface Cleaner',
                'brand' => 'karcher', 'category' => 'pressure-washer-accessories', 'unit' => 'PCS',
                'price' => 950000, 'selling_price' => 1199000, 'featured' => false, 'stock' => 50,
                'model_number' => '2.643-350.0', 'size' => '350 mm', 'city' => 'Jakarta',
            ],
            [
                'name' => 'Rotating Wash Brush',
                'brand' => 'karcher', 'category' => 'pressure-washer-accessories', 'unit' => 'PCS',
                'price' => 450000, 'selling_price' => 549000, 'featured' => false, 'stock' => 80,
                'model_number' => '2.643-140.0', 'size' => '250 mm', 'city' => 'Jakarta',
            ],
            [
                'name' => 'Quick Connect Hose 6 m',
                'brand' => 'karcher', 'category' => 'pressure-washer-accessories', 'unit' => 'PCS',
                'price' => 650000, 'selling_price' => 799000, 'featured' => false, 'stock' => 60,
                'model_number' => '6.391-710.0', 'size' => '6 m', 'city' => 'Jakarta',
            ],
            [
                'name' => 'VC 3 Canister Vacuum',
                'brand' => 'karcher', 'category' => 'canister-vacuums', 'unit' => 'PCS',
                'price' => 1900000, 'selling_price' => 2299000, 'list_price' => 2499000, 'featured' => true, 'stock' => 35,
                'model_number' => '1.198-130.0', 'size' => '1000 W', 'leadtime' => 2, 'city' => 'Jakarta',
                'metadata' => ['Power' => '1000 W', 'Capacity' => '3 l', 'Filter' => 'HEPA'],
            ],
            [
                'name' => 'WD 3 Battery Wet & Dry Vacuum',
                'brand' => 'karcher', 'category' => 'wet-dry-vacuums', 'unit' => 'PCS',
                'price' => 2200000, 'selling_price' => 2699000, 'list_price' => 2899000, 'featured' => true, 'stock' => 28,
                'model_number' => '1.394-250.0', 'size' => '18 V', 'leadtime' => 2, 'city' => 'Jakarta',
                'metadata' => ['Battery' => '18 V', 'Capacity' => '17 l'],
            ],
            [
                'name' => 'WD 5 Premium Wet & Dry Vacuum',
                'brand' => 'karcher', 'category' => 'wet-dry-vacuums', 'unit' => 'PCS',
                'price' => 3500000, 'selling_price' => 4199000, 'featured' => false, 'stock' => 18,
                'model_number' => '1.629-840.0', 'size' => '1100 W', 'city' => 'Surabaya',
                'metadata' => ['Power' => '1100 W', 'Capacity' => '25 l'],
            ],
            [
                'name' => 'T 7/1 B D Floor Scrubber',
                'brand' => 'karcher', 'category' => 'scrubber-driers', 'unit' => 'PCS',
                'price' => 32000000, 'selling_price' => 38500000, 'featured' => false, 'stock' => 5,
                'model_number' => '1.527-150.0', 'size' => '430 mm', 'leadtime' => 7, 'city' => 'Jakarta',
                'metadata' => ['Working width' => '430 mm', 'Battery' => '12 V', 'Tank' => '7 l / 7 l'],
            ],
            [
                'name' => 'BR 30/4 C Scrubber',
                'brand' => 'karcher', 'category' => 'scrubber-driers', 'unit' => 'PCS',
                'price' => 18000000, 'selling_price' => 21900000, 'featured' => false, 'stock' => 7,
                'model_number' => '1.783-100.0', 'size' => '300 mm', 'leadtime' => 5, 'city' => 'Surabaya',
                'metadata' => ['Working width' => '300 mm', 'Power' => '1100 W'],
            ],
            [
                'name' => 'KM 70/20 C Sweeper',
                'brand' => 'karcher', 'category' => 'sweepers', 'unit' => 'PCS',
                'price' => 21000000, 'selling_price' => 24900000, 'featured' => false, 'stock' => 4,
                'model_number' => '1.517-103.0', 'size' => '700 mm', 'leadtime' => 7, 'city' => 'Jakarta',
                'metadata' => ['Working width' => '700 mm', 'Container' => '20 l'],
            ],
            [
                'name' => 'OC 3 Mobile Outdoor Cleaner',
                'brand' => 'karcher', 'category' => 'outdoor-cleaners', 'unit' => 'PCS',
                'price' => 1800000, 'selling_price' => 2199000, 'list_price' => 2399000, 'featured' => true, 'stock' => 45,
                'model_number' => '1.680-000.0', 'size' => '4 bar', 'leadtime' => 2, 'city' => 'Bandung',
                'metadata' => ['Tank' => '12 l', 'Pressure' => '4 bar'],
            ],
            [
                'name' => 'Garden Hose 1/2 inch 20 m',
                'brand' => 'karcher', 'category' => 'garden-hoses', 'unit' => 'RL',
                'price' => 450000, 'selling_price' => 549000, 'featured' => false, 'stock' => 70,
                'model_number' => '2.645-020.0', 'size' => '20 m', 'city' => 'Jakarta',
            ],
            [
                'name' => 'Universal Cleaner 1 L',
                'brand' => 'karcher', 'category' => 'detergents', 'unit' => 'L',
                'price' => 120000, 'selling_price' => 149000, 'featured' => false, 'stock' => 300,
                'model_number' => '6.295-020.0', 'size' => '1 l', 'city' => 'Jakarta',
            ],
            [
                'name' => 'Stone & Facade Cleaner 1 L',
                'brand' => 'karcher', 'category' => 'detergents', 'unit' => 'L',
                'price' => 150000, 'selling_price' => 179000, 'featured' => false, 'stock' => 250,
                'model_number' => '6.295-735.0', 'size' => '1 l', 'city' => 'Jakarta',
            ],
        ];

        $units = [
            'PCS' => $unit('PCS'),
            'BOX' => $unit('BOX'),
            'SET' => $unit('SET'),
            'PR' => $unit('PR'),
            'RL' => $unit('RL'),
            'M' => $unit('M'),
            'L' => $unit('L'),
        ];

        foreach ($definitions as $index => $definition) {
            Product::query()->create([
                'name' => $definition['name'],
                'slug' => Str::slug($definition['name']),
                'sku' => 'KRC-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'description' => "{$definition['name']} — official Karcher cleaning equipment for home and professional use. Ships across Indonesia with genuine warranty.",
                'brand_id' => $brands[$definition['brand']]->id,
                'category_id' => $categories[$definition['category']]->id,
                'unit_id' => $units[$definition['unit']]->id,
                'price' => $definition['price'],
                'selling_price' => $definition['selling_price'],
                'list_price' => $definition['list_price'] ?? null,
                'model_number' => $definition['model_number'] ?? null,
                'size' => $definition['size'] ?? null,
                'color' => $definition['color'] ?? null,
                'customer_sku' => $definition['customer_sku'] ?? null,
                'leadtime' => $definition['leadtime'] ?? null,
                'supply_city' => $definition['city'] ?? null,
                'is_sellable' => true,
                'quantity_on_hand' => $definition['stock'],
                'status' => ProductStatus::Active,
                'is_featured' => $definition['featured'],
                'metadata' => $definition['metadata'] ?? null,
            ]);
        }
    }
}
