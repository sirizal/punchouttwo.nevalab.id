<?php

namespace App\Models;

use Database\Factories\CoupaInvoiceLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'coupa_invoice_id',
    'coupa_order_line_id',
    'quantity',
    'unit_price',
    'line_total',
])]
class CoupaInvoiceLine extends Model
{
    /** @use HasFactory<CoupaInvoiceLineFactory> */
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
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CoupaInvoice::class, 'coupa_invoice_id');
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(CoupaOrderLine::class, 'coupa_order_line_id');
    }
}
