<?php

namespace Database\Factories;

use App\Models\Supplier;
use App\Models\SupplyItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplyItem>
 */
class SupplyItemFactory extends Factory
{
    protected $model = SupplyItem::class;

    public function definition(): array
    {
        $packSize = fake()->randomElement([1, 500, 1000]);

        return [
            'supplier_id' => Supplier::factory(),
            'item_name' => fake()->randomElement(['Tutup Galon Higienis', 'Tisu Galon', 'Segel Plastik', 'Filter Air']),
            'item_category' => 'TUTUP',
            'pack_size' => $packSize,
            'stock_qty' => fake()->numberBetween(50, 800),
            'reorder_point' => fake()->numberBetween(50, 200),
            'service_life_days' => fake()->numberBetween(30, 180),
            'unit_cost' => fake()->numberBetween(1, 50) * 100,
            'is_active' => true,
        ];
    }
}
