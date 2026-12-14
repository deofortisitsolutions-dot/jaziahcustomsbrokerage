<?php

namespace Tests\Feature;

use App\Models\BudgetRequest;
use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CrossRecordValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_cannot_reference_budget_from_another_entry(): void
    {
        $user = User::factory()->create(['role' => 'finance_billing']);
        $this->actingAs($user);

        $shipment = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'shipment_status' => 'ON PROCESS']);
        $entryA = CustomsEntry::create(['shipment_id' => $shipment->id, 'entry_no' => 'C-A', 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
        $entryB = CustomsEntry::create(['shipment_id' => $shipment->id, 'entry_no' => 'C-B', 'status' => 'ON PROCESS', 'current_stage' => 'FILED']);
        $budget = BudgetRequest::create(['customs_entry_id' => $entryA->id, 'budget_no' => 'BUD-CROSS-1', 'status' => 'DRAFT']);

        $response = $this->post(route('expenses.store'), [
            'customs_entry_id' => $entryB->id,
            'budget_request_id' => $budget->id,
            'charge_type_id' => 999999,
            'amount' => 100,
            'expense_date' => '2026-08-25',
        ]);

        $response->assertSessionHasErrors('budget_request_id');
    }
}
