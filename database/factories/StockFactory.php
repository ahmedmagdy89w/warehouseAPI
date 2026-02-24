<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Stock>
 */
class StockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'warehouse_id'      => Warehouse::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'quantity'          => $this->faker->numberBetween(10, 100),
        ];
    }
}
