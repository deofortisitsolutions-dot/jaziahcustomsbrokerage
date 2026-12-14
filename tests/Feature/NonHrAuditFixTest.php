<?php

namespace Tests\Feature;

use App\Models\ActualExpense;
use App\Models\Billing;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Models\Liquidation;
use App\Models\Rate;
use App\Models\ReleasingBatch;
use App\Models\User;
use App\Services\LegacyWorkbookImportService;
use App\Services\LiquidationService;
use App\Services\RateCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class NonHrAuditFixTest extends TestCase
{
    use RefreshDatabase;

    private function charge(string $code = 'AUDIT'): ChargeType
    {
        return ChargeType::create(['code' => $code, 'name' => $code, 'category' => 'RELEASING']);
    }

    private function rate(ChargeType $charge, array $attributes = []): Rate
    {
        return Rate::create($attributes + ['charge_type_id' => $charge->id, 'unit' => 'PER CONTAINER', 'amount' => 100, 'effective_from' => '2026-01-01', 'is_active' => true, 'vat_inclusive' => true]);
    }

    private function budget(CustomsEntry $entry, User $finance, array $attributes = []): BudgetRequest
    {
        return BudgetRequest::create($attributes + ['customs_entry_id' => $entry->id, 'budget_no' => 'AUDIT-'.str()->uuid(), 'status' => 'FUNDS RELEASED', 'total_budget' => 1000, 'lacking_amount' => 1000, 'approved_by' => $finance->id, 'approved_at' => now()]);
    }

    public function test_finalized_expenses_cannot_be_created_changed_unlinked_moved_or_deleted(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $this->actingAs($finance);
        $entry = CustomsEntry::factory()->create();
        $charge = $this->charge();
        $open = $this->budget($entry, $finance);
        $base = ['customs_entry_id' => $entry->id, 'charge_type_id' => $charge->id, 'amount' => 1000, 'expense_date' => today()->toDateString()];
        foreach (['LIQUIDATED', 'CLOSED'] as $status) {
            $budget = $this->budget($entry, $finance);
            $expense = ActualExpense::create($base + ['budget_request_id' => $budget->id]);
            $budget->update(['status' => $status]);
            Liquidation::create(['budget_request_id' => $budget->id, 'total_actual' => 1000, 'status' => $status]);
            $this->post(route('expenses.store'), $base + ['budget_request_id' => $budget->id])->assertSessionHasErrors('budget_request_id');
            foreach ([$budget->id, null, $open->id] as $target) {
                $this->put(route('expenses.update', $expense), array_replace($base, ['amount' => 9000, 'budget_request_id' => $target]))->assertSessionHasErrors('budget_request_id');
            }
            $this->delete(route('expenses.destroy', $expense))->assertSessionHasErrors('budget_request_id');
            $this->assertSame(1000.0, (float) $expense->fresh()->amount);
            $this->assertSame($budget->id, $expense->fresh()->budget_request_id);
            $this->assertSame(1000.0, (float) $budget->liquidation()->first()->total_actual);
        }
        $editable = ActualExpense::create($base + ['budget_request_id' => $open->id]);
        $this->put(route('expenses.update', $editable), $base + ['budget_request_id' => $budget->id])->assertSessionHasErrors('budget_request_id');
        $this->assertSame($open->id, $editable->fresh()->budget_request_id);
        $this->put(route('expenses.update', $editable), array_replace($base, ['amount' => 800, 'budget_request_id' => $open->id]))->assertSessionHasNoErrors();
        $this->assertSame(800.0, (float) $editable->fresh()->amount);
    }

    public function test_expenses_unlock_only_after_an_approved_liquidation_returns_to_review(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $this->actingAs($finance);
        $entry = CustomsEntry::factory()->create();
        $budget = $this->budget($entry, $finance);
        $budget->disbursements()->create(['amount' => 1000, 'disbursement_date' => today(), 'status' => 'RELEASED']);
        $expense = ActualExpense::create(['customs_entry_id' => $entry->id, 'budget_request_id' => $budget->id, 'charge_type_id' => $this->charge()->id, 'amount' => 1000, 'expense_date' => today()]);
        $service = app(LiquidationService::class);
        $service->recalculate($budget, ['status' => 'FOR REVIEW']);
        $service->recalculate($budget, ['status' => 'LIQUIDATED']);
        $this->post(route('liquidations.update', $budget), ['status' => 'FOR REVIEW'])->assertSessionHasNoErrors();
        $this->put(route('expenses.update', $expense), ['customs_entry_id' => $entry->id, 'budget_request_id' => $budget->id, 'charge_type_id' => $expense->charge_type_id, 'amount' => 800, 'expense_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(800.0, (float) $expense->fresh()->amount);
    }

    public function test_each_report_and_export_requires_its_underlying_module_permission(): void
    {
        foreach (['operations', 'customs_releasing', 'finance_billing', 'viewer', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);
            foreach (['shipments', 'budgets', 'expenses', 'deposits', 'billings'] as $type) {
                $allowed = $user->canPermission($type.'.view');
                $this->get(route('reports.index', ['report' => $type]))->assertStatus($allowed ? 200 : 403);
                foreach (['csv', 'xlsx'] as $format) {
                    $this->get(route('reports.export', ['format' => $format, 'report' => $type]))->assertStatus($allowed && $user->canPermission('reports.*') ? 200 : 403);
                }
            }
        }
        $this->actingAs(User::factory()->create(['role' => 'operations']))->get(route('reports.index'))
            ->assertOk()->assertDontSee('value="expenses"', false)->assertDontSee('value="budgets"', false);
    }

    public function test_mixed_container_sizes_use_all_applicable_rates_and_preserve_snapshots(): void
    {
        $entry = CustomsEntry::factory()->create();
        $entry->containers()->attach(Container::factory()->create(['size' => '20']));
        $entry->containers()->attach(Container::factory()->create(['size' => '40']));
        $charge = $this->charge();
        $r20 = $this->rate($charge, ['container_size' => '20', 'amount' => 100]);
        $r40 = $this->rate($charge, ['container_size' => '40', 'amount' => 200]);
        $budget = app(RateCalculatorService::class)->generate($entry, [$charge->id]);
        $this->assertSame(300.0, (float) $budget->total_budget);
        $this->assertCount(2, $budget->lines);
        $r20->update(['amount' => 900]);
        $r40->update(['amount' => 900]);
        $this->assertSame(300.0, (float) $budget->lines()->sum('amount'));
    }

    public function test_generic_container_rates_cover_other_sizes_and_fixed_charges_run_once(): void
    {
        $entry = CustomsEntry::factory()->create();
        $entry->containers()->attach(Container::factory()->create(['size' => '20']));
        $entry->containers()->attach(Container::factory()->create(['size' => '40']));
        $charge = $this->charge();
        $this->rate($charge, ['amount' => 50]);
        $this->rate($charge, ['container_size' => '20', 'amount' => 100]);
        $fixed = $this->charge('FIXED');
        $this->rate($fixed, ['unit' => 'FIXED', 'amount' => 25]);
        $budget = app(RateCalculatorService::class)->generate($entry, [$charge->id, $fixed->id]);
        $this->assertSame(175.0, (float) $budget->total_budget);
        $this->assertCount(3, $budget->lines);
    }

    public function test_a_missing_rate_for_one_container_size_rolls_back_the_entire_budget(): void
    {
        $entry = CustomsEntry::factory()->create();
        $entry->containers()->attach(Container::factory()->create(['size' => '20']));
        $entry->containers()->attach(Container::factory()->create(['size' => '40']));
        $charge = $this->charge();
        $this->rate($charge, ['container_size' => '20']);
        try {
            app(RateCalculatorService::class)->generate($entry, [$charge->id]);
            $this->fail('An incomplete budget was generated.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('charge_type_ids', $exception->errors());
        }
        $this->assertDatabaseCount('budget_requests', 0);
        $this->assertDatabaseCount('budget_lines', 0);
    }

    public function test_lcl_rates_require_a_positive_quantity_in_the_correct_unit(): void
    {
        $entry = CustomsEntry::factory()->create(['cargo_quantity' => 10, 'cargo_quantity_unit' => 'PACKAGE']);
        $charge = $this->charge();
        $this->rate($charge, ['container_size' => 'LCL', 'unit' => 'PER CBM']);
        foreach ([['quantity' => 10, 'unit' => 'PACKAGE'], ['quantity' => 0, 'unit' => 'CBM'], ['quantity' => null, 'unit' => 'CBM']] as $case) {
            $entry->update(['cargo_quantity' => $case['quantity'], 'cargo_quantity_unit' => $case['unit']]);
            try {
                app(RateCalculatorService::class)->generate($entry, [$charge->id]);
                $this->fail('An incompatible cargo quantity was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('charge_type_ids', $exception->errors());
            }
        }
        $this->assertDatabaseCount('budget_requests', 0);
        $entry->update(['cargo_quantity' => 10, 'cargo_quantity_unit' => 'CBM']);
        $budget = app(RateCalculatorService::class)->generate($entry, [$charge->id]);
        $this->assertSame(1000.0, (float) $budget->total_budget);
    }

    public function test_prefunded_budget_is_listed_and_closes_without_a_fictitious_disbursement(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $this->actingAs($finance);
        $entry = CustomsEntry::factory()->create();
        $budget = $this->budget($entry, $finance, ['status' => 'APPROVED', 'cash_on_hand' => 600, 'already_paid' => 400, 'lacking_amount' => 0]);
        ActualExpense::create(['customs_entry_id' => $entry->id, 'budget_request_id' => $budget->id, 'charge_type_id' => $this->charge()->id, 'amount' => 800, 'expense_date' => today()]);
        $this->get(route('liquidations.index'))->assertOk()->assertSee($budget->budget_no);
        $this->get(route('liquidations.show', $budget))->assertOk()->assertSee('Existing cash:');
        foreach (['FOR REVIEW', 'LIQUIDATED'] as $status) {
            $this->post(route('liquidations.update', $budget), ['status' => $status])->assertSessionHasNoErrors();
        }
        $liquidation = $budget->liquidation()->firstOrFail();
        $this->assertSame(0.0, (float) $liquidation->total_disbursed);
        $this->assertSame(200.0, (float) $liquidation->cash_return);
        $this->assertSame(0.0, (float) $liquidation->reimbursement);
        $this->post(route('liquidations.settle', [$budget, 'cash-return']))->assertSessionHasNoErrors();
        $this->post(route('liquidations.update', $budget), ['status' => 'CLOSED'])->assertSessionHasNoErrors();
        $this->assertSame('CLOSED', $budget->fresh()->status);
        $this->assertDatabaseCount('disbursements', 0);
    }

    public function test_shipment_level_pending_billing_blocks_entry_and_shipment_closure(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $entry = CustomsEntry::factory()->create(['current_stage' => 'DELIVERED', 'status' => 'RELEASED']);
        $billing = Billing::create(['shipment_id' => $entry->shipment_id, 'billing_date' => today(), 'amount' => 1000, 'status' => 'PENDING']);
        $this->post(route('customs-entries.stage', $entry), ['stage' => 'CLOSED'])->assertSessionHasErrors('stage');
        $this->assertSame('DELIVERED', $entry->fresh()->current_stage);
        $billing->update(['status' => 'CANCELLED']);
        $this->post(route('customs-entries.stage', $entry), ['stage' => 'CLOSED'])->assertSessionHasNoErrors();
        $billing->update(['status' => 'PENDING']);
        $this->put(route('shipments.update', $entry->shipment_id), ['shipment_status' => 'CLOSED'])->assertSessionHasErrors('shipment_status');
        $billing->update(['status' => 'CANCELLED']);
        $this->put(route('shipments.update', $entry->shipment_id), ['shipment_status' => 'CLOSED'])->assertSessionHasNoErrors();
    }

    public function test_nested_import_previews_render_safely(): void
    {
        $admin = User::factory()->admin()->create();
        $import = LegacyImport::create(['profile' => 'releasing_monitoring', 'original_name' => 'audit.xlsx', 'file_path' => 'imports/audit.xlsx', 'status' => 'VALIDATED', 'analysis' => ['sample' => [['entry_raw' => 'C-AUDIT', '_budget_lines' => ['ARRASTRE' => 100], '_actual_expenses' => ['ARRASTRE' => 80], '_corrections' => [['message' => '<script>alert(1)</script>']]]]]]);
        $this->actingAs($admin)->get(route('imports.show', $import))->assertOk()->assertSee('ARRASTRE')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_reuploading_a_committed_workbook_cannot_duplicate_financial_records(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('RELEASING');
        $sheet->setCellValue('B6', 'C-REUPLOAD');
        $sheet->setCellValue('E6', 'REUPLOAD-BL');
        $sheet->setCellValue('C48', 100);
        $path = Storage::disk('local')->path('imports/reupload.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        (new Xlsx($book))->save($path);
        try {
            $upload = fn ($name) => $this->post(route('imports.analyze'), ['profile' => 'releasing_monitoring', 'workbook' => new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true)]);
            $upload('first.xlsx')->assertSessionHasNoErrors();
            $first = LegacyImport::latest('id')->firstOrFail();
            $this->get(route('imports.show', $first))->assertOk()->assertSee('ARRASTRE');
            $this->post(route('imports.commit', $first))->assertSessionHasNoErrors();
            $budget = BudgetRequest::firstOrFail();
            $budget->update(['status' => 'APPROVED', 'approved_by' => $admin->id, 'approved_at' => now()]);
            $upload('renamed-copy.xlsx')->assertSessionHasNoErrors();
            $second = LegacyImport::latest('id')->firstOrFail();
            $this->post(route('imports.commit', $second))->assertSessionHasErrors('workbook');
            $this->assertDatabaseCount('budget_requests', 1);
            $this->assertDatabaseCount('releasing_batches', 1);
            $this->assertDatabaseCount('legacy_import_commits', 1);
            $this->assertSame('APPROVED', $budget->fresh()->status);
            $this->post(route('imports.commit', $first))->assertStatus(422);
        } finally {
            Storage::disk('local')->delete('imports/reupload.xlsx');
        }
    }

    public function test_invalid_batch_status_is_rejected_on_create_and_update(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $data = ['batch_code' => 'AUDIT-BATCH', 'date_from' => '2026-12-01', 'date_to' => '2026-12-04', 'status' => 'TYPO-NOT-A-STATUS'];
        $this->post(route('releasing-batches.store'), $data)->assertSessionHasErrors('status');
        $this->assertDatabaseCount('releasing_batches', 0);
        $batch = ReleasingBatch::create(array_replace($data, ['status' => 'OPEN']));
        $this->put(route('releasing-batches.update', $batch), $data)->assertSessionHasErrors('status');
        $this->assertSame('OPEN', $batch->fresh()->status);
        foreach (ReleasingBatch::STATUSES as $status) {
            $this->put(route('releasing-batches.update', $batch), array_replace($data, ['status' => $status]))->assertSessionHasNoErrors();
            $this->assertSame($status, $batch->fresh()->status);
        }
    }

    public function test_unallocated_costs_are_visible_for_review_and_never_silently_assigned(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $this->actingAs($finance);
        $entry = CustomsEntry::factory()->create();
        $budget = $this->budget($entry, $finance);
        $charge = $this->charge();
        $unallocated = ActualExpense::create(['customs_entry_id' => $entry->id, 'charge_type_id' => $charge->id, 'amount' => 500, 'expense_date' => today()]);
        $this->get(route('expenses.index', ['entry' => $entry->id, 'allocation' => 'unallocated']))->assertOk()->assertSee('1 expense(s) have no budget link.');
        $this->get(route('liquidations.show', $budget))->assertOk()->assertSee('Review unallocated expenses');
        $this->assertNull($unallocated->fresh()->budget_request_id);
    }

    public function test_deployment_check_rejects_the_previously_shared_weak_admin_password(): void
    {
        User::factory()->admin()->create(['email' => 'renamed-admin@example.test', 'password' => 'password123']);
        $this->artisan('app:deployment-check')->expectsOutputToContain('default password still active')->assertFailed();
    }
}
