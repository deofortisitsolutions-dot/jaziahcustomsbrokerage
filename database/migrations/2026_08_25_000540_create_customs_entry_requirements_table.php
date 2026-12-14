<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customs_entry_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customs_entry_id')->constrained()->cascadeOnDelete();
            $table->string('requirement_type', 30)->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('PENDING')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->index();
            $table->foreignId('shipment_document_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customs_entry_requirements');
    }
};
