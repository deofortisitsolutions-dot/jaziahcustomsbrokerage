<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidations', function (Blueprint $table) {
            $table->string('reimbursement_status', 30)->default('NOT REQUIRED')->after('reimbursement');
            $table->foreignId('reimbursement_settled_by')->nullable()->after('reimbursement_status')->constrained('users')->nullOnDelete();
            $table->timestamp('reimbursement_settled_at')->nullable()->after('reimbursement_settled_by');
            $table->string('cash_return_status', 30)->default('NOT REQUIRED')->after('cash_return');
            $table->foreignId('cash_return_settled_by')->nullable()->after('cash_return_status')->constrained('users')->nullOnDelete();
            $table->timestamp('cash_return_settled_at')->nullable()->after('cash_return_settled_by');
        });
    }

    public function down(): void
    {
        Schema::table('liquidations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reimbursement_settled_by');
            $table->dropConstrainedForeignId('cash_return_settled_by');
            $table->dropColumn([
                'reimbursement_status',
                'reimbursement_settled_at',
                'cash_return_status',
                'cash_return_settled_at',
            ]);
        });
    }
};
