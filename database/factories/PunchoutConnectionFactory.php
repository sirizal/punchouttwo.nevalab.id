<?php

namespace Database\Factories;

use App\Enums\CoupaEnvironment;
use App\Models\PunchoutConnection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PunchoutConnection>
 */
class PunchoutConnectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'ISS Indonesia — Coupa Test',
            'environment' => CoupaEnvironment::Test,
            'buyer_identity' => 'ISS_ID',
            'buyer_domain' => 'DUNS',
            'supplier_identity' => 'karcher_id',
            'supplier_domain' => 'DUNS',
            'shared_secret' => Str::random(40),
            'coupa_base_url' => 'https://test.coupahost.issworld.com',
            'allowed_return_hosts' => ['*.coupahost.com', '*.issworld.com'],
            'logo_path' => null,
            'is_active' => true,
            'last_used_at' => null,
        ];
    }

    public function production(): static
    {
        return $this->state(fn (): array => [
            'name' => 'ISS Indonesia — Coupa Production',
            'environment' => CoupaEnvironment::Production,
            'shared_secret' => Str::random(40),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
