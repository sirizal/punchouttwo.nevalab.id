<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'sku',
    'description',
    'brand_id',
    'category_id',
    'unit_id',
    'price',
    'list_price',
    'selling_price',
    'model_number',
    'size',
    'color',
    'customer_sku',
    'image_path',
    'leadtime',
    'supply_city',
    'is_sellable',
    'quantity_on_hand',
    'status',
    'is_featured',
    'metadata',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => 'draft',
        'is_featured' => false,
        'price' => 0,
        'selling_price' => 0,
        'quantity_on_hand' => 0,
        'is_sellable' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (blank($product->sku)) {
                $product->sku = static::generateSku($product->category_id);
            }
        });
    }

    /**
     * Generate a unique SKU of the form "{CATEGORY_CODE}-{5-digit sequence}".
     *
     * The sequence is scoped to the category prefix and includes soft-deleted
     * products so SKUs are never reused.
     */
    public static function generateSku(?int $categoryId = null): string
    {
        $code = $categoryId === null
            ? null
            : Category::query()->whereKey($categoryId)->value('code');

        $prefix = filled($code) ? (string) $code : 'GEN';

        $max = static::withTrashed()
            ->where('sku', 'like', $prefix.'-%')
            ->pluck('sku')
            ->map(fn (string $sku): int => (int) substr($sku, -5))
            ->max() ?? 0;

        $sequence = $max + 1;
        $sku = $prefix.'-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('sku', $sku)->exists()) {
            $sequence++;
            $sku = $prefix.'-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
        }

        return $sku;
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * Resolve the UNSPSC classification from the product category, walking
     * up the tree until a category defines one.
     */
    public function unspsc(): ?string
    {
        $category = $this->category;
        $depth = 0;

        while ($category !== null && $depth < 25) {
            if (filled($category->unspsc)) {
                return (string) $category->unspsc;
            }

            $category = $category->parent;
            $depth++;
        }

        return null;
    }

    /**
     * Determine whether the product can be exported to the Coupa PunchOut
     * catalog. Zero stock is allowed (orders may be placed on backorder).
     */
    public function isPunchOutEligible(): bool
    {
        return $this->punchOutIneligibilityReason() === null;
    }

    /**
     * Describe why the product cannot be exported to Coupa, or null when it
     * is eligible.
     */
    public function punchOutIneligibilityReason(): ?string
    {
        if ($this->status !== ProductStatus::Active) {
            return 'Status produk bukan Active.';
        }

        if (! $this->is_sellable) {
            return 'Produk tidak dapat dijual (is_sellable = false).';
        }

        if ((float) $this->selling_price <= 0) {
            return 'Harga jual belum tersedia.';
        }

        if ($this->unit === null) {
            return 'Satuan (unit) belum diisi.';
        }

        if (blank($this->unit->cxml_uom) && ! array_key_exists(strtoupper((string) $this->unit->code), (array) config('coupa.uom', []))) {
            return "Satuan {$this->unit->code} belum dipetakan ke cXML UOM.";
        }

        if (blank($this->unspsc())) {
            return 'UNSPSC kategori belum diisi.';
        }

        return null;
    }

    /**
     * Scope a query to only include published products.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active);
    }

    /**
     * Scope a query to only include products that can be sold to customers.
     */
    public function scopeSellable(Builder $query): Builder
    {
        return $query->where('is_sellable', true);
    }

    /**
     * Scope a query to only include products that are in stock.
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('quantity_on_hand', '>', 0);
    }

    /**
     * Scope a query to only include featured products.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'price' => 'decimal:2',
            'quantity_on_hand' => 'decimal:2',
            'list_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_sellable' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
