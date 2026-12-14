<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releasing_batches', function (Blueprint $t) {
            $t->id();
            $t->string('batch_code')->unique();
            $t->date('date_from');
            $t->date('date_to');
            $t->string('status', 30)->default('OPEN');
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('releasing_batch_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('releasing_batch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customs_entry_id')->constrained()->cascadeOnDelete();
            $t->unique(['releasing_batch_id', 'customs_entry_id'], 'batch_entry_unique');
        });
        Schema::create('rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('port_id')->nullable()->constrained('ports')->nullOnDelete();
            $t->foreignId('charge_type_id')->constrained()->cascadeOnDelete();
            $t->string('container_size', 20)->nullable();
            $t->string('cargo_type')->nullable();
            $t->string('selectivity', 20)->nullable();
            $t->string('unit', 30)->default('FIXED');
            $t->decimal('amount', 15, 4);
            $t->decimal('vat_rate', 7, 4)->default(0);
            $t->boolean('vat_inclusive')->default(true);
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['charge_type_id', 'effective_from']);
        });
        Schema::create('budget_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customs_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('releasing_batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('budget_no')->unique();
            $t->string('status', 30)->default('DRAFT')->index();
            $t->decimal('cash_on_hand', 15, 2)->default(0);
            $t->decimal('already_paid', 15, 2)->default(0);
            $t->decimal('total_budget', 15, 2)->default(0);
            $t->decimal('lacking_amount', 15, 2)->default(0);
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('requested_at')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('budget_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('budget_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('charge_type_id')->constrained()->restrictOnDelete();
            $t->foreignId('rate_id')->nullable()->constrained()->nullOnDelete();
            $t->string('description')->nullable();
            $t->string('unit', 30)->default('FIXED');
            $t->decimal('quantity', 12, 3)->default(1);
            $t->decimal('unit_rate', 15, 4)->default(0);
            $t->decimal('vat_rate', 7, 4)->default(0);
            $t->decimal('amount', 15, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('disbursements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('budget_request_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 15, 2);
            $t->date('disbursement_date');
            $t->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference_no')->nullable();
            $t->string('status', 30)->default('RELEASED');
            $t->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('actual_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customs_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('budget_request_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('charge_type_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 15, 2);
            $t->date('expense_date');
            $t->string('payee')->nullable();
            $t->string('receipt_no')->nullable();
            $t->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('liquidations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('budget_request_id')->unique()->constrained()->cascadeOnDelete();
            $t->decimal('total_budget', 15, 2)->default(0);
            $t->decimal('total_disbursed', 15, 2)->default(0);
            $t->decimal('total_actual', 15, 2)->default(0);
            $t->decimal('additional_releasing', 15, 2)->default(0);
            $t->decimal('reimbursement', 15, 2)->default(0);
            $t->decimal('cash_return', 15, 2)->default(0);
            $t->decimal('variance', 15, 2)->default(0);
            $t->string('status', 30)->default('DRAFT');
            $t->foreignId('liquidated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('liquidated_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('container_deposits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customs_entry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('container_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('shipping_line_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('status', 30)->default('NOT REQUIRED')->index();
            $t->date('paid_at')->nullable();
            $t->date('for_refund_at')->nullable();
            $t->date('refunded_at')->nullable();
            $t->decimal('refund_amount', 15, 2)->nullable();
            $t->string('reference_no')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('billings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customs_entry_id')->nullable()->constrained()->nullOnDelete();
            $t->string('invoice_no')->nullable()->unique();
            $t->date('billing_date');
            $t->date('due_date')->nullable();
            $t->decimal('amount', 15, 2);
            $t->string('status', 30)->default('PENDING')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('billing_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('billing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('charge_type_id')->nullable()->constrained()->nullOnDelete();
            $t->string('description');
            $t->decimal('amount', 15, 2);
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('billing_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 15, 2);
            $t->date('payment_date');
            $t->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference_no')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payments', 'billing_lines', 'billings', 'container_deposits', 'liquidations', 'actual_expenses', 'disbursements', 'budget_lines', 'budget_requests', 'rates', 'releasing_batch_entries', 'releasing_batches'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
