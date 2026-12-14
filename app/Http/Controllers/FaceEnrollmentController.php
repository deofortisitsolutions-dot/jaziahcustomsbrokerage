<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FaceEnrollmentController extends Controller
{
    public function show(Employee $employee)
    {
        return view('hr.employees.face-enrollment', compact('employee'));
    }

    public function store(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'descriptors' => ['required', 'array', 'size:3'],
            'descriptors.*' => ['required', 'array', 'size:128'],
            'descriptors.*.*' => ['required', 'numeric', 'between:-2,2'],
            'assigned_location_name' => ['required', 'string', 'max:150'],
            'assigned_latitude' => ['required', 'numeric', 'between:-90,90'],
            'assigned_longitude' => ['required', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['required', 'integer', 'between:25,5000'],
            'shift_start' => ['nullable', 'date_format:H:i'],
            'shift_end' => ['nullable', 'date_format:H:i'],
        ]);

        $descriptor = [];
        for ($position = 0; $position < 128; $position++) {
            $descriptor[$position] = collect($data['descriptors'])->avg(fn ($sample) => (float) $sample[$position]);
        }
        $norm = sqrt(array_sum(array_map(fn ($value) => $value * $value, $descriptor)));
        if ($norm < 0.1) {
            throw ValidationException::withMessages(['descriptors' => 'The captured face template is not valid.']);
        }
        $descriptor = array_map(fn ($value) => round($value / $norm, 10), $descriptor);

        $employee->update([
            'face_descriptor' => $descriptor,
            'face_enrolled_at' => now(),
            'face_enrolled_by' => auth()->id(),
            'assigned_location_name' => $data['assigned_location_name'],
            'assigned_latitude' => $data['assigned_latitude'],
            'assigned_longitude' => $data['assigned_longitude'],
            'attendance_radius_meters' => $data['attendance_radius_meters'],
            'shift_start' => $data['shift_start'] ?? null,
            'shift_end' => $data['shift_end'] ?? null,
        ]);

        return response()->json([
            'message' => 'Face and assigned attendance location enrolled.',
            'redirect' => route('hr.employees.show', $employee),
        ]);
    }

    public function destroy(Employee $employee)
    {
        $employee->update([
            'face_descriptor' => null,
            'face_enrolled_at' => null,
            'face_enrolled_by' => null,
        ]);

        return back()->with('success', 'Face enrollment removed.');
    }
}
