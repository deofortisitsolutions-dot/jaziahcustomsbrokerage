<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacialAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hr_can_enroll_an_encrypted_face_template_and_viewer_cannot(): void
    {
        $employee = Employee::factory()->create();
        $hr = User::factory()->create(['role' => 'hr']);
        $viewer = User::factory()->create(['role' => 'viewer']);
        $sample = array_fill(0, 128, 0.1);

        $this->actingAs($viewer)->get(route('hr.employees.face.show', $employee))->assertForbidden();
        $this->actingAs($hr)->get(route('hr.employees.face.show', $employee))
            ->assertOk()->assertSee('Face Enrollment');
        $this->postJson(route('hr.employees.face.store', $employee), [
            'descriptors' => [$sample, $sample, $sample],
            'assigned_location_name' => 'Jaziah Main Office',
            'assigned_latitude' => 14.5995123,
            'assigned_longitude' => 120.9842123,
            'attendance_radius_meters' => 100,
            'shift_start' => '08:00',
            'shift_end' => '17:00',
        ])->assertOk();

        $employee->refresh();
        $this->assertCount(128, $employee->face_descriptor);
        $this->assertNotNull($employee->face_enrolled_at);
        $this->assertSame($hr->id, $employee->face_enrolled_by);
        $rawDescriptor = DB::table('employees')->where('id', $employee->id)->value('face_descriptor');
        $this->assertStringNotContainsString('0.0883883476', $rawDescriptor);
    }

    public function test_public_kiosk_requires_no_login_and_does_not_expose_templates(): void
    {
        $employee = Employee::factory()->create(['face_descriptor' => $this->descriptor()]);

        $this->get(route('attendance-kiosk.show'))
            ->assertOk()
            ->assertSee('Facial Attendance')
            ->assertDontSee('Employee Number')
            ->assertSee('vendor/face-api/face-api.js', false)
            ->assertDontSee($employee->employee_no)
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self)');
    }

    public function test_matching_face_and_geofence_record_server_timed_clock_in_and_out(): void
    {
        Carbon::setTestNow('2026-08-26 08:05:30');
        $employee = Employee::factory()->create([
            'employee_no' => 'EMP-FACE-1',
            'face_descriptor' => $this->descriptor(),
            'face_enrolled_at' => now(),
            'assigned_location_name' => 'Jaziah Main Office',
            'assigned_latitude' => 14.5995,
            'assigned_longitude' => 120.9842,
            'attendance_radius_meters' => 100,
            'shift_start' => '08:00',
            'shift_end' => '17:00',
        ]);
        Employee::factory()->create([
            'face_descriptor' => $this->oppositeDescriptor(),
            'face_enrolled_at' => now(),
            'assigned_latitude' => 14.5995,
            'assigned_longitude' => 120.9842,
        ]);

        $clockIn = $this->withSession(['attendance_challenge' => str_repeat('A', 48)])
            ->postJson(route('attendance-kiosk.verify'), $this->payload(str_repeat('A', 48)))
            ->assertOk()
            ->assertJsonPath('action', 'TIME IN')
            ->assertJsonPath('employee_no', 'EMP-FACE-1')
            ->assertJsonPath('location', 'Jaziah Main Office');

        $record = AttendanceRecord::firstOrFail();
        $this->assertSame('2026-08-26', $record->work_date->format('Y-m-d'));
        $this->assertSame('08:05:30', $record->time_in);
        $this->assertSame(5, $record->late_minutes);
        $this->assertSame('FACIAL KIOSK', $record->verification_method);
        $this->assertLessThan(1, (float) $record->clock_in_distance_meters);

        Carbon::setTestNow('2026-08-26 17:05:30');
        $this->withSession(['attendance_challenge' => $clockIn->json('challenge')])
            ->postJson(route('attendance-kiosk.verify'), $this->payload($clockIn->json('challenge')))
            ->assertOk()->assertJsonPath('action', 'TIME OUT');

        $record->refresh();
        $this->assertSame('17:05:30', $record->time_out);
        $this->assertSame(8.0, (float) $record->regular_hours);
        $this->assertSame(0.0, (float) $record->overtime_hours);
        $this->assertSame(0, $record->undertime_minutes);
        $this->assertDatabaseCount('attendance_kiosk_attempts', 2);
        $this->assertDatabaseHas('attendance_kiosk_attempts', ['employee_id' => $employee->id, 'outcome' => 'ACCEPTED', 'action' => 'TIME OUT']);
    }

    public function test_face_mismatch_and_outside_location_are_rejected_and_audited(): void
    {
        $employee = Employee::factory()->create([
            'employee_no' => 'EMP-FACE-2',
            'face_descriptor' => $this->descriptor(),
            'face_enrolled_at' => now(),
            'assigned_location_name' => 'Jaziah Main Office',
            'assigned_latitude' => 14.5995,
            'assigned_longitude' => 120.9842,
            'attendance_radius_meters' => 100,
        ]);
        $challenge = str_repeat('B', 48);
        $mismatch = $this->payload($challenge);
        $mismatch['descriptor'] = $this->oppositeDescriptor();
        $this->withSession(['attendance_challenge' => $challenge])
            ->postJson(route('attendance-kiosk.verify'), $mismatch)
            ->assertUnprocessable()->assertJsonValidationErrors('face');
        $this->assertDatabaseHas('attendance_kiosk_attempts', ['employee_id' => null, 'reason' => 'FACE_MISMATCH']);

        $outsideChallenge = str_repeat('C', 48);
        $outside = $this->payload($outsideChallenge);
        $outside['latitude'] = 14.6095;
        $this->withSession(['attendance_challenge' => $outsideChallenge])
            ->postJson(route('attendance-kiosk.verify'), $outside)
            ->assertUnprocessable()->assertJsonValidationErrors('face');
        $this->assertDatabaseHas('attendance_kiosk_attempts', ['employee_id' => $employee->id, 'reason' => 'OUTSIDE_GEOFENCE']);
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_configured_location_accuracy_boundary_is_enforced(): void
    {
        config()->set('hr.maximum_location_accuracy_meters', 150);
        $employee = Employee::factory()->create([
            'employee_no' => 'EMP-GPS-1',
            'face_descriptor' => $this->descriptor(),
            'face_enrolled_at' => now(),
            'assigned_location_name' => 'Jaziah Main Office',
            'assigned_latitude' => 14.5995,
            'assigned_longitude' => 120.9842,
            'attendance_radius_meters' => 150,
        ]);
        $challenge = str_repeat('E', 48);
        $acceptable = $this->payload($challenge);
        $acceptable['accuracy'] = 124;

        $clockIn = $this->withSession(['attendance_challenge' => $challenge])
            ->postJson(route('attendance-kiosk.verify'), $acceptable)
            ->assertOk()
            ->assertJsonPath('action', 'TIME IN');

        $inaccurate = $this->payload($clockIn->json('challenge'));
        $inaccurate['accuracy'] = 151;
        $this->withSession(['attendance_challenge' => $clockIn->json('challenge')])
            ->postJson(route('attendance-kiosk.verify'), $inaccurate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('face')
            ->assertJsonPath('errors.face.0', 'Location accuracy is ±151m; ±150m or better is required. Move near a window or to an open area and try again.');

        $this->assertDatabaseHas('attendance_kiosk_attempts', [
            'employee_id' => $employee->id,
            'reason' => 'LOCATION_INACCURATE',
            'location_accuracy_meters' => 151,
        ]);
    }

    public function test_ambiguous_face_is_rejected_instead_of_guessing_an_employee(): void
    {
        foreach (['EMP-TWIN-1', 'EMP-TWIN-2'] as $employeeNo) {
            Employee::factory()->create([
                'employee_no' => $employeeNo,
                'face_descriptor' => $this->descriptor(),
                'face_enrolled_at' => now(),
                'assigned_latitude' => 14.5995,
                'assigned_longitude' => 120.9842,
            ]);
        }
        $challenge = str_repeat('D', 48);

        $this->withSession(['attendance_challenge' => $challenge])
            ->postJson(route('attendance-kiosk.verify'), $this->payload($challenge))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('face');

        $this->assertDatabaseHas('attendance_kiosk_attempts', [
            'employee_id' => null,
            'outcome' => 'REJECTED',
            'reason' => 'FACE_AMBIGUOUS',
        ]);
        $this->assertDatabaseCount('attendance_records', 0);
    }

    private function descriptor(): array
    {
        return array_fill(0, 128, 1 / sqrt(128));
    }

    private function oppositeDescriptor(): array
    {
        return array_fill(0, 128, -1 / sqrt(128));
    }

    private function payload(string $challenge): array
    {
        return [
            'descriptor' => $this->descriptor(),
            'latitude' => 14.5995,
            'longitude' => 120.9842,
            'accuracy' => 5,
            'liveness_verified' => true,
            'challenge' => $challenge,
        ];
    }
}
