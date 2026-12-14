<?php

namespace Tests\Feature;

use App\Models\Consignee;
use App\Models\CustomsEntry;
use App\Models\SelectivityOption;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_requested_business_master_data(): void
    {
        $admin = User::factory()->admin()->create();
        $records = [
            'consignees' => ['table' => 'consignees', 'data' => ['code' => 'CNEE-NEW', 'name' => 'New Consignee']],
            'consignors' => ['table' => 'consignors', 'data' => ['code' => 'SHIPPER-NEW', 'name' => 'New Consignor']],
            'shipping-lines' => ['table' => 'shipping_lines', 'data' => ['code' => 'LINE-NEW', 'name' => 'New Shipping Line']],
            'ports' => ['table' => 'ports', 'data' => ['code' => 'PHNEW', 'name' => 'New Destination Port']],
            'banks' => ['table' => 'banks', 'data' => ['code' => 'BANK-NEW', 'name' => 'New Bank']],
        ];

        foreach ($records as $type => $record) {
            $this->actingAs($admin)
                ->post(route('master.store', $type), $record['data'])
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('master.index', $type));

            $this->assertDatabaseHas($record['table'], $record['data'] + ['is_active' => true]);
        }
    }

    public function test_master_data_is_visible_to_admin_and_forbidden_to_viewer(): void
    {
        $admin = User::factory()->admin()->create();
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($admin)
            ->get(route('master.index', 'consignees'))
            ->assertOk()
            ->assertSee('Consignees')
            ->assertSee('Consignors / Shippers')
            ->assertSee('Shipping Lines')
            ->assertSee('Destination Ports')
            ->assertSee('Banks')
            ->assertSee('Selectivity')
            ->assertSee('Operational Statuses');

        $this->actingAs($viewer)
            ->get(route('master.index', 'consignees'))
            ->assertForbidden();
    }

    public function test_master_data_root_opens_the_first_admin_table(): void
    {
        $admin = User::factory()->admin()->create();
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($admin)
            ->get(route('master.home'))
            ->assertRedirect(route('master.index', 'consignees'));

        $this->actingAs($viewer)
            ->get(route('master.home'))
            ->assertForbidden();
    }

    public function test_master_table_supports_search_state_filter_sorting_and_page_size(): void
    {
        $admin = User::factory()->admin()->create();
        Consignee::create(['code' => 'ALPHA', 'name' => 'Alpha Industries', 'is_active' => true]);
        Consignee::create(['code' => 'BETA', 'name' => 'Beta Trading', 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('master.index', ['consignees', 'q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Industries')
            ->assertDontSee('Beta Trading')
            ->assertSee('Showing 1 to 1 of 1 records');

        $this->get(route('master.index', ['consignees', 'state' => 'inactive']))
            ->assertOk()
            ->assertSee('Beta Trading')
            ->assertDontSee('Alpha Industries');

        $this->get(route('master.index', [
            'consignees', 'sort' => 'name', 'direction' => 'desc', 'per_page' => 10,
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Beta Trading', 'Alpha Industries'])
            ->assertSee('Rows')
            ->assertSee('Search records');
    }

    public function test_admin_added_selectivity_is_available_to_operations_with_exact_color(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'shipment_status' => 'ON PROCESS',
        ]);
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'CUSTOM-COLOR-001',
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);

        $this->actingAs($admin)->post(route('master.store', 'selectivities'), [
            'code' => 'BLUE',
            'name' => 'Blue Lane',
            'color' => '#1261A0',
            'sort_order' => 50,
        ])->assertSessionHasNoErrors();

        $this->get(route('customs-entries.edit', $entry))
            ->assertOk()
            ->assertSee('value="BLUE"', false)
            ->assertSee('--selectivity-color: #1261A0', false);

        $this->put(route('customs-entries.update', $entry), [
            'shipment_id' => $shipment->id,
            'entry_no' => $entry->entry_no,
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
            'selectivity' => 'BLUE',
        ])->assertSessionHasNoErrors();

        $this->assertSame('BLUE', $entry->fresh()->selectivity);
    }

    public function test_admin_added_shipment_status_is_selectable_and_synced_before_release(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'shipment_status' => 'ON PROCESS',
        ]);
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'CUSTOM-STATUS-001',
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);

        $this->actingAs($admin)->post(route('master.store', 'statuses'), [
            'scope' => 'SHIPMENT',
            'code' => 'AWAITING DOCUMENTS',
            'name' => 'Awaiting Documents',
            'color' => '#7C3AED',
            'sort_order' => 25,
        ])->assertSessionHasNoErrors();

        $this->get(route('shipments.edit', $shipment))
            ->assertOk()
            ->assertSee('value="AWAITING DOCUMENTS"', false);

        $this->put(route('shipments.update', $shipment), [
            'shipment_status' => 'AWAITING DOCUMENTS',
        ])->assertSessionHasNoErrors();

        $this->assertSame('AWAITING DOCUMENTS', $shipment->fresh()->shipment_status);
        $this->assertSame('AWAITING DOCUMENTS', $entry->fresh()->status);

        $this->get(route('customs-entries.index'))
            ->assertOk()
            ->assertSee('value="AWAITING DOCUMENTS"', false);
    }

    public function test_system_selectivity_cannot_be_deactivated(): void
    {
        $admin = User::factory()->admin()->create();
        $green = SelectivityOption::where('code', 'GREEN')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('master.destroy', ['selectivities', $green->id]))
            ->assertSessionHasErrors('record');

        $this->assertTrue($green->fresh()->is_active);
    }
}
