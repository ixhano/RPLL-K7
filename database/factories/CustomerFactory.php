<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'customer_name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'address' => fake()->streetAddress(),
            'customer_type' => fake()->randomElement(['RETAIL', 'GROSIR', 'KANTOR']),
            'registered_date' => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'is_active' => true,
        ];
    }
}
