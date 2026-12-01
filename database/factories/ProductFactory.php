<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'product_name' => 'Galon Isi Ulang 19L',
            'unit' => 'galon',
            'unit_price' => 20000,
            'is_active' => true,
        ];
    }
}
