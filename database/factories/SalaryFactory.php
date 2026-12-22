<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Salary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Salary>
 */
class SalaryFactory extends Factory
{
    protected $model = Salary::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'amount' => fake()->numberBetween(800, 3000),
            'bonuses' => fake()->numberBetween(0, 500),
            'deductions' => fake()->numberBetween(0, 300),
            'effective_date' => fake()->date(),
        ];
    }
}
