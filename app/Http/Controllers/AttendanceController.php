<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = AttendanceRecord::with('employee');
        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->date_from) {
            $query->whereDate('work_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('work_date', '<=', $request->date_to);
        }

        return view('hr.attendance.index', [
            'records' => $query->latest('work_date')->paginate(30)->withQueryString(),
            'employees' => Employee::orderBy('last_name')->get(),
            'kioskAttempts' => DB::table('attendance_kiosk_attempts')
                ->leftJoin('employees', 'employees.id', '=', 'attendance_kiosk_attempts.employee_id')
                ->select('attendance_kiosk_attempts.*', 'employees.employee_no', 'employees.first_name', 'employees.last_name')
                ->latest('attendance_kiosk_attempts.created_at')->limit(25)->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('hr.attendance.form', $this->formData(new AttendanceRecord([
            'employee_id' => $request->employee,
            'work_date' => today(),
            'status' => 'PRESENT',
        ])));
    }

    public function store(Request $request)
    {
        AttendanceRecord::create($this->validated($request) + ['recorded_by' => auth()->id()]);

        return redirect()->route('hr.attendance.index')->with('success', 'Attendance recorded.');
    }

    public function edit(AttendanceRecord $attendance)
    {
        return view('hr.attendance.form', $this->formData($attendance));
    }

    public function update(Request $request, AttendanceRecord $attendance)
    {
        $attendance->update($this->validated($request, $attendance));

        return redirect()->route('hr.attendance.index')->with('success', 'Attendance updated.');
    }

    private function formData(AttendanceRecord $attendance): array
    {
        return ['attendance' => $attendance, 'employees' => Employee::where('employment_status', 'ACTIVE')->orderBy('last_name')->get()];
    }

    private function validated(Request $request, ?AttendanceRecord $attendance = null): array
    {
        $data = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('attendance_records')->where(fn ($query) => $query->where('work_date', $request->work_date))->ignore($attendance?->id),
            ],
            'work_date' => ['required', 'date'],
            'status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'time_in' => ['nullable', 'date_format:H:i', 'required_if:status,PRESENT'],
            'time_out' => ['nullable', 'date_format:H:i', 'required_if:status,PRESENT'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'late_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'undertime_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['regular_hours'] = 0;
        $data['overtime_hours'] = 0;
        if ($data['status'] === 'PRESENT' && $data['time_in'] && $data['time_out']) {
            $timeIn = CarbonImmutable::createFromFormat('H:i', $data['time_in']);
            $timeOut = CarbonImmutable::createFromFormat('H:i', $data['time_out']);
            if ($timeOut->lessThanOrEqualTo($timeIn)) {
                $timeOut = $timeOut->addDay();
            }
            $hours = max(0, $timeIn->diffInMinutes($timeOut) - $data['break_minutes']) / 60;
            $data['regular_hours'] = round(min(8, $hours), 2);
            $data['overtime_hours'] = round(max(0, $hours - 8), 2);
        }

        return $data;
    }
}
