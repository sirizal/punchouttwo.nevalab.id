<?php

namespace App\Models;

use App\Enums\PunchOutOperation;
use App\Enums\PunchOutSessionStatus;
use Database\Factories\PunchoutSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'punchout_connection_id',
    'token',
    'operation',
    'status',
    'is_read_only',
    'deployment_mode',
    'payload_id',
    'buyer_cookie',
    'browser_form_post',
    'user_email',
    'user_name',
    'business_unit',
    'selected_sku',
    'extrinsics',
    'payload',
    'expires_at',
    'started_at',
    'returned_at',
])]
class PunchoutSession extends Model
{
    /** @use HasFactory<PunchoutSessionFactory> */
    use HasFactory;

    protected $attributes = [
        'operation' => 'create',
        'status' => 'pending',
        'is_read_only' => false,
        'deployment_mode' => 'test',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operation' => PunchOutOperation::class,
            'status' => PunchOutSessionStatus::class,
            'is_read_only' => 'boolean',
            'extrinsics' => 'array',
            'payload' => 'array',
            'expires_at' => 'datetime',
            'started_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(PunchoutConnection::class, 'punchout_connection_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(CoupaOrder::class);
    }

    /**
     * Scope a query to only include sessions that can still be opened.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', PunchOutSessionStatus::Active)
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isReturned(): bool
    {
        return $this->status === PunchOutSessionStatus::Returned;
    }

    public function isReadOnly(): bool
    {
        return $this->is_read_only || $this->operation->isReadOnly();
    }
}
