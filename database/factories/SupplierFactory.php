<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'supplier_name' => fake()->company(),
            'contact_person' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'address' => fake()->streetAddress(),
            'lead_time_days' => fake()->numberBetween(1, 7),
            'is_active' => true,
        ];
    }
}
