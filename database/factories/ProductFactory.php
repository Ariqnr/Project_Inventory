<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        return [
            'sku' => 'SKU-'.strtoupper(fake()->unique()->bothify('???-####')),
            'name' => fake()->words(3, true),
            'unit' => fake()->randomElement(['pcs', 'box', 'pack', 'unit', 'roll']),
            'unit_price' => fake()->numberBetween(25, 1500) * 1000,
            'current_stock' => fake()->numberBetween(20, 150),
            'min_safety_stock' => 20,
            'reorder_quantity' => 50,
            'supplier_id' => Supplier::factory(),
        ];
    }
}
