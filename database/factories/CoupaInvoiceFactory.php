<?php

namespace Database\Factories;

use App\Enums\CoupaDocumentStatus;
use App\Models\CoupaInvoice;
use App\Models\CoupaOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoupaInvoice>
 */
class CoupaInvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->randomFloat(2, 100000, 50000000);

        return [
            'coupa_order_id' => CoupaOrder::factory(),
            'invoice_number' => 'INV-'.fake()->unique()->numerify('######'),
            'invoice_date' => now()->toDateString(),
            'status' => CoupaDocumentStatus::Draft,
            'subtotal' => $total,
            'total' => $total,
            'currency' => 'IDR',
            'payload' => null,
            'response_body' => null,
            'error_message' => null,
            'sent_at' => null,
        ];
    }
}
