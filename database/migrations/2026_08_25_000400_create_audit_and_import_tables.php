<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('auditable_type');
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->string('action', 30);
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['auditable_type', 'auditable_id']);
        });
        Schema::create('legacy_imports', function (Blueprint $t) {
            $t->id();
            $t->string('profile', 50);
            $t->string('original_name');
            $t->string('file_path');
            $t->string('worksheet')->nullable();
            $t->string('status', 30)->default('UPLOADED');
            $t->unsignedInteger('rows_detected')->default(0);
            $t->unsignedInteger('rows_valid')->default(0);
            $t->unsignedInteger('rows_warning')->default(0);
            $t->unsignedInteger('rows_error')->default(0);
            $t->json('analysis')->nullable();
            $t->json('error_report')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('committed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_imports');
        Schema::dropIfExists('activity_logs');
    }
};
