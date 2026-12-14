@extends('layouts.app')
@section('title',$employee->full_name)
@section('content')
<div class="page-head"><div><h1>{{ $employee->full_name }}</h1><p>{{ $employee->employee_no }} &middot; {{ $employee->job_title }} &middot; {{ $employee->department ?: 'No department' }}</p></div><div class="actions"><a class="btn btn-secondary" href="{{ route('hr.attendance.create',['employee'=>$employee->id]) }}">Attendance</a><a class="btn btn-secondary" href="{{ route('hr.deductions.create',['employee'=>$employee->id]) }}">Deduction</a><a class="btn btn-secondary" href="{{ route('hr.employees.face.show',$employee) }}">{{ $employee->face_enrolled_at?'Re-enroll Face':'Enroll Face' }}</a><a class="btn btn-primary" href="{{ route('hr.employees.edit',$employee) }}">Edit Profile</a></div></div>
<div class="grid grid-4">
    <div class="card kpi"><div class="label">Status</div><div class="value" style="font-size:22px">{{ $employee->employment_status }}</div></div>
    <div class="card kpi"><div class="label">Monthly Salary</div><div class="value" style="font-size:22px">&#8369;{{ number_format($employee->basic_monthly_salary,2) }}</div></div>
    <div class="card kpi"><div class="label">Hire Date</div><div class="value" style="font-size:22px">{{ $employee->hire_date?->format('M d, Y') }}</div></div>
    <div class="card kpi"><div class="label">Linked Login</div><div class="value" style="font-size:16px">{{ $employee->user?->email ?: 'None' }}</div></div>
</div>
<div class="card" style="margin-top:16px"><h3 class="section-title">Facial Attendance Assignment</h3><div class="detail-grid">
    <div class="detail"><div class="label">Face Enrollment</div><div class="value">{{ $employee->face_enrolled_at?'ENROLLED '.$employee->face_enrolled_at->format('M d, Y H:i'):'NOT ENROLLED' }}</div></div>
    <div class="detail"><div class="label">Assigned Location</div><div class="value">{{ $employee->assigned_location_name ?: '-' }}</div></div>
    <div class="detail"><div class="label">Coordinates / Radius</div><div class="value">@if($employee->assigned_latitude!==null){{ $employee->assigned_latitude }}, {{ $employee->assigned_longitude }} / {{ $employee->attendance_radius_meters }}m @else - @endif</div></div>
    <div class="detail"><div class="label">Shift</div><div class="value">{{ $employee->shift_start?substr($employee->shift_start,0,5):'-' }} - {{ $employee->shift_end?substr($employee->shift_end,0,5):'-' }}</div></div>
</div></div>
<div class="grid grid-2" style="margin-top:16px">
    <div class="card"><h3 class="section-title">Employee Profile</h3><div class="detail-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
        <div class="detail"><div class="label">Email</div><div class="value">{{ $employee->email ?: '-' }}</div></div><div class="detail"><div class="label">Phone</div><div class="value">{{ $employee->phone ?: '-' }}</div></div>
        <div class="detail"><div class="label">Birth Date</div><div class="value">{{ $employee->birth_date?->format('M d, Y') ?: '-' }}</div></div><div class="detail"><div class="label">Address</div><div class="value">{{ $employee->address ?: '-' }}</div></div>
        <div class="detail"><div class="label">Emergency Contact</div><div class="value">{{ $employee->emergency_contact_name ?: '-' }}</div></div><div class="detail"><div class="label">Emergency Phone</div><div class="value">{{ $employee->emergency_contact_phone ?: '-' }}</div></div>
    </div></div>
    <div class="card"><h3 class="section-title">Payroll Identifiers</h3><div class="detail-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
        <div class="detail"><div class="label">Bank</div><div class="value">{{ $employee->bank_name ?: '-' }}</div></div><div class="detail"><div class="label">Account</div><div class="value">{{ $employee->bank_account_no ?: '-' }}</div></div>
        <div class="detail"><div class="label">TIN</div><div class="value">{{ $employee->tin ?: '-' }}</div></div><div class="detail"><div class="label">SSS</div><div class="value">{{ $employee->sss_no ?: '-' }}</div></div>
        <div class="detail"><div class="label">PhilHealth</div><div class="value">{{ $employee->philhealth_no ?: '-' }}</div></div><div class="detail"><div class="label">Pag-IBIG</div><div class="value">{{ $employee->pagibig_no ?: '-' }}</div></div>
    </div></div>
</div>
<div class="grid grid-2" style="margin-top:16px">
    <div class="card"><h3 class="section-title">Recent Attendance</h3><div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Status</th><th>Hours</th><th>Late</th></tr></thead><tbody>@forelse($employee->attendanceRecords as $record)<tr><td>{{ $record->work_date?->format('M d, Y') }}</td><td>{{ $record->status }}</td><td>{{ number_format($record->regular_hours+$record->overtime_hours,2) }}</td><td>{{ $record->late_minutes }} min</td></tr>@empty<tr><td colspan="4" class="empty">No attendance records.</td></tr>@endforelse</tbody></table></div></div>
    <div class="card"><h3 class="section-title">Deductions</h3><div class="table-wrap"><table class="table"><thead><tr><th>Type</th><th>Description</th><th>Amount</th><th>Status</th></tr></thead><tbody>@forelse($employee->deductions as $deduction)<tr><td>{{ $deduction->deduction_type }}</td><td>{{ $deduction->description }}</td><td class="money">&#8369;{{ number_format($deduction->amount,2) }}</td><td>{{ $deduction->is_active?'ACTIVE':'INACTIVE' }}</td></tr>@empty<tr><td colspan="4" class="empty">No deductions.</td></tr>@endforelse</tbody></table></div></div>
</div>
<div class="card" style="margin-top:16px"><h3 class="section-title">Payslip History</h3><div class="table-wrap"><table class="table"><thead><tr><th>Payroll</th><th>Period</th><th>Gross</th><th>Deductions</th><th>Net</th><th></th></tr></thead><tbody>@forelse($employee->payrollItems as $item)<tr><td>{{ $item->payrollRun?->payroll_no }}</td><td>{{ $item->payrollRun?->period_start?->format('M d') }} - {{ $item->payrollRun?->period_end?->format('M d, Y') }}</td><td class="money">&#8369;{{ number_format($item->gross_pay,2) }}</td><td class="money">&#8369;{{ number_format($item->statutory_deductions+$item->other_deductions,2) }}</td><td class="money"><strong>&#8369;{{ number_format($item->net_pay,2) }}</strong></td><td><a class="btn btn-sm btn-secondary" href="{{ route('hr.payroll.payslip',[$item->payrollRun,$item]) }}">Payslip</a></td></tr>@empty<tr><td colspan="6" class="empty">No payroll history.</td></tr>@endforelse</tbody></table></div></div>
@endsection
