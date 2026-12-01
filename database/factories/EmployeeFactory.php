<?php

namespace Database\Factories;

use App\Enums\EmployeeRole;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'employee_name' => fake()->name(),
            'role' => EmployeeRole::DRIVER,
            'phone' => '08'.fake()->numerify('##########'),
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => EmployeeRole::ADMIN]);
    }

    public function driver(): static
    {
        return $this->state(fn () => ['role' => EmployeeRole::DRIVER]);
    }
}
