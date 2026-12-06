<?php

namespace Database\Factories;

use App\Enums\CoupaMessageDirection;
use App\Models\CoupaMessage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CoupaMessage>
 */
class CoupaMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'direction' => CoupaMessageDirection::Inbound,
            'document_type' => 'PunchOutSetupRequest',
            'payload_id' => (string) Str::uuid(),
            'related_type' => null,
            'related_id' => null,
            'http_status' => 200,
            'request_body' => '<cXML/>',
            'response_body' => null,
            'error_message' => null,
            'duration_ms' => fake()->numberBetween(5, 250),
        ];
    }

    public function outbound(): static
    {
        return $this->state(fn (): array => [
            'direction' => CoupaMessageDirection::Outbound,
        ]);
    }
}
