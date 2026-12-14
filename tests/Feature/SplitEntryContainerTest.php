<?php

namespace Tests\Feature;

use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SplitEntryContainerTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_physical_container_can_link_to_multiple_entries(): void
    {
        $u = User::factory()->admin()->create();
        $this->actingAs($u);
        $s = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'bl_no' => 'SPLIT-BL', 'shipment_status' => 'ON PROCESS']);
        $a = CustomsEntry::create(['shipment_id' => $s->id, 'entry_no' => 'C-29144', 'split_label' => 'SPLIT A', 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
        $b = CustomsEntry::create(['shipment_id' => $s->id, 'entry_no' => 'C-29175', 'split_label' => 'SPLIT B', 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
        $c = Container::create(['container_no' => 'EITU9179164', 'size' => '40']);
        $a->containers()->attach($c);
        $b->containers()->attach($c);
        $this->assertCount(2, $c->fresh()->entries);
    }
}
