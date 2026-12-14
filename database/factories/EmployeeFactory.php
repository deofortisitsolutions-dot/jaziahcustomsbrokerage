<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'employee_no' => 'EMP-'.fake()->unique()->numberBetween(1000, 9999),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'hire_date' => today()->subYear(),
            'department' => 'Operations',
            'job_title' => 'Staff',
            'employment_status' => 'ACTIVE',
            'basic_monthly_salary' => 22000,
        ];
    }
}
