<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->uuid('shipment_ref')->unique();
            $t->string('bl_no')->nullable()->index();
            $t->foreignId('consignee_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('consignor_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('shipping_line_id')->nullable()->constrained()->nullOnDelete();
            $t->string('vessel')->nullable();
            $t->string('voyage_no')->nullable();
            $t->date('eta')->nullable();
            $t->date('arrival_date')->nullable();
            $t->text('commodity')->nullable();
            $t->string('origin_port')->nullable();
            $t->foreignId('destination_port_id')->nullable()->constrained('ports')->nullOnDelete();
            $t->string('delivery_location')->nullable();
            $t->string('shipment_status', 40)->default('ON PROCESS')->index();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('containers', function (Blueprint $t) {
            $t->id();
            $t->string('container_no')->unique();
            $t->string('size', 20)->nullable()->index();
            $t->string('type', 30)->nullable();
            $t->string('status', 40)->default('ACTIVE')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('customs_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('entry_no')->unique();
            $t->string('split_label')->nullable();
            $t->decimal('cargo_quantity', 12, 3)->nullable();
            $t->string('cargo_quantity_unit', 30)->nullable();
            $t->date('date_filed')->nullable();
            $t->foreignId('port_id')->nullable()->constrained('ports')->nullOnDelete();
            $t->string('selectivity', 20)->nullable()->index();
            $t->string('status', 40)->default('ON PROCESS')->index();
            $t->string('current_stage', 40)->default('FILED')->index();
            $t->date('storage_last_date')->nullable();
            $t->date('extended_storage_date')->nullable();
            $t->date('do_last_date')->nullable();
            $t->date('detention_start_date')->nullable();
            $t->string('detention_terms')->nullable();
            $t->foreignId('trucking_provider_id')->nullable()->constrained()->nullOnDelete();
            $t->date('released_date')->nullable();
            $t->date('pull_out_date')->nullable();
            $t->date('delivery_date')->nullable();
            $t->timestamp('etrade_registered_at')->nullable();
            $t->timestamp('etrade_selected_at')->nullable();
            $t->timestamp('etrade_assessed_at')->nullable();
            $t->timestamp('etrade_paid_at')->nullable();
            $t->string('portal_status')->nullable();
            $t->string('folder_location')->nullable();
            $t->foreignId('examiner_id')->nullable()->constrained('customs_personnel')->nullOnDelete();
            $t->foreignId('appraiser_id')->nullable()->constrained('customs_personnel')->nullOnDelete();
            $t->text('annotation')->nullable();
            $t->text('requirements')->nullable();
            $t->timestamps();
        });
        Schema::create('customs_entry_container', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customs_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('container_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['customs_entry_id', 'container_id']);
        });
        Schema::create('shipment_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('customs_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('document_type', 50)->index();
            $t->string('original_name');
            $t->string('file_path');
            $t->string('status', 30)->default('ACTIVE');
            $t->date('expires_at')->nullable();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('system_alerts', function (Blueprint $t) {
            $t->id();
            $t->string('fingerprint')->unique();
            $t->foreignId('customs_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type', 40)->index();
            $t->string('severity', 20)->default('warning');
            $t->string('message');
            $t->date('due_date')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['system_alerts', 'shipment_documents', 'customs_entry_container', 'customs_entries', 'containers', 'shipments'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
