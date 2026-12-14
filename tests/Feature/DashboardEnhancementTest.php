<?php

namespace Tests\Feature;

use App\Models\CustomsEntry;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardEnhancementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_visuals_with_a_twelve_month_range(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create([
            'eta' => now()->startOfMonth(),
            'shipment_status' => 'ON PROCESS',
        ]);
        CustomsEntry::factory()->create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'DASHBOARD-VISUAL-001',
            'status' => 'ON PROCESS',
            'selectivity' => 'GREEN',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', ['range' => 12]))
            ->assertOk()
            ->assertSee('Shipment Volume')
            ->assertSee('Operational Mix')
            ->assertSee('Port Workload')
            ->assertSee('--dashboard-columns: 12', false)
            ->assertSee('data-dashboard-tab="selectivity"', false)
            ->assertSee('data-dashboard-panel="budgets"', false)
            ->assertSee('DASHBOARD-VISUAL-001');
    }

    public function test_unassigned_port_drill_down_only_shows_unassigned_entries(): void
    {
        $admin = User::factory()->admin()->create();
        $port = Port::create([
            'code' => 'MNL',
            'name' => 'Port of Manila',
            'is_active' => true,
        ]);
        $shipment = Shipment::factory()->create();
        CustomsEntry::factory()->create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'ENTRY-UNASSIGNED-001',
            'port_id' => null,
        ]);
        CustomsEntry::factory()->create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'ENTRY-MANILA-001',
            'port_id' => $port->id,
        ]);

        $this->actingAs($admin)
            ->get(route('customs-entries.index', ['port_id' => 'unassigned']))
            ->assertOk()
            ->assertSee('ENTRY-UNASSIGNED-001')
            ->assertDontSee('ENTRY-MANILA-001');
    }
}
