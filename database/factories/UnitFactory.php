<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $units = [
            ['name' => 'Pieces', 'code' => 'PCS', 'symbol' => 'pcs', 'precision' => 0],
            ['name' => 'Box', 'code' => 'BOX', 'symbol' => 'box', 'precision' => 0],
            ['name' => 'Set', 'code' => 'SET', 'symbol' => 'set', 'precision' => 0],
            ['name' => 'Pair', 'code' => 'PR', 'symbol' => 'pair', 'precision' => 0],
            ['name' => 'Roll', 'code' => 'RL', 'symbol' => 'roll', 'precision' => 0],
            ['name' => 'Meter', 'code' => 'M', 'symbol' => 'm', 'precision' => 2],
            ['name' => 'Liter', 'code' => 'L', 'symbol' => 'l', 'precision' => 2],
        ];

        return $this->faker->unique()->randomElement($units);
    }
}
