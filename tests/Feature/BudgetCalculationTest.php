<?php

namespace Tests\Feature;

use App\Models\ChargeType;
use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\Port;
use App\Models\Rate;
use App\Models\Shipment;
use App\Models\User;
use App\Services\RateCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BudgetCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_container_rate_generates_historical_snapshot(): void
    {
        $u = User::factory()->admin()->create();
        $this->actingAs($u);
        $p = Port::create(['code' => 'S43', 'name' => 'KTC']);
        $ct = ChargeType::create(['code' => 'XRAY', 'name' => 'X-Ray', 'category' => 'RELEASING', 'default_unit' => 'PER CONTAINER']);
        $r = Rate::create(['port_id' => $p->id, 'charge_type_id' => $ct->id, 'container_size' => '40', 'unit' => 'PER CONTAINER', 'amount' => 100, 'effective_from' => '2026-01-01', 'vat_inclusive' => true, 'is_active' => true]);
        $s = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'bl_no' => 'TEST-BL', 'shipment_status' => 'ON PROCESS']);
        $e = CustomsEntry::create(['shipment_id' => $s->id, 'entry_no' => 'C-TEST-1', 'date_filed' => '2026-08-01', 'port_id' => $p->id, 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
        foreach (['ABCD1234567', 'EFGH1234567'] as $no) {
            $c = Container::create(['container_no' => $no, 'size' => '40']);
            $e->containers()->attach($c);
        }$budget = app(RateCalculatorService::class)->generate($e, [$ct->id]);
        $this->assertSame(200.0, (float) $budget->total_budget);
        $this->assertSame(100.0, (float) $budget->lines->first()->unit_rate);
        $r->update(['amount' => 150]);
        $this->assertSame(100.0, (float) $budget->fresh()->lines->first()->unit_rate);
    }
}
