<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Billing;
use App\Models\BudgetLine;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\ShippingLine;
use App\Models\User;
use App\Services\LegacyWorkbookImportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DeploymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_billing_cannot_be_marked_paid_without_a_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipment();

        $this->actingAs($admin)->post(route('billings.store'), [
            'shipment_id' => $shipment->id,
            'invoice_no' => 'INV-SEC-1',
            'billing_date' => '2026-08-25',
            'amount' => 5000,
            'status' => 'PAID',
        ])->assertRedirect();

        $this->assertDatabaseHas('billings', ['invoice_no' => 'INV-SEC-1', 'status' => 'PENDING']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_operations_cannot_cascade_delete_shipment_financial_records(): void
    {
        $operations = User::factory()->create(['role' => 'operations']);
        $shipment = $this->shipment();
        Billing::create([
            'shipment_id' => $shipment->id,
            'invoice_no' => 'INV-PROTECTED',
            'billing_date' => '2026-08-25',
            'amount' => 1000,
            'status' => 'PENDING',
        ]);

        $this->actingAs($operations)->delete(route('shipments.destroy', $shipment))->assertStatus(422);

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('billings', ['invoice_no' => 'INV-PROTECTED']);
    }

    public function test_budget_preparer_cannot_approve_but_finance_can(): void
    {
        $preparer = User::factory()->create(['role' => 'customs_releasing']);
        $finance = User::factory()->create(['role' => 'finance_billing']);
        [$budget, $charge] = $this->budget($preparer);
        BudgetLine::create([
            'budget_request_id' => $budget->id,
            'charge_type_id' => $charge->id,
            'unit' => 'FIXED',
            'quantity' => 1,
            'unit_rate' => 100,
            'amount' => 100,
        ]);

        $this->actingAs($preparer)->post(route('budgets.approve', $budget))->assertForbidden();
        $this->actingAs($finance)->post(route('budgets.approve', $budget))->assertRedirect();

        $this->assertDatabaseHas('budget_requests', [
            'id' => $budget->id,
            'status' => 'APPROVED',
            'approved_by' => $finance->id,
        ]);
    }

    public function test_disbursement_cannot_exceed_remaining_approved_amount(): void
    {
        $finance = User::factory()->create(['role' => 'finance_billing']);
        [$budget] = $this->budget($finance, [
            'status' => 'APPROVED',
            'total_budget' => 100,
            'lacking_amount' => 100,
            'approved_by' => $finance->id,
            'approved_at' => now(),
        ]);

        $this->actingAs($finance)->post(route('budgets.disburse', $budget), [
            'amount' => 100.01,
            'disbursement_date' => '2026-08-25',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('disbursements', 0);
    }

    public function test_rate_master_accepts_per_rt_rates(): void
    {
        $admin = User::factory()->admin()->create();
        $port = Port::create(['code' => 'TEST', 'name' => 'Test Port']);
        $charge = ChargeType::create(['code' => 'RT_TEST', 'name' => 'RT Test', 'category' => 'RELEASING']);

        $this->actingAs($admin)->post(route('rates.store'), [
            'charge_type_id' => $charge->id,
            'port_id' => $port->id,
            'container_size' => 'LCL',
            'unit' => 'PER RT',
            'amount' => 250,
            'vat_rate' => 0,
            'vat_inclusive' => 1,
            'effective_from' => '2026-01-01',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('rates', ['charge_type_id' => $charge->id, 'unit' => 'PER RT']);
    }

    public function test_import_with_analysis_errors_cannot_be_committed(): void
    {
        $admin = User::factory()->admin()->create();
        $import = LegacyImport::create([
            'profile' => 'incoming_shipments',
            'original_name' => 'invalid.xlsx',
            'file_path' => 'imports/invalid.xlsx',
            'status' => 'ANALYZED WITH ERRORS',
            'rows_error' => 1,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('imports.commit', $import))->assertStatus(422);
    }

    public function test_import_analysis_reads_formatted_excel_serial_dates(): void
    {
        $path = $this->fixturePath('test-excel-date.xlsx');
        File::ensureDirectoryExists(dirname($path));
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('INCOMING SHIPMENTS DATA');
        $sheet->setCellValue('A4', 'C-12345');
        $sheet->setCellValue('B4', ExcelDate::PHPToExcel(new \DateTimeImmutable('2026-08-20')));
        $sheet->getStyle('B4')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_YYYYMMDD);
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        try {
            $analysis = app(LegacyWorkbookImportService::class)->analyze($path, 'incoming_shipments');
            $this->assertSame(1, $analysis['rows_detected']);
            $this->assertSame('2026-08-20', $analysis['sample'][0]['date_filed']);
        } finally {
            File::delete($path);
        }
    }

    public function test_import_analysis_rejects_contradictory_operational_dates(): void
    {
        $path = $this->fixturePath('test-invalid-date-order.xlsx');
        File::ensureDirectoryExists(dirname($path));
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('DAVAO- STORAGE & DETENTION');
        $sheet->setCellValue('B3', 'C-INVALID-DATES');
        $sheet->setCellValue('M3', '2026-08-20');
        $sheet->setCellValue('N3', '2026-08-19');
        $sheet->setCellValue('R3', '2026-08-22');
        $sheet->setCellValue('S3', '2026-08-21');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        try {
            $analysis = app(LegacyWorkbookImportService::class)->analyze($path, 'storage_detention');

            $this->assertSame(1, $analysis['rows_error']);
            $this->assertStringContainsString('Extended storage date', json_encode($analysis['errors']));
            $this->assertStringContainsString('Pull-out date', json_encode($analysis['errors']));
        } finally {
            File::delete($path);
        }
    }

    public function test_legacy_operational_charges_are_expenses_not_client_invoices(): void
    {
        $path = $this->fixturePath('test-operational-charges.xlsx');
        File::ensureDirectoryExists(dirname($path));
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('INCOMING SHIPMENTS DATA');
        $sheet->fromArray(['C-12345', '2026-08-20', 1, 40, 'EVERGREEN', 'BL-12345', 'TCLU1234567'], null, 'A4');
        $sheet->setCellValue('R4', 1000);
        $sheet->setCellValue('U4', 'PAID');
        $sheet->setCellValue('W4', 2000);
        $sheet->setCellValue('X4', 'PAID');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        try {
            $import = LegacyImport::create(['profile' => 'incoming_shipments', 'original_name' => basename($path), 'file_path' => 'imports/'.basename($path)]);
            app(LegacyWorkbookImportService::class)->commit($import);

            $this->assertDatabaseCount('actual_expenses', 2);
            $this->assertDatabaseCount('billings', 0);
        } finally {
            File::delete($path);
        }
    }

    public function test_releasing_import_reuses_the_existing_entry_shipment(): void
    {
        $line = ShippingLine::create(['name' => 'EVERGREEN']);
        $shipment = Shipment::create(['shipment_ref' => (string) Str::uuid(), 'bl_no' => 'EGLV123456789', 'shipping_line_id' => $line->id]);
        $entry = CustomsEntry::create(['shipment_id' => $shipment->id, 'entry_no' => 'C-12345']);
        $path = $this->fixturePath('test-releasing-identity.xlsx');
        File::ensureDirectoryExists(dirname($path));
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('RELEASING');
        $sheet->fromArray([1, 'C-12345', 'JSTEEL', 'SHIPPER', 'EVERGREEN - EGLV123456789', 'TCLU1234567', 'S31'], null, 'A6');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        try {
            $import = LegacyImport::create(['profile' => 'releasing_monitoring', 'original_name' => 'Releasing August 24-28, 2026.xlsx', 'file_path' => 'imports/'.basename($path)]);
            app(LegacyWorkbookImportService::class)->commit($import);

            $this->assertDatabaseCount('shipments', 1);
            $this->assertSame($shipment->id, $entry->fresh()->shipment_id);
            $this->assertSame($line->id, $shipment->fresh()->shipping_line_id);
        } finally {
            File::delete($path);
        }
    }

    public function test_container_deposit_status_import_reconciles_an_aggregate_row(): void
    {
        $incomingPath = $this->fixturePath('test-deposit-incoming.xlsx');
        $statusPath = $this->fixturePath('test-deposit-status.xlsx');
        File::ensureDirectoryExists(dirname($incomingPath));

        $incoming = new Spreadsheet;
        $incomingSheet = $incoming->getActiveSheet();
        $incomingSheet->setTitle('INCOMING SHIPMENTS DATA');
        $incomingSheet->fromArray(['C-12345', '2026-08-20', 1, 40, 'EVERGREEN', 'BL-12345', 'TCLU1234567'], null, 'A4');
        $incomingSheet->setCellValue('S4', 15000);
        (new Xlsx($incoming))->save($incomingPath);
        $incoming->disconnectWorksheets();

        $status = new Spreadsheet;
        $statusSheet = $status->getActiveSheet();
        $statusSheet->setTitle('CONDEP STATUS');
        $statusSheet->fromArray(['C-12345', '2026-08-20', 'EVERGREEN', 'CLIENT', 'BL-12345', '1X40', '1X40', 15000, 'REFUNDED'], null, 'A2');
        (new Xlsx($status))->save($statusPath);
        $status->disconnectWorksheets();

        try {
            $service = app(LegacyWorkbookImportService::class);
            $service->commit(LegacyImport::create(['profile' => 'incoming_shipments', 'original_name' => basename($incomingPath), 'file_path' => 'imports/'.basename($incomingPath)]));
            $service->commit(LegacyImport::create(['profile' => 'condep_status', 'original_name' => basename($statusPath), 'file_path' => 'imports/'.basename($statusPath)]));

            $this->assertDatabaseCount('container_deposits', 1);
            $this->assertDatabaseHas('container_deposits', ['amount' => 15000, 'status' => 'REFUNDED']);
            $this->assertNotNull(CustomsEntry::where('entry_no', 'C-12345')->firstOrFail()->deposits()->firstOrFail()->container_id);
        } finally {
            File::delete([$incomingPath, $statusPath]);
        }
    }

    public function test_audit_log_redacts_password_hashes(): void
    {
        $user = User::factory()->create();
        $user->update(['password' => Hash::make('ReplacementPassword123!')]);
        $log = ActivityLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('action', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->old_values ?? []);
        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
    }

    public function test_reseeding_does_not_restore_the_default_admin_password(): void
    {
        User::factory()->create([
            'email' => 'admin@shipment.local',
            'password' => Hash::make('AlreadyRotatedPassword123!'),
            'role' => 'admin',
        ]);

        app(DatabaseSeeder::class)->run();

        $admin = User::where('email', 'admin@shipment.local')->firstOrFail();
        $this->assertTrue(Hash::check('AlreadyRotatedPassword123!', $admin->password));
        $this->assertFalse(Hash::check('ChangeMe123!', $admin->password));
    }

    private function shipment(): Shipment
    {
        return Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'bl_no' => 'BL-'.Str::random(10),
            'shipment_status' => 'ON PROCESS',
        ]);
    }

    private function fixturePath(string $file): string
    {
        return sys_get_temp_dir()
            .DIRECTORY_SEPARATOR.'jaziah-tests'
            .DIRECTORY_SEPARATOR.'private'
            .DIRECTORY_SEPARATOR.'imports'
            .DIRECTORY_SEPARATOR.$file;
    }

    private function budget(User $requester, array $overrides = []): array
    {
        $shipment = $this->shipment();
        $entry = CustomsEntry::create([
            'shipment_id' => $shipment->id,
            'entry_no' => 'ENTRY-'.Str::random(10),
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);
        $charge = ChargeType::create([
            'code' => 'CHARGE-'.Str::random(8),
            'name' => 'Test Charge',
            'category' => 'RELEASING',
        ]);
        $budget = BudgetRequest::create(array_merge([
            'customs_entry_id' => $entry->id,
            'budget_no' => 'BUD-'.Str::random(12),
            'status' => 'FOR APPROVAL',
            'requested_by' => $requester->id,
            'requested_at' => now(),
        ], $overrides));

        return [$budget, $charge];
    }
}
