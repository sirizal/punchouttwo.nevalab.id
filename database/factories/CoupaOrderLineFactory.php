<?php

namespace Database\Factories;

use App\Enums\CoupaLineConfirmationStatus;
use App\Models\CoupaOrder;
use App\Models\CoupaOrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoupaOrderLine>
 */
class CoupaOrderLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = fake()->randomFloat(2, 100000, 10000000);

        return [
            'coupa_order_id' => CoupaOrder::factory(),
            'line_number' => fake()->numberBetween(1, 10),
            'product_id' => null,
            'sku' => strtoupper(fake()->bothify('SKU-####')),
            'description' => fake()->sentence(4),
            'quantity' => $quantity,
            'uom' => 'EA',
            'unit_price' => $unitPrice,
            'line_total' => round($quantity * $unitPrice, 2),
            'unspsc' => '47121805',
            'confirmation_status' => CoupaLineConfirmationStatus::Pending,
            'confirmed_quantity' => null,
            'promised_date' => null,
        ];
    }
}
