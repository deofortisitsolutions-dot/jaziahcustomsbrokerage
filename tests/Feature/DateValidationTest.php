<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DateValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pull_out_cannot_be_before_release_date(): void
    {
        $u = User::factory()->admin()->create();
        $s = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'shipment_status' => 'ON PROCESS']);
        $this->actingAs($u)->post(route('customs-entries.store'), ['shipment_id' => $s->id, 'entry_no' => 'C-DATE-1', 'status' => 'ON PROCESS', 'current_stage' => 'FILED', 'released_date' => '2026-08-25', 'pull_out_date' => '2026-08-24'])->assertSessionHasErrors('pull_out_date');
    }
}
