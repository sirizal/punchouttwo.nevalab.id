<?php

namespace App\Services\Products;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ProductLinkImportService
{
    /**
     * Resolve the brand recorded on the catalog: Kärcher when present,
     * otherwise the only available brand.
     */
    public function resolveBrand(): ?Brand
    {
        $brand = Brand::query()
            ->where(fn ($query) => $query
                ->whereIn('slug', ['karcher', 'kaercher'])
                ->orWhereIn('name', ['Kärcher', 'Kaercher']))
            ->orderBy('id')
            ->first();

        return $brand ?? Brand::query()->orderBy('id')->first();
    }

    /**
     * Save a previewed Kärcher product, including its specifications and main image.
     *
     * @param  array{
     *     name: string,
     *     slug: string,
     *     sku: string,
     *     model_number: string,
     *     description: string,
     *     image_path: string|null,
     *     specifications: array<string, string>
     * }  $preview
     */
    public function import(array $preview, int $categoryId, int $unitId, float $sellingPrice = 0): Product
    {
        $sku = $preview['sku'];

        if (Product::withTrashed()->where('sku', $sku)->exists()) {
            throw new InvalidArgumentException("A product with SKU {$sku} already exists.");
        }

        $imagePath = $this->storeImage($preview['image_path'] ?? null, $sku);

        try {
            return DB::transaction(fn (): Product => Product::query()->create([
                'name' => $preview['name'],
                'slug' => $this->uniqueSlug($preview['slug']),
                'sku' => $sku,
                'description' => filled($preview['description']) ? $preview['description'] : null,
                'brand_id' => $this->resolveBrand()?->id,
                'category_id' => $categoryId,
                'unit_id' => $unitId,
                'price' => 0,
                'selling_price' => $sellingPrice,
                'model_number' => filled($preview['model_number']) ? $preview['model_number'] : null,
                'image_path' => $imagePath,
                'quantity_on_hand' => 0,
                'is_sellable' => true,
                'status' => ProductStatus::Active,
                'is_featured' => false,
                'metadata' => $preview['specifications'] !== [] ? $preview['specifications'] : null,
            ]));
        } catch (Throwable $e) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }
    }

    private function storeImage(?string $url, string $sku): ?string
    {
        if (blank($url)) {
            return null;
        }

        try {
            $response = Http::timeout(30)->get($url);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('The product image could not be downloaded: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new InvalidArgumentException("The product image returned HTTP {$response->status()}.");
        }

        $path = 'products/'.Str::slug($sku).'.'.$this->imageExtension($url, (string) $response->header('Content-Type'));

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }

    private function imageExtension(string $url, string $contentType): string
    {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        $contentType = strtolower(trim(explode(';', $contentType)[0]));

        if (isset($extensions[$contentType])) {
            return $extensions[$contentType];
        }

        $extension = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            ? ($extension === 'jpeg' ? 'jpg' : $extension)
            : 'jpg';
    }

    private function uniqueSlug(string $slug): string
    {
        $base = Str::slug($slug) ?: 'product';
        $candidate = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
