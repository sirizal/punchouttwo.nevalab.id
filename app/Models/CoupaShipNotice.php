<?php

namespace App\Models;

use App\Enums\CoupaDocumentStatus;
use Database\Factories\CoupaShipNoticeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'coupa_order_id',
    'shipment_id',
    'operation',
    'status',
    'carrier',
    'tracking_number',
    'shipped_at',
    'payload',
    'response_body',
    'error_message',
])]
class CoupaShipNotice extends Model
{
    /** @use HasFactory<CoupaShipNoticeFactory> */
    use HasFactory;

    protected $attributes = [
        'operation' => 'new',
        'status' => 'draft',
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
            'shipped_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CoupaOrder::class, 'coupa_order_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CoupaShipNoticeLine::class);
    }
}
