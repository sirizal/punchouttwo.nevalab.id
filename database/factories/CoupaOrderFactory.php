<?php

namespace Database\Factories;

use App\Enums\CoupaOrderStatus;
use App\Models\CoupaOrder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CoupaOrder>
 */
class CoupaOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'punchout_session_id' => null,
            'order_id' => 'PO-'.fake()->unique()->numerify('######'),
            'requisition_id' => 'REQ-'.fake()->numerify('######'),
            'payload_id' => (string) Str::uuid(),
            'order_date' => now(),
            'type' => 'new',
            'status' => CoupaOrderStatus::Received,
            'currency' => 'IDR',
            'total' => 0,
            'ship_to' => null,
            'bill_to' => null,
            'raw_request' => '<cXML/>',
        ];
    }
}
