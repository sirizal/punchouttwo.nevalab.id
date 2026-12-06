<?php

namespace Database\Factories;

use App\Models\CoupaInvoice;
use App\Models\CoupaInvoiceLine;
use App\Models\CoupaOrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoupaInvoiceLine>
 */
class CoupaInvoiceLineFactory extends Factory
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
            'coupa_invoice_id' => CoupaInvoice::factory(),
            'coupa_order_line_id' => CoupaOrderLine::factory(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => round($quantity * $unitPrice, 2),
        ];
    }
}
