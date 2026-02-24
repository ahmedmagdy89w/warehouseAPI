<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => $this->faker->unique()->words(3, true),
            'sku'         => strtoupper($this->faker->unique()->bothify('??-####')),
            'description' => $this->faker->sentence(),
            'unit_price'  => $this->faker->randomFloat(2, 1.00, 499.99),
        ];
    }
}
