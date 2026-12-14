<?php

namespace Tests\Feature;

use App\Models\Container;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\ShippingLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContainerDepositFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposits_can_be_filtered_by_entry_container_and_shipping_line(): void
    {
        $admin = User::factory()->admin()->create();
        $evergreen = ShippingLine::create(['code' => 'EGL', 'name' => 'EVERGREEN']);
        $interasia = ShippingLine::create(['code' => 'IAL', 'name' => 'INTERASIA']);

        [$firstEntry, $firstContainer] = $this->createEntryAndContainer('C-FILTER-101', 'TLLU1234567', $evergreen);
        [$secondEntry, $secondContainer] = $this->createEntryAndContainer('C-FILTER-202', 'BEAU7654321', $interasia);

        ContainerDeposit::create([
            'customs_entry_id' => $firstEntry->id,
            'container_id' => $firstContainer->id,
            'shipping_line_id' => $evergreen->id,
            'amount' => 15000,
            'status' => 'PAID',
        ]);
        ContainerDeposit::create([
            'customs_entry_id' => $secondEntry->id,
            'container_id' => $secondContainer->id,
            'shipping_line_id' => $interasia->id,
            'amount' => 20000,
            'status' => 'PAID',
        ]);

        $this->actingAs($admin)
            ->get(route('container-deposits.index', ['entry_no' => 'FILTER-101']))
            ->assertOk()
            ->assertSee('C-FILTER-101')
            ->assertDontSee('C-FILTER-202');

        $this->get(route('container-deposits.index', ['container_no' => '7654321']))
            ->assertOk()
            ->assertSee('BEAU7654321')
            ->assertDontSee('TLLU1234567');

        $this->get(route('container-deposits.index', ['shipping_line_id' => $evergreen->id]))
            ->assertOk()
            ->assertSee('C-FILTER-101')
            ->assertDontSee('C-FILTER-202');
    }

    private function createEntryAndContainer(string $entryNo, string $containerNo, ShippingLine $line): array
    {
        $shipment = Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'shipping_line_id' => $line->id,
            'shipment_status' => 'ON PROCESS',
        ]);
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => $entryNo,
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);
        $container = Container::create(['container_no' => $containerNo, 'status' => 'ACTIVE']);
        $entry->containers()->attach($container);

        return [$entry, $container];
    }
}
