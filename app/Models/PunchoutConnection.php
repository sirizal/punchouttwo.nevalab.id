<?php

namespace App\Models;

use App\Enums\CoupaEnvironment;
use Database\Factories\PunchoutConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'environment',
    'buyer_identity',
    'buyer_domain',
    'supplier_identity',
    'supplier_domain',
    'shared_secret',
    'coupa_base_url',
    'allowed_return_hosts',
    'logo_path',
    'is_active',
    'last_used_at',
])]
class PunchoutConnection extends Model
{
    /** @use HasFactory<PunchoutConnectionFactory> */
    use HasFactory;

    protected $attributes = [
        'environment' => 'test',
        'buyer_domain' => 'DUNS',
        'supplier_domain' => 'DUNS',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'environment' => CoupaEnvironment::class,
            'shared_secret' => 'encrypted',
            'allowed_return_hosts' => 'array',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(PunchoutSession::class);
    }

    /**
     * Scope a query to only include active connections.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to a deployment mode ("test" or "production").
     */
    public function scopeForDeploymentMode(Builder $query, string $mode): Builder
    {
        return $query->where('environment', $mode);
    }

    /**
     * Determine whether a BrowserFormPost URL may be used for this connection.
     */
    public function allowsReturnUrl(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        if (app()->isProduction() && $scheme !== 'https') {
            return false;
        }

        $patterns = $this->allowed_return_hosts ?: (array) config('coupa.allowed_return_hosts', []);

        foreach ($patterns as $pattern) {
            if ($this->hostMatches((string) $pattern, $host)) {
                return true;
            }
        }

        return false;
    }

    private function hostMatches(string $pattern, string $host): bool
    {
        $pattern = strtolower(trim($pattern));
        $host = strtolower($host);

        if ($pattern === $host) {
            return true;
        }

        if (str_starts_with($pattern, '*.')) {
            $suffix = substr($pattern, 1);

            return str_ends_with($host, $suffix) && strlen($host) > strlen($suffix);
        }

        return false;
    }
}
