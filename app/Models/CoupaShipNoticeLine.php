<?php

namespace App\Models;

use Database\Factories\CoupaShipNoticeLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'coupa_ship_notice_id',
    'coupa_order_line_id',
    'quantity',
    'uom',
])]
class CoupaShipNoticeLine extends Model
{
    /** @use HasFactory<CoupaShipNoticeLineFactory> */
    use HasFactory;

    protected $attributes = [
        'quantity' => 0,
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
        ];
    }

    public function shipNotice(): BelongsTo
    {
        return $this->belongsTo(CoupaShipNotice::class, 'coupa_ship_notice_id');
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(CoupaOrderLine::class, 'coupa_order_line_id');
    }
}
