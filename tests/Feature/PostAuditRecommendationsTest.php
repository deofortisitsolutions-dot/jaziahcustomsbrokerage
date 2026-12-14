<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\ActualExpense;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\Consignee;
use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\CustomsEntryRequirement;
use App\Models\LegacyImport;
use App\Models\Payment;
use App\Models\Rate;
use App\Models\ShipmentDocument;
use App\Models\User;
use App\Services\RateCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PostAuditRecommendationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_details_are_hidden_per_module_permission_on_job_pages(): void
    {
        $entry = CustomsEntry::factory()->create();
        $charge = ChargeType::create(['code' => 'VISIBILITY', 'name' => 'Visibility', 'category' => 'RELEASING']);
        Billing::create([
            'shipment_id' => $entry->shipment_id,
            'customs_entry_id' => $entry->id,
            'billing_date' => today(),
            'amount' => 1234.56,
            'status' => 'PENDING',
        ]);
        BudgetRequest::create([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'VISIBILITY-BUDGET',
            'status' => 'DRAFT',
            'total_budget' => 2345.67,
        ]);
        ActualExpense::create([
            'customs_entry_id' => $entry->id,
            'charge_type_id' => $charge->id,
            'amount' => 3456.78,
            'expense_date' => today(),
        ]);

        $operations = User::factory()->create(['role' => 'operations']);
        $this->actingAs($operations)
            ->get(route('shipments.show', $entry->shipment))
            ->assertOk()
            ->assertDontSee('Billing')
            ->assertDontSee('1,234.56');
        $this->get(route('customs-entries.show', $entry))
            ->assertOk()
            ->assertDontSee('Releasing Budgets')
            ->assertDontSee('Actual Expenses')
            ->assertDontSee('2,345.67')
            ->assertDontSee('3,456.78');

        $releasing = User::factory()->create(['role' => 'customs_releasing']);
        $this->actingAs($releasing)
            ->get(route('shipments.show', $entry->shipment))
            ->assertOk()
            ->assertDontSee('Billing')
            ->assertDontSee('1,234.56');
        $this->get(route('customs-entries.show', $entry))
            ->assertOk()
            ->assertSee('Releasing Budgets')
            ->assertSee('Actual Expenses')
            ->assertDontSee('1,234.56');

        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($viewer)
            ->get(route('shipments.show', $entry->shipment))
            ->assertOk()
            ->assertSee('Billing')
            ->assertSee('1,234.56');
        $this->get(route('customs-entries.show', $entry))
            ->assertOk()
            ->assertSee('Releasing Budgets')
            ->assertDontSee('Actual Expenses')
            ->assertDontSee('3,456.78');
    }

    public function test_closed_jobs_reject_new_financial_records_and_edits(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $entry = CustomsEntry::factory()->create(['status' => 'CLOSED', 'current_stage' => 'CLOSED']);
        $entry->shipment->update(['shipment_status' => 'CLOSED']);
        $charge = ChargeType::create(['code' => 'CLOSED-JOB', 'name' => 'Closed Job', 'category' => 'RELEASING']);

        $this->post(route('budgets.store'), [
            'customs_entry_id' => $entry->id,
            'charge_type_ids' => [$charge->id],
        ])->assertSessionHasErrors('customs_entry_id');

        $this->post(route('billings.store'), [
            'shipment_id' => $entry->shipment_id,
            'customs_entry_id' => $entry->id,
            'billing_date' => today()->toDateString(),
            'amount' => 100,
            'status' => 'PENDING',
        ])->assertSessionHasErrors('customs_entry_id');

        $this->post(route('expenses.store'), [
            'customs_entry_id' => $entry->id,
            'charge_type_id' => $charge->id,
            'amount' => 100,
            'expense_date' => today()->toDateString(),
        ])->assertSessionHasErrors('customs_entry_id');

        $this->post(route('container-deposits.store'), [
            'customs_entry_id' => $entry->id,
            'amount' => 100,
            'status' => 'REQUIRED',
        ])->assertSessionHasErrors('customs_entry_id');

        $this->put(route('customs-entries.update', $entry), [
            'shipment_id' => $entry->shipment_id,
            'entry_no' => $entry->entry_no,
            'status' => 'CLOSED',
            'current_stage' => 'CLOSED',
            'cargo_quantity' => 99,
        ])->assertSessionHasErrors('customs_entry_id');

        $this->put(route('shipments.update', $entry->shipment), [
            'shipment_status' => 'CLOSED',
            'notes' => 'Changed after closure',
        ])->assertSessionHasErrors('shipment_id');

        $this->assertDatabaseCount('budget_requests', 0);
        $this->assertDatabaseCount('billings', 0);
        $this->assertDatabaseCount('actual_expenses', 0);
        $this->assertDatabaseCount('container_deposits', 0);
        $this->assertNull($entry->fresh()->cargo_quantity);
    }

    public function test_last_active_administrator_cannot_be_demoted_or_deactivated(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $data = ['name' => $admin->name, 'email' => $admin->email, 'role' => 'viewer', 'is_active' => false];

        $this->put(route('users.update', $admin), $data)->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);

        $otherAdmin = User::factory()->admin()->create();
        $this->put(route('users.update', $admin), $data)->assertSessionHasNoErrors();
        $this->assertSame('viewer', $admin->fresh()->role);
        $this->assertFalse($admin->fresh()->is_active);
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_completed_requirement_evidence_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $entry = CustomsEntry::factory()->create(['status' => 'CLOSED', 'current_stage' => 'CLOSED']);
        $entry->shipment->update(['shipment_status' => 'CLOSED']);
        $path = 'documents/completed-requirement.pdf';
        Storage::disk('local')->put($path, 'evidence');
        $document = ShipmentDocument::create([
            'shipment_id' => $entry->shipment_id,
            'customs_entry_id' => $entry->id,
            'document_type' => 'PDEA',
            'original_name' => 'clearance.pdf',
            'file_path' => $path,
            'uploaded_by' => $admin->id,
        ]);
        CustomsEntryRequirement::create([
            'customs_entry_id' => $entry->id,
            'requirement_type' => 'PDEA',
            'title' => 'Completed clearance',
            'status' => 'COMPLETED',
            'shipment_document_id' => $document->id,
        ]);

        $this->delete(route('documents.destroy', $document))->assertSessionHasErrors('document');

        $this->assertDatabaseHas('shipment_documents', ['id' => $document->id]);
        $this->assertTrue(Storage::disk('local')->exists($path));
        Storage::disk('local')->delete($path);
    }

    public function test_duplicate_consignee_name_returns_a_validation_error(): void
    {
        $admin = User::factory()->admin()->create();
        Consignee::create(['name' => 'Unique Consignee']);

        $this->actingAs($admin)->post(route('master.store', 'consignees'), [
            'name' => 'Unique Consignee',
            'code' => 'DUPLICATE-CONSIGNEE',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('consignees', 1);
    }

    public function test_manual_budget_line_accepts_an_omitted_optional_description(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create();
        $budget = \App\Models\BudgetRequest::create([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'OPTIONAL-DESCRIPTION',
            'status' => 'DRAFT',
        ]);
        $charge = ChargeType::create(['code' => 'OPTIONAL-DESC', 'name' => 'Optional Description', 'category' => 'RELEASING']);

        $this->actingAs($admin)->post(route('budgets.lines.store', $budget), [
            'charge_type_id' => $charge->id,
            'unit' => 'FIXED',
            'quantity' => 1,
            'unit_rate' => 250,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('budget_lines', [
            'budget_request_id' => $budget->id,
            'description' => 'Optional Description',
        ]);
    }

    public function test_submitted_budget_can_be_returned_or_rejected_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create();
        $charge = ChargeType::create(['code' => 'REVIEW-BUDGET', 'name' => 'Review Budget', 'category' => 'RELEASING']);
        $budget = \App\Models\BudgetRequest::create([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'REVIEW-RETURN',
            'status' => 'FOR APPROVAL',
        ]);

        $this->actingAs($admin)->post(route('budgets.return-for-correction', $budget), ['reason' => 'Attach the missing quote.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('RETURNED', $budget->fresh()->status);
        $this->assertStringContainsString('Attach the missing quote.', $budget->fresh()->notes);

        $this->post(route('budgets.lines.store', $budget), [
            'charge_type_id' => $charge->id,
            'unit' => 'FIXED',
            'quantity' => 1,
            'unit_rate' => 250,
        ])->assertSessionHasNoErrors();
        $this->post(route('budgets.submit', $budget))->assertSessionHasNoErrors();
        $this->post(route('budgets.reject', $budget), ['reason' => 'Not approved for this shipment.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('REJECTED', $budget->fresh()->status);
        $this->assertStringContainsString('Not approved for this shipment.', $budget->fresh()->notes);

        $approved = \App\Models\BudgetRequest::create([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'APPROVED-LINE-LOCK',
            'status' => 'APPROVED',
        ]);
        $this->post(route('budgets.lines.store', $approved), [
            'charge_type_id' => $charge->id,
            'unit' => 'FIXED',
            'quantity' => 1,
            'unit_rate' => 250,
        ])->assertStatus(422);
    }

    public function test_import_cannot_reduce_invoice_below_received_payments(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $firstFile = $this->writeWorkbook('mnl-invoice-1000.xlsx', '2026 MNL SHIPMENTS', [
            'A4' => 'C-IMPORT-PAY',
            'B4' => '2026-12-01',
            'F4' => 'IMPORT-PAY-BL',
            'N4' => 'ON PROCESS',
            'X4' => 1000,
            'Y4' => 'PENDING',
        ]);
        $this->commitUpload('mnl_shipments', $firstFile, 'mnl-invoice-1000.xlsx');
        $billing = Billing::firstOrFail();
        $this->post(route('billings.payment', $billing), [
            'amount' => 1000,
            'payment_date' => today()->toDateString(),
        ])->assertSessionHasNoErrors();

        $changedFile = $this->writeWorkbook('mnl-invoice-500.xlsx', '2026 MNL SHIPMENTS', [
            'A4' => 'C-IMPORT-PAY',
            'B4' => '2026-12-01',
            'F4' => 'IMPORT-PAY-BL',
            'N4' => 'ON PROCESS',
            'X4' => 500,
            'Y4' => 'PENDING',
        ]);
        $result = $this->commitUpload('mnl_shipments', $changedFile, 'mnl-invoice-500.xlsx');

        $this->assertSame('COMMITTED WITH ERRORS', $result->fresh()->status);
        $this->assertSame(1000.0, (float) $billing->fresh()->amount);
        $this->assertSame(1000.0, (float) Payment::where('billing_id', $billing->id)->sum('amount'));
        $this->assertSame('PAID', $billing->fresh()->status);
    }

    public function test_changed_releasing_workbook_reconciles_existing_business_row(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $firstFile = $this->writeWorkbook('releasing-row-first.xlsx', 'RELEASING', [
            'B6' => 'C-IMPORT-ROW',
            'E6' => 'IMPORT-ROW-BL',
            'C48' => 100,
            'D48' => 200,
            'AG6' => 'Original note',
        ]);
        $this->commitUpload('releasing_monitoring', $firstFile, 'releasing-row-first.xlsx');
        $budget = BudgetRequest::firstOrFail();
        $this->assertSame(300.0, (float) $budget->total_budget);
        $this->assertSame('C-IMPORT-ROW', CustomsEntry::findOrFail($budget->customs_entry_id)->entry_no);
        $this->assertSame('LEGACY-REL-'.$budget->customs_entry_id, $budget->budget_no);
        $budget->update(['budget_no' => 'LEGACY-REL-999-'.$budget->customs_entry_id]);

        $changedFile = $this->writeWorkbook('releasing-row-changed.xlsx', 'RELEASING', [
            'B6' => 'C-IMPORT-ROW',
            'E6' => 'IMPORT-ROW-BL',
            'C48' => 100,
            'D48' => 0,
            'AG6' => 'Updated note',
        ]);
        $preview = $this->analyzeUpload('releasing_monitoring', $changedFile, 'releasing-row-changed.xlsx');

        $this->assertStringContainsString('matches existing budget', json_encode($preview->analysis));
        $this->commitImport($preview);
        $this->assertDatabaseCount('budget_requests', 1);
        $this->assertSame(100.0, (float) $budget->fresh()->total_budget);
        $this->assertDatabaseCount('budget_lines', 1);

        $budget->update(['status' => 'APPROVED']);
        $approvedFile = $this->writeWorkbook('releasing-row-approved.xlsx', 'RELEASING', [
            'B6' => 'C-IMPORT-ROW',
            'E6' => 'IMPORT-ROW-BL',
            'C48' => 300,
            'D48' => 0,
            'AG6' => 'Changed after approval',
        ]);
        $approvedImport = $this->analyzeUpload('releasing_monitoring', $approvedFile, 'releasing-row-approved.xlsx');
        $this->commitImport($approvedImport);
        $this->assertDatabaseCount('budget_requests', 1);
        $this->assertSame(100.0, (float) $budget->fresh()->total_budget);
        $this->assertSame('APPROVED', $budget->fresh()->status);
    }

    public function test_container_number_and_size_cannot_change_when_linked_to_a_closed_job(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = CustomsEntry::factory()->create(['status' => 'CLOSED', 'current_stage' => 'CLOSED']);
        $container = Container::create(['container_no' => 'OLD1234567', 'size' => '20', 'status' => 'ACTIVE']);
        $entry->containers()->attach($container);

        $this->actingAs($admin)->put(route('containers.update', $container), [
            'container_no' => 'NEW1234567',
            'size' => '40',
            'status' => 'ACTIVE',
        ])->assertSessionHasErrors(['container_no', 'size']);

        $this->assertSame('OLD1234567', $container->fresh()->container_no);
        $this->assertSame('20', $container->fresh()->size);

        $this->put(route('containers.update', $container), [
            'container_no' => 'OLD1234567',
            'size' => '20',
            'status' => 'ACTIVE',
            'notes' => 'Maintenance note updated',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Maintenance note updated', $container->fresh()->notes);
    }

    public function test_open_entry_deposit_is_allowed_for_a_container_also_linked_to_a_closed_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $closedEntry = CustomsEntry::factory()->create(['status' => 'CLOSED', 'current_stage' => 'CLOSED']);
        $openEntry = CustomsEntry::factory()->create();
        $container = Container::create(['container_no' => 'SHARED12345', 'size' => '20', 'status' => 'ACTIVE']);
        $closedEntry->containers()->attach($container);
        $openEntry->containers()->attach($container);

        $this->actingAs($admin)->post(route('container-deposits.store'), [
            'customs_entry_id' => $openEntry->id,
            'container_id' => $container->id,
            'amount' => 500,
            'status' => 'REQUIRED',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('container_deposits', [
            'customs_entry_id' => $openEntry->id,
            'container_id' => $container->id,
            'amount' => 500,
        ]);
    }

    public function test_workbook_import_cannot_change_a_closed_job(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $entry = CustomsEntry::factory()->create(['status' => 'CLOSED', 'current_stage' => 'CLOSED']);
        $entry->shipment->update(['shipment_status' => 'CLOSED']);
        $file = $this->writeWorkbook('closed-job-import.xlsx', '2026 MNL SHIPMENTS', [
            'A4' => $entry->entry_no,
            'B4' => '2026-12-01',
            'F4' => $entry->shipment->bl_no,
            'N4' => 'ON PROCESS',
            'X4' => 500,
            'Y4' => 'PENDING',
        ]);

        $import = $this->commitUpload('mnl_shipments', $file, 'closed-job-import.xlsx');

        $this->assertSame('COMMITTED WITH ERRORS', $import->fresh()->status);
        $this->assertDatabaseCount('billings', 0);
        $this->assertSame('CLOSED', $entry->fresh()->status);
        $this->assertSame('CLOSED', $entry->shipment->fresh()->shipment_status);
    }

    public function test_storage_extensions_are_free_through_the_effective_deadline_and_future_days_are_not_billed(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        try {
            $entry = CustomsEntry::factory()->create([
                'storage_last_date' => '2026-12-01',
                'extended_storage_date' => '2026-12-10',
            ]);
            $rate = new Rate(['unit' => 'PER DAY']);
            $calculator = app(RateCalculatorService::class);

            $this->assertSame(0.0, $calculator->quantity($entry, $rate));

            $entry->update(['extended_storage_date' => '2026-12-02', 'pull_out_date' => null]);
            $this->assertSame(2.0, $calculator->quantity($entry->fresh(), $rate));

            $entry->update(['pull_out_date' => '2026-12-03']);
            $this->assertSame(1.0, $calculator->quantity($entry->fresh(), $rate));
        } finally {
            Carbon::setTestNow();
        }
    }

    private function writeWorkbook(string $filename, string $sheetName, array $cells): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($sheetName);
        foreach ($cells as $address => $value) {
            $sheet->setCellValue($address, $value);
        }

        $relativePath = 'imports/recommendations-'.$filename;
        $absolutePath = Storage::disk('local')->path($relativePath);
        if (! is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0777, true);
        }
        (new Xlsx($book))->save($absolutePath);

        return $absolutePath;
    }

    private function analyzeUpload(string $profile, string $path, string $name): LegacyImport
    {
        try {
            $this->post(route('imports.analyze'), [
                'profile' => $profile,
                'workbook' => new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])->assertSessionHasNoErrors();
        } finally {
            Storage::disk('local')->delete('imports/'.basename($path));
        }

        return LegacyImport::latest('id')->firstOrFail();
    }

    private function commitUpload(string $profile, string $path, string $name): LegacyImport
    {
        $import = $this->analyzeUpload($profile, $path, $name);
        $this->commitImport($import);

        return $import->fresh();
    }

    private function commitImport(LegacyImport $import): void
    {
        try {
            $this->post(route('imports.commit', $import))->assertSessionHasNoErrors();
        } finally {
            Storage::disk('local')->delete($import->file_path);
        }
    }
}
