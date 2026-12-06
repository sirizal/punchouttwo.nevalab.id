<?php

namespace Database\Factories;

use App\Models\CoupaOrderLine;
use App\Models\CoupaShipNotice;
use App\Models\CoupaShipNoticeLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoupaShipNoticeLine>
 */
class CoupaShipNoticeLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'coupa_ship_notice_id' => CoupaShipNotice::factory(),
            'coupa_order_line_id' => CoupaOrderLine::factory(),
            'quantity' => 1,
            'uom' => 'EA',
        ];
    }
}
