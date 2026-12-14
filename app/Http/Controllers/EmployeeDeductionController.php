<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDeduction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeDeductionController extends Controller
{
    public function index(Request $request)
    {
        $query = EmployeeDeduction::with('employee');
        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->active !== null && $request->active !== '') {
            $query->where('is_active', $request->boolean('active'));
        }

        return view('hr.deductions.index', [
            'deductions' => $query->latest()->paginate(30)->withQueryString(),
            'employees' => Employee::orderBy('last_name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('hr.deductions.form', $this->formData(new EmployeeDeduction([
            'employee_id' => $request->employee,
            'effective_from' => today(),
            'frequency' => 'PER PAYROLL',
            'is_active' => true,
        ])));
    }

    public function store(Request $request)
    {
        EmployeeDeduction::create($this->validated($request) + ['created_by' => auth()->id()]);

        return redirect()->route('hr.deductions.index')->with('success', 'Employee deduction created.');
    }

    public function edit(EmployeeDeduction $deduction)
    {
        return view('hr.deductions.form', $this->formData($deduction));
    }

    public function update(Request $request, EmployeeDeduction $deduction)
    {
        $deduction->update($this->validated($request));

        return redirect()->route('hr.deductions.index')->with('success', 'Employee deduction updated.');
    }

    public function destroy(EmployeeDeduction $deduction)
    {
        $deduction->update(['is_active' => false]);

        return back()->with('success', 'Employee deduction deactivated.');
    }

    private function formData(EmployeeDeduction $deduction): array
    {
        return ['deduction' => $deduction, 'employees' => Employee::orderBy('last_name')->get()];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'deduction_type' => ['required', Rule::in(EmployeeDeduction::TYPES)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'frequency' => ['required', Rule::in(EmployeeDeduction::FREQUENCIES)],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
