<?php

namespace App\Models;

use App\Enums\CoupaLineConfirmationStatus;
use Database\Factories\CoupaOrderLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'coupa_order_id',
    'line_number',
    'product_id',
    'sku',
    'description',
    'quantity',
    'uom',
    'unit_price',
    'line_total',
    'unspsc',
    'confirmation_status',
    'confirmed_quantity',
    'promised_date',
])]
class CoupaOrderLine extends Model
{
    /** @use HasFactory<CoupaOrderLineFactory> */
    use HasFactory;

    protected $attributes = [
        'quantity' => 0,
        'unit_price' => 0,
        'line_total' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:2',
            'confirmation_status' => CoupaLineConfirmationStatus::class,
            'confirmed_quantity' => 'decimal:4',
            'promised_date' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CoupaOrder::class, 'coupa_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
