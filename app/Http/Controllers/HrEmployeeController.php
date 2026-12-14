<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrEmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::query();
        if ($search = $request->q) {
            $query->where(fn ($q) => $q->where('employee_no', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('department', 'like', "%{$search}%"));
        }
        if ($request->status) {
            $query->where('employment_status', $request->status);
        }

        return view('hr.employees.index', [
            'employees' => $query->orderBy('last_name')->paginate(30)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('hr.employees.form', $this->formData(new Employee));
    }

    public function store(Request $request)
    {
        $employee = Employee::create($this->validated($request));

        return redirect()->route('hr.employees.show', $employee)->with('success', 'Employee profile created.');
    }

    public function show(Employee $employee)
    {
        $employee->load([
            'user',
            'deductions' => fn ($query) => $query->latest(),
            'attendanceRecords' => fn ($query) => $query->latest('work_date')->limit(20),
            'payrollItems' => fn ($query) => $query->with('payrollRun')->latest()->limit(12),
        ]);

        return view('hr.employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        return view('hr.employees.form', $this->formData($employee));
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validated($request, $employee));

        return redirect()->route('hr.employees.show', $employee)->with('success', 'Employee profile updated.');
    }

    public function destroy(Employee $employee)
    {
        $employee->update(['employment_status' => 'INACTIVE']);

        return back()->with('success', 'Employee marked inactive.');
    }

    private function formData(Employee $employee): array
    {
        return [
            'employee' => $employee,
            'users' => User::where('is_active', true)
                ->where(function ($query) use ($employee) {
                    $query->whereDoesntHave('employee');
                    if ($employee->user_id) {
                        $query->orWhere('id', $employee->user_id);
                    }
                })
                ->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'employee_no' => ['required', 'string', 'max:50', Rule::unique('employees')->ignore($employee?->id)],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('employees')->ignore($employee?->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employees')->ignore($employee?->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'hire_date' => ['required', 'date'],
            'department' => ['nullable', 'string', 'max:100'],
            'job_title' => ['required', 'string', 'max:100'],
            'assigned_location_name' => ['nullable', 'string', 'max:150'],
            'assigned_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:assigned_longitude'],
            'assigned_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:assigned_latitude'],
            'attendance_radius_meters' => ['nullable', 'integer', 'between:25,5000'],
            'shift_start' => ['nullable', 'date_format:H:i'],
            'shift_end' => ['nullable', 'date_format:H:i'],
            'employment_status' => ['required', Rule::in(['ACTIVE', 'INACTIVE', 'TERMINATED'])],
            'basic_monthly_salary' => ['required', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:100'],
            'tin' => ['nullable', 'string', 'max:50'],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'philhealth_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
