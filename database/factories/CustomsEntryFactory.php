<?php

namespace Database\Factories;

use App\Models\CustomsEntry;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomsEntryFactory extends Factory
{
    protected $model = CustomsEntry::class;

    public function definition(): array
    {
        return ['shipment_id' => Shipment::factory(), 'entry_no' => 'C-'.fake()->unique()->numberBetween(10000, 99999), 'date_filed' => today(), 'status' => 'ON PROCESS', 'current_stage' => 'FILED'];
    }
}
