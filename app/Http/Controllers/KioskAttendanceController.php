<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KioskAttendanceController extends Controller
{
    public function show(Request $request)
    {
        $challenge = Str::random(48);
        $request->session()->put('attendance_challenge', $challenge);

        return view('attendance-kiosk', [
            'challenge' => $challenge,
            'serverEpoch' => now()->getTimestampMs(),
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-2,2'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'between:0,1000'],
            'liveness_verified' => ['accepted'],
            'challenge' => ['required', 'string', 'size:48'],
        ]);
        $expectedChallenge = (string) $request->session()->get('attendance_challenge');
        if (! $expectedChallenge || ! hash_equals($expectedChallenge, $data['challenge'])) {
            throw ValidationException::withMessages(['challenge' => 'This verification session expired. Refresh the kiosk and try again.']);
        }

        [$employeeId, $faceDistance, $secondBestDistance] = $this->findBestMatch($data['descriptor']);
        if (! $employeeId || $faceDistance > config('hr.face_match_threshold')) {
            $this->reject(null, 'FACE_MISMATCH', $request, $data, is_finite($faceDistance) ? $faceDistance : null);
        }
        if ($secondBestDistance - $faceDistance < config('hr.face_identity_margin')) {
            $this->reject(null, 'FACE_AMBIGUOUS', $request, $data, $faceDistance);
        }

        $employee = Employee::findOrFail($employeeId);
        if ($employee->assigned_latitude === null || $employee->assigned_longitude === null) {
            $this->reject($employee, 'LOCATION_NOT_ASSIGNED', $request, $data, $faceDistance);
        }
        if ((float) $data['accuracy'] > config('hr.maximum_location_accuracy_meters')) {
            $this->reject($employee, 'LOCATION_INACCURATE', $request, $data, $faceDistance);
        }
        $locationDistance = $this->locationDistance(
            (float) $employee->assigned_latitude,
            (float) $employee->assigned_longitude,
            (float) $data['latitude'],
            (float) $data['longitude'],
        );
        if ($locationDistance > $employee->attendance_radius_meters) {
            $this->reject($employee, 'OUTSIDE_GEOFENCE', $request, $data, $faceDistance, $locationDistance);
        }

        $result = DB::transaction(function () use ($employee, $request, $data, $faceDistance, $locationDistance) {
            $lockedEmployee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $now = now()->toImmutable();
            $openRecord = AttendanceRecord::query()->where('employee_id', $lockedEmployee->id)
                ->whereNull('time_out')->latest('work_date')->lockForUpdate()->first();

            if ($openRecord) {
                return $this->clockOut($openRecord, $lockedEmployee, $now, $request, $data, $faceDistance, $locationDistance);
            }
            if (AttendanceRecord::where('employee_id', $lockedEmployee->id)->whereDate('work_date', $now)->exists()) {
                throw ValidationException::withMessages(['face' => 'Attendance for today is already complete.']);
            }

            return $this->clockIn($lockedEmployee, $now, $request, $data, $faceDistance, $locationDistance);
        });

        $newChallenge = Str::random(48);
        $request->session()->put('attendance_challenge', $newChallenge);

        return response()->json($result + ['challenge' => $newChallenge]);
    }

    private function clockIn(Employee $employee, CarbonImmutable $now, Request $request, array $data, float $faceDistance, float $locationDistance): array
    {
        $lateMinutes = 0;
        if ($employee->shift_start) {
            $shiftStart = CarbonImmutable::parse($now->toDateString().' '.$employee->shift_start, config('app.timezone'));
            $lateMinutes = $now->greaterThan($shiftStart) ? (int) floor($shiftStart->diffInMinutes($now)) : 0;
        }
        $record = AttendanceRecord::create([
            'employee_id' => $employee->id,
            'work_date' => $now->toDateString(),
            'time_in' => $now->format('H:i:s'),
            'break_minutes' => 60,
            'status' => 'PRESENT',
            'verification_method' => 'FACIAL KIOSK',
            'late_minutes' => $lateMinutes,
            'clock_in_face_distance' => $faceDistance,
            'clock_in_latitude' => $data['latitude'],
            'clock_in_longitude' => $data['longitude'],
            'clock_in_accuracy_meters' => $data['accuracy'],
            'clock_in_distance_meters' => $locationDistance,
            'clock_in_ip' => $request->ip(),
        ]);
        $this->logAttempt($employee, 'ACCEPTED', 'TIME IN', null, $request, $data, $faceDistance, $locationDistance);

        return $this->successPayload($employee, $record, 'TIME IN', $now, $locationDistance);
    }

    private function clockOut(AttendanceRecord $record, Employee $employee, CarbonImmutable $now, Request $request, array $data, float $faceDistance, float $locationDistance): array
    {
        $clockIn = CarbonImmutable::parse($record->work_date->format('Y-m-d').' '.$record->time_in, config('app.timezone'));
        $elapsedSeconds = $clockIn->diffInSeconds($now, false);
        if ($elapsedSeconds < config('hr.minimum_clock_out_seconds')) {
            throw ValidationException::withMessages(['face' => 'Clock-out is too soon after clock-in.']);
        }
        $elapsedMinutes = (int) floor($elapsedSeconds / 60);
        $breakMinutes = $elapsedMinutes >= 360 ? $record->break_minutes : 0;
        $workedHours = max(0, $elapsedMinutes - $breakMinutes) / 60;
        $undertimeMinutes = 0;
        if ($employee->shift_end) {
            $shiftEnd = CarbonImmutable::parse($record->work_date->format('Y-m-d').' '.$employee->shift_end, config('app.timezone'));
            if ($employee->shift_start && $employee->shift_end <= $employee->shift_start) {
                $shiftEnd = $shiftEnd->addDay();
            }
            $undertimeMinutes = $now->lessThan($shiftEnd) ? (int) floor($now->diffInMinutes($shiftEnd)) : 0;
        }
        $record->update([
            'time_out' => $now->format('H:i:s'),
            'regular_hours' => round(min(8, $workedHours), 2),
            'overtime_hours' => round(max(0, $workedHours - 8), 2),
            'undertime_minutes' => $undertimeMinutes,
            'clock_out_face_distance' => $faceDistance,
            'clock_out_latitude' => $data['latitude'],
            'clock_out_longitude' => $data['longitude'],
            'clock_out_accuracy_meters' => $data['accuracy'],
            'clock_out_distance_meters' => $locationDistance,
            'clock_out_ip' => $request->ip(),
        ]);
        $this->logAttempt($employee, 'ACCEPTED', 'TIME OUT', null, $request, $data, $faceDistance, $locationDistance);

        return $this->successPayload($employee, $record, 'TIME OUT', $now, $locationDistance);
    }

    private function successPayload(Employee $employee, AttendanceRecord $record, string $action, CarbonImmutable $now, float $distance): array
    {
        return [
            'message' => $action.' recorded successfully.',
            'action' => $action,
            'employee' => $employee->full_name,
            'employee_no' => $employee->employee_no,
            'server_time' => $now->format('M d, Y h:i:s A'),
            'location' => $employee->assigned_location_name,
            'distance_meters' => round($distance, 1),
            'record_id' => $record->id,
        ];
    }

    private function reject(?Employee $employee, string $reason, Request $request, array $data, ?float $faceDistance = null, ?float $locationDistance = null): never
    {
        $this->logAttempt($employee, 'REJECTED', null, $reason, $request, $data, $faceDistance, $locationDistance);
        $message = match ($reason) {
            'FACE_MISMATCH' => 'Face verification failed.',
            'FACE_AMBIGUOUS' => 'Face identification was not conclusive. Ask HR to update the affected face enrollments.',
            'LOCATION_NOT_ASSIGNED' => 'The identified employee has no assigned attendance location.',
            'LOCATION_INACCURATE' => sprintf(
                'Location accuracy is ±%dm; ±%dm or better is required. Move near a window or to an open area and try again.',
                (int) round((float) ($data['accuracy'] ?? 0)),
                (int) round((float) config('hr.maximum_location_accuracy_meters')),
            ),
            'OUTSIDE_GEOFENCE' => 'You are outside the assigned attendance location.',
            default => 'Face verification failed.',
        };
        throw ValidationException::withMessages(['face' => $message]);
    }

    private function logAttempt(?Employee $employee, string $outcome, ?string $action, ?string $reason, Request $request, array $data, ?float $faceDistance, ?float $locationDistance): void
    {
        DB::table('attendance_kiosk_attempts')->insert([
            'employee_id' => $employee?->id,
            'outcome' => $outcome,
            'action' => $action,
            'reason' => $reason,
            'face_distance' => $faceDistance,
            'location_distance_meters' => $locationDistance,
            'location_accuracy_meters' => $data['accuracy'] ?? null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    private function faceDistance(array $expected, array $actual): float
    {
        if (count($expected) !== 128 || count($actual) !== 128) {
            return INF;
        }
        $sum = 0.0;
        foreach ($expected as $index => $value) {
            $sum += ((float) $value - (float) $actual[$index]) ** 2;
        }

        return sqrt($sum);
    }

    private function findBestMatch(array $descriptor): array
    {
        $bestEmployeeId = null;
        $bestDistance = INF;
        $secondBestDistance = INF;

        Employee::query()
            ->where('employment_status', 'ACTIVE')
            ->whereNotNull('face_descriptor')
            ->select(['id', 'face_descriptor'])
            ->chunkById(200, function ($employees) use ($descriptor, &$bestEmployeeId, &$bestDistance, &$secondBestDistance) {
                foreach ($employees as $employee) {
                    $distance = $this->faceDistance($employee->face_descriptor, $descriptor);
                    if ($distance < $bestDistance) {
                        $secondBestDistance = $bestDistance;
                        $bestDistance = $distance;
                        $bestEmployeeId = $employee->id;
                    } elseif ($distance < $secondBestDistance) {
                        $secondBestDistance = $distance;
                    }
                }
            });

        return [$bestEmployeeId, $bestDistance, $secondBestDistance];
    }

    private function locationDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
