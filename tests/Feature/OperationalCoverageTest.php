<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use App\Models\CustomsEntry;
use App\Models\LegacyImport;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_routes_follow_the_configured_permission_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $operations = User::factory()->create(['role' => 'operations']);
        $releasing = User::factory()->create(['role' => 'customs_releasing']);
        $finance = User::factory()->create(['role' => 'finance_billing']);
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($operations)->get(route('imports.index'))->assertOk();
        $this->actingAs($operations)->get(route('budgets.index'))->assertForbidden();
        $this->actingAs($releasing)->get(route('budgets.create'))->assertOk();
        $this->actingAs($releasing)->get(route('users.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('billings.index'))->assertOk();
        $this->actingAs($finance)->get(route('shipments.create'))->assertForbidden();
        $this->actingAs($viewer)->get(route('shipments.index'))->assertOk();
        $this->actingAs($viewer)->get(route('master.home'))->assertForbidden();
    }

    public function test_private_document_upload_download_and_delete_workflow(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipment();

        $this->actingAs($admin)->post(route('documents.store'), [
            'shipment_id' => $shipment->id,
            'document_type' => 'COMMERCIAL INVOICE',
            'file' => UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $document = $shipment->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('documents.download', $document))->assertOk()->assertDownload('invoice.pdf');
        $this->delete(route('documents.destroy', $document))->assertRedirect();
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_report_exports_generate_csv_and_xlsx_downloads(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipment();
        CustomsEntry::factory()->create(['shipment_id' => $shipment->id]);

        $this->actingAs($admin)
            ->get(route('reports.export', ['format' => 'csv', 'report' => 'shipments']))
            ->assertOk()
            ->assertDownload();
        $this->get(route('reports.export', ['format' => 'xlsx', 'report' => 'shipments']))
            ->assertOk()
            ->assertDownload();
    }

    public function test_deadline_command_creates_and_resolves_operational_alerts(): void
    {
        $entry = CustomsEntry::factory()->create(['storage_last_date' => today(), 'pull_out_date' => null]);

        $this->artisan('shipments:scan-deadlines')->assertSuccessful();
        $this->assertDatabaseHas('system_alerts', [
            'customs_entry_id' => $entry->id,
            'type' => 'STORAGE',
            'resolved_at' => null,
        ]);

        $entry->update(['pull_out_date' => today()]);
        $this->artisan('shipments:scan-deadlines')->assertSuccessful();
        $this->assertNotNull($entry->alerts()->firstOrFail()->resolved_at);
    }

    public function test_interrupted_imports_are_expired_for_retry(): void
    {
        LegacyImport::create([
            'profile' => 'incoming_shipments',
            'original_name' => 'interrupted.xlsx',
            'file_path' => 'imports/interrupted.xlsx',
            'status' => 'ANALYZING',
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        $this->artisan('imports:expire-stale')->assertSuccessful();
        $this->assertDatabaseHas('legacy_imports', ['status' => 'FAILED']);
    }

    public function test_admin_can_manage_stored_website_inquiries(): void
    {
        $admin = User::factory()->admin()->create();
        $viewer = User::factory()->create(['role' => 'viewer']);
        $inquiry = ContactInquiry::create([
            'name' => 'Prospective Client',
            'email' => 'client@example.com',
            'subject' => 'Customs support',
            'message' => 'Please contact us.',
        ]);

        $this->actingAs($viewer)->get(route('inquiries.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('inquiries.index'))->assertOk()->assertSee('Prospective Client');
        $this->patch(route('inquiries.update', $inquiry), ['status' => 'RESOLVED'])->assertRedirect();

        $this->assertDatabaseHas('contact_inquiries', [
            'id' => $inquiry->id,
            'status' => 'RESOLVED',
            'handled_by' => $admin->id,
        ]);
    }

    public function test_active_user_login_regenerates_access_and_inactive_user_is_rejected(): void
    {
        $active = User::factory()->create(['password' => Hash::make('ValidPassword123!')]);
        $inactive = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('ValidPassword123!'),
            'is_active' => false,
        ]);

        $this->post(route('login.attempt'), ['email' => $active->email, 'password' => 'ValidPassword123!'])
            ->assertRedirect(route('dashboard'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.attempt'), ['email' => $inactive->email, 'password' => 'ValidPassword123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function shipment(): Shipment
    {
        return Shipment::create([
            'shipment_ref' => (string) Str::uuid(),
            'bl_no' => 'TEST-'.Str::random(10),
            'shipment_status' => 'ON PROCESS',
        ]);
    }
}
