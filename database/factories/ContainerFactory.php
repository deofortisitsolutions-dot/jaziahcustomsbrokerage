<?php

namespace Database\Factories;

use App\Models\Container;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContainerFactory extends Factory
{
    protected $model = Container::class;

    public function definition(): array
    {
        return ['container_no' => strtoupper(fake()->lexify('????')).fake()->unique()->numerify('#######'), 'size' => fake()->randomElement(['20', '40']), 'status' => 'ACTIVE'];
    }
}
