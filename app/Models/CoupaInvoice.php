<?php

namespace App\Models;

use App\Enums\CoupaDocumentStatus;
use Database\Factories\CoupaInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'coupa_order_id',
    'invoice_number',
    'invoice_date',
    'status',
    'subtotal',
    'total',
    'currency',
    'payload',
    'response_body',
    'error_message',
    'sent_at',
])]
class CoupaInvoice extends Model
{
    /** @use HasFactory<CoupaInvoiceFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'draft',
        'subtotal' => 0,
        'total' => 0,
        'currency' => 'IDR',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CoupaDocumentStatus::class,
            'invoice_date' => 'date',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'sent_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CoupaOrder::class, 'coupa_order_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CoupaInvoiceLine::class);
    }
}
