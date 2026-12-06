<?php

namespace Database\Factories;

use App\Enums\CoupaDocumentStatus;
use App\Models\CoupaOrder;
use App\Models\CoupaShipNotice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CoupaShipNotice>
 */
class CoupaShipNoticeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'coupa_order_id' => CoupaOrder::factory(),
            'shipment_id' => 'ASN-'.Str::upper(Str::random(8)),
            'operation' => 'new',
            'status' => CoupaDocumentStatus::Draft,
            'carrier' => 'JNE',
            'tracking_number' => strtoupper(fake()->bothify('TRK########')),
            'shipped_at' => now(),
            'payload' => null,
            'response_body' => null,
            'error_message' => null,
        ];
    }
}
