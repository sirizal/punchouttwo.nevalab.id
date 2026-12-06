<?php

namespace App\Models;

use App\Enums\CoupaMessageDirection;
use Database\Factories\CoupaMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'direction',
    'document_type',
    'payload_id',
    'related_type',
    'related_id',
    'http_status',
    'request_body',
    'response_body',
    'error_message',
    'duration_ms',
])]
class CoupaMessage extends Model
{
    /** @use HasFactory<CoupaMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => CoupaMessageDirection::class,
            'http_status' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
