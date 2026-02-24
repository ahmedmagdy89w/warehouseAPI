<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Warehouse>
 */
class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'     => $this->faker->words(2, true) . ' Warehouse',
            'location' => $this->faker->city() . ', ' . $this->faker->country(),
        ];
    }
}
