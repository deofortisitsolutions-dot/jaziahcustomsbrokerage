<?php

namespace Tests\Feature;

use App\Models\ChargeType;
use App\Models\CustomsEntry;
use App\Models\Port;
use App\Models\Rate;
use App\Models\Shipment;
use App\Models\User;
use App\Services\RateCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LclBudgetCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_cbm_rate_uses_cargo_quantity_for_lcl_entry(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $port = Port::create(['code' => 'S43', 'name' => 'KTC']);
        $charge = ChargeType::create(['code' => 'LCL_TEST', 'name' => 'LCL Test', 'category' => 'RELEASING', 'default_unit' => 'PER CBM']);
        Rate::create([
            'port_id' => $port->id,
            'charge_type_id' => $charge->id,
            'container_size' => 'LCL',
            'unit' => 'PER CBM',
            'amount' => 125,
            'effective_from' => '2026-01-01',
            'vat_inclusive' => true,
            'is_active' => true,
        ]);

        $shipment = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'bl_no' => 'LCL-BL', 'shipment_status' => 'ON PROCESS']);
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-LCL-1',
            'date_filed' => '2026-08-01',
            'port_id' => $port->id,
            'cargo_quantity' => 12.5,
            'cargo_quantity_unit' => 'CBM',
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);

        $budget = app(RateCalculatorService::class)->generate($entry, [$charge->id]);

        $this->assertSame(1562.5, (float) $budget->total_budget);
        $this->assertSame(12.5, (float) $budget->lines->first()->quantity);
    }
}
