<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('assigned_location_name')->nullable()->after('job_title');
            $table->decimal('assigned_latitude', 10, 7)->nullable()->after('assigned_location_name');
            $table->decimal('assigned_longitude', 10, 7)->nullable()->after('assigned_latitude');
            $table->unsignedInteger('attendance_radius_meters')->default(150)->after('assigned_longitude');
            $table->time('shift_start')->nullable()->after('attendance_radius_meters');
            $table->time('shift_end')->nullable()->after('shift_start');
            $table->longText('face_descriptor')->nullable()->after('shift_end');
            $table->timestamp('face_enrolled_at')->nullable()->after('face_descriptor');
            $table->unsignedBigInteger('face_enrolled_by')->nullable()->after('face_enrolled_at');
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->string('verification_method', 30)->nullable()->after('status');
            $table->decimal('clock_in_face_distance', 6, 4)->nullable();
            $table->decimal('clock_in_latitude', 10, 7)->nullable();
            $table->decimal('clock_in_longitude', 10, 7)->nullable();
            $table->decimal('clock_in_accuracy_meters', 8, 2)->nullable();
            $table->decimal('clock_in_distance_meters', 10, 2)->nullable();
            $table->string('clock_in_ip', 45)->nullable();
            $table->decimal('clock_out_face_distance', 6, 4)->nullable();
            $table->decimal('clock_out_latitude', 10, 7)->nullable();
            $table->decimal('clock_out_longitude', 10, 7)->nullable();
            $table->decimal('clock_out_accuracy_meters', 8, 2)->nullable();
            $table->decimal('clock_out_distance_meters', 10, 2)->nullable();
            $table->string('clock_out_ip', 45)->nullable();
        });

        Schema::create('attendance_kiosk_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('outcome', 20)->index();
            $table->string('action', 20)->nullable();
            $table->string('reason', 50)->nullable()->index();
            $table->decimal('face_distance', 6, 4)->nullable();
            $table->decimal('location_distance_meters', 10, 2)->nullable();
            $table->decimal('location_accuracy_meters', 8, 2)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_kiosk_attempts');
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn([
                'verification_method', 'clock_in_face_distance', 'clock_in_latitude', 'clock_in_longitude',
                'clock_in_accuracy_meters', 'clock_in_distance_meters', 'clock_in_ip', 'clock_out_face_distance',
                'clock_out_latitude', 'clock_out_longitude', 'clock_out_accuracy_meters',
                'clock_out_distance_meters', 'clock_out_ip',
            ]);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'assigned_location_name', 'assigned_latitude', 'assigned_longitude', 'attendance_radius_meters',
                'shift_start', 'shift_end', 'face_descriptor', 'face_enrolled_at', 'face_enrolled_by',
            ]);
        });
    }
};
