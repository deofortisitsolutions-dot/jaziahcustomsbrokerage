<?php

namespace Database\Factories;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return ['shipment_ref' => (string) Str::uuid(), 'bl_no' => 'BL-'.fake()->unique()->numerify('########'), 'eta' => fake()->dateTimeBetween('-10 days', '+20 days'), 'commodity' => fake()->words(4, true), 'shipment_status' => 'ON PROCESS'];
    }
}
