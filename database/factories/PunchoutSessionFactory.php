<?php

namespace Database\Factories;

use App\Enums\PunchOutOperation;
use App\Enums\PunchOutSessionStatus;
use App\Models\PunchoutConnection;
use App\Models\PunchoutSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PunchoutSession>
 */
class PunchoutSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'punchout_connection_id' => PunchoutConnection::factory(),
            'token' => Str::random(64),
            'operation' => PunchOutOperation::Create,
            'status' => PunchOutSessionStatus::Pending,
            'is_read_only' => false,
            'deployment_mode' => 'test',
            'payload_id' => (string) Str::uuid(),
            'buyer_cookie' => '<BuyerCookie>'.Str::uuid().'</BuyerCookie>',
            'browser_form_post' => 'https://test.coupahost.com/cxml/punchout/return',
            'user_email' => fake()->safeEmail(),
            'user_name' => fake()->name(),
            'business_unit' => 'ISS Indonesia',
            'selected_sku' => null,
            'extrinsics' => [
                'UserEmail' => fake()->safeEmail(),
            ],
            'payload' => null,
            'expires_at' => now()->addHour(),
            'started_at' => null,
            'returned_at' => null,
        ];
    }

    public function inspect(): static
    {
        return $this->state(fn (): array => [
            'operation' => PunchOutOperation::Inspect,
            'is_read_only' => true,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => PunchOutSessionStatus::Active,
            'started_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
