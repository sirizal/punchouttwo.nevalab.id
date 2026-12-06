<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        $price = fake()->randomFloat(2, 1000, 1000000);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'sku' => null,
            'description' => fake()->paragraph(),
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            'price' => $price,
            'selling_price' => round($price * 1.25, 2),
            'list_price' => fake()->optional()->randomFloat(2, 1000, 1000000),
            'model_number' => strtoupper(fake()->bothify('MOD-####-##')),
            'size' => fake()->optional()->randomElement(['S', 'M', 'L', 'XL', '10 mm', '12 mm', '15 mm', 'M8', 'M10', 'M12']),
            'color' => fake()->optional()->randomElement(['Red', 'Blue', 'Black', 'White', 'Green', 'Silver']),
            'customer_sku' => fake()->optional()->bothify('CUST-###-????'),
            'image_path' => null,
            'leadtime' => fake()->optional()->numberBetween(1, 60),
            'supply_city' => fake()->optional()->randomElement(['Jakarta', 'Surabaya', 'Bandung', 'Semarang', 'Medan']),
            'is_sellable' => true,
            'quantity_on_hand' => fake()->numberBetween(0, 500),
            'status' => ProductStatus::Active,
            'is_featured' => fake()->boolean(15),
            'metadata' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::Draft,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::Inactive,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (): array => [
            'quantity_on_hand' => 0,
        ]);
    }
}
