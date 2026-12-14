<?php

namespace Tests\Feature;

use App\Models\ActualExpense;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\CustomsEntryRequirement;
use App\Models\Disbursement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WorkflowHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_customs_workflow_rejects_skipped_stages(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create(['current_stage' => 'FILED', 'status' => 'ON PROCESS']);

        $this->actingAs($admin)
            ->post(route('customs-entries.stage', $entry), ['stage' => 'PAID'])
            ->assertSessionHasErrors('stage');

        $this->assertSame('FILED', $entry->fresh()->current_stage);

        $this->post(route('customs-entries.stage', $entry), ['stage' => 'REGISTERED'])
            ->assertSessionHasNoErrors();
        $this->assertSame('REGISTERED', $entry->fresh()->current_stage);

        $this->post(route('customs-entries.stage', $entry), ['stage' => 'SELECTED'])
            ->assertSessionHasNoErrors();
        $this->assertSame('SELECTED', $entry->fresh()->current_stage);
    }

    public function test_normal_entry_edit_cannot_change_workflow_stage_or_terminal_status(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create(['current_stage' => 'FILED', 'status' => 'ON PROCESS']);

        $this->actingAs($admin)
            ->put(route('customs-entries.update', $entry), [
                'shipment_id' => $entry->shipment_id,
                'entry_no' => $entry->entry_no,
                'status' => 'CLOSED',
                'current_stage' => 'CLOSED',
            ])
            ->assertSessionHasErrors(['status', 'current_stage']);

        $entry->refresh();
        $this->assertSame('ON PROCESS', $entry->status);
        $this->assertSame('FILED', $entry->current_stage);
    }

    public function test_unresolved_customs_requirements_block_payment_and_record_completion(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create(['current_stage' => 'REQUIREMENTS']);

        $this->actingAs($admin)->post(route('customs-entries.requirements.store', $entry), [
            'requirement_type' => 'PDEA',
            'title' => 'PDEA examination clearance',
            'assigned_to' => $admin->id,
            'due_date' => today()->addDay()->format('Y-m-d'),
        ])->assertSessionHasNoErrors();

        $requirement = CustomsEntryRequirement::firstOrFail();
        $this->post(route('customs-entries.stage', $entry), ['stage' => 'PAID'])
            ->assertSessionHasErrors('stage');

        $this->patch(route('customs-entries.requirements.update', [$entry, $requirement]), [
            'status' => 'COMPLETED',
            'assigned_to' => $admin->id,
            'due_date' => $requirement->due_date->format('Y-m-d'),
            'notes' => 'Clearance verified.',
        ])->assertSessionHasNoErrors();

        $requirement->refresh();
        $this->assertSame('COMPLETED', $requirement->status);
        $this->assertSame($admin->id, $requirement->completed_by);
        $this->assertNotNull($requirement->completed_at);

        $this->post(route('customs-entries.stage', $entry), ['stage' => 'PAID'])
            ->assertSessionHasNoErrors();
        $this->assertSame('PAID', $entry->fresh()->current_stage);

        CustomsEntryRequirement::create([
            'customs_entry_id' => $entry->id,
            'requirement_type' => 'IAS',
            'title' => 'Late IAS instruction',
            'status' => 'PENDING',
        ]);
        $this->post(route('customs-entries.stage', $entry), ['stage' => 'CARGO CONTROL'])
            ->assertSessionHasErrors('stage');
        $this->assertSame('PAID', $entry->fresh()->current_stage);
    }

    public function test_liquidation_requires_review_settlement_and_sequential_closure(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $entry = CustomsEntry::factory()->create();
        $charge = ChargeType::create([
            'code' => 'LIQ-TEST',
            'name' => 'Liquidation Test',
            'category' => 'RELEASING',
        ]);
        $budget = BudgetRequest::create([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'BUD-LIQ-SECURE',
            'status' => 'FUNDS RELEASED',
            'total_budget' => 1000,
            'approved_by' => $finance->id,
            'approved_at' => now(),
        ]);
        Disbursement::create([
            'budget_request_id' => $budget->id,
            'amount' => 1000,
            'disbursement_date' => today(),
            'status' => 'RELEASED',
            'released_by' => $finance->id,
        ]);
        ActualExpense::create([
            'customs_entry_id' => $entry->id,
            'budget_request_id' => $budget->id,
            'charge_type_id' => $charge->id,
            'amount' => 800,
            'expense_date' => today(),
            'created_by' => $finance->id,
        ]);

        $this->actingAs($finance)->get(route('liquidations.show', $budget))->assertOk();
        $this->assertDatabaseCount('liquidations', 0);

        $this->post(route('liquidations.update', $budget), [
            'status' => 'LIQUIDATED',
            'additional_releasing' => 0,
            'cash_return' => 0,
            'reimbursement' => 9999,
        ])->assertSessionHasErrors('status');

        $this->post(route('liquidations.update', $budget), [
            'status' => 'FOR REVIEW',
            'additional_releasing' => 0,
        ])->assertSessionHasNoErrors();

        $deposit = ContainerDeposit::create([
            'customs_entry_id' => $entry->id,
            'amount' => 5000,
            'status' => 'FOR REFUND',
        ]);
        $this->post(route('liquidations.update', $budget), [
            'status' => 'LIQUIDATED',
            'additional_releasing' => 0,
        ])->assertSessionHasErrors('status');

        $deposit->update(['status' => 'REFUNDED', 'refund_amount' => 5000, 'refunded_at' => today()]);
        $this->post(route('liquidations.update', $budget), [
            'status' => 'LIQUIDATED',
            'additional_releasing' => 0,
        ])->assertSessionHasNoErrors();

        $liquidation = $budget->liquidation()->firstOrFail();
        $this->assertSame(0.0, (float) $liquidation->reimbursement);
        $this->assertSame(200.0, (float) $liquidation->cash_return);
        $this->assertSame('PENDING', $liquidation->cash_return_status);

        $this->post(route('liquidations.update', $budget), [
            'status' => 'CLOSED',
        ])->assertSessionHasErrors('status');

        $this->post(route('liquidations.settle', [$budget, 'cash-return']))
            ->assertSessionHasNoErrors();

        $this->post(route('liquidations.update', $budget), [
            'status' => 'CLOSED',
        ])->assertSessionHasNoErrors();

        $this->assertSame('CLOSED', $budget->fresh()->status);
        $this->assertSame('CLOSED', $budget->liquidation()->firstOrFail()->status);
    }

    public function test_private_local_disk_does_not_register_a_generic_storage_route(): void
    {
        $hasStorageRoute = collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route) => str_starts_with($route->uri(), 'storage/{path'));

        $this->assertFalse($hasStorageRoute);
        $this->assertFalse(config('filesystems.disks.local.serve'));
    }

    public function test_application_responses_include_security_headers(): void
    {
        $this->get(route('site.home'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }
}
