<?php

namespace Tests\Feature;

use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShipmentStatusSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_detail_renders_both_admin_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'bl_no' => 'DETAIL-BL-001',
            'shipment_status' => 'ON PROCESS',
        ]);

        $this->actingAs($admin)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('+ Customs Entry')
            ->assertSee('Edit Shipment');
    }

    public function test_updating_a_shipment_status_updates_all_linked_customs_entries(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'bl_no' => 'SYNC-BL-001',
            'shipment_status' => 'ON PROCESS',
        ]);
        $firstEntry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-SYNC-001',
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
            'selectivity' => 'YELLOW',
        ]);
        $splitEntry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-SYNC-002',
            'split_label' => 'SPLIT B',
            'status' => 'HOLD',
            'current_stage' => 'FILED',
            'selectivity' => 'RED',
        ]);

        $this->actingAs($admin)
            ->put(route('shipments.update', $shipment), ['shipment_status' => 'PENDING'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame('PENDING', $shipment->fresh()->shipment_status);
        $this->assertSame('PENDING', $firstEntry->fresh()->status);
        $this->assertSame('PENDING', $splitEntry->fresh()->status);
    }

    public function test_selectivity_can_be_updated_per_entry_from_the_shipment_form(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create(['shipment_status' => 'ON PROCESS']);
        $firstEntry = CustomsEntry::factory()->create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-SHIPMENT-COLOR-001',
            'selectivity' => 'YELLOW',
        ]);
        $splitEntry = CustomsEntry::factory()->create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-SHIPMENT-COLOR-002',
            'split_label' => 'SPLIT B',
            'selectivity' => 'RED',
        ]);
        $otherEntry = CustomsEntry::factory()->create(['selectivity' => 'GREEN']);

        $this->actingAs($admin)
            ->get(route('shipments.edit', $shipment))
            ->assertOk()
            ->assertSee('Selectivity by Customs Entry')
            ->assertSee('entry_selectivity['.$firstEntry->id.']', false)
            ->assertSee('selectivity-choice-orange', false);

        $this->put(route('shipments.update', $shipment), [
            'shipment_status' => 'ON PROCESS',
            'entry_selectivity' => [
                $firstEntry->id => 'ORANGE',
                $splitEntry->id => 'GREEN',
                $otherEntry->id => 'RED',
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame('ORANGE', $firstEntry->fresh()->selectivity);
        $this->assertSame('GREEN', $splitEntry->fresh()->selectivity);
        $this->assertSame('GREEN', $otherEntry->fresh()->selectivity);
    }

    public function test_customs_entry_list_uses_the_exact_selectivity_color_class(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'shipment_status' => 'PENDING',
        ]);
        CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-COLOR-001',
            'status' => 'PENDING',
            'current_stage' => 'FILED',
            'selectivity' => 'YELLOW',
        ]);

        $this->actingAs($admin)
            ->get(route('customs-entries.index', ['q' => 'C-COLOR-001', 'status' => 'PENDING']))
            ->assertOk()
            ->assertSee('badge-selectivity-yellow', false)
            ->assertSee('PENDING');
    }

    public function test_selectivity_can_be_updated_from_the_customs_entry_form(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'shipment_status' => 'ON PROCESS',
        ]);
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'C-COLOR-EDIT',
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
            'selectivity' => 'YELLOW',
        ]);

        $this->actingAs($admin)
            ->put(route('customs-entries.update', $entry), [
                'shipment_id' => $shipment->id,
                'entry_no' => $entry->entry_no,
                'status' => $entry->status,
                'current_stage' => $entry->current_stage,
                'selectivity' => 'ORANGE',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('customs-entries.show', $entry));

        $this->assertSame('ORANGE', $entry->fresh()->selectivity);

        $this->get(route('customs-entries.index', ['q' => $entry->entry_no]))
            ->assertOk()
            ->assertSee('badge-selectivity-orange', false);
    }
}
