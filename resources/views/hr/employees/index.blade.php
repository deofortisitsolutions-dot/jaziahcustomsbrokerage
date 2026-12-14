@extends('layouts.app')
@section('title','Employees')
@section('content')
<div class="page-head"><div><h1>Employees</h1><p>Employment records, compensation details, government identifiers, and linked user accounts.</p></div><a class="btn btn-primary" href="{{ route('hr.employees.create') }}">+ Employee</a></div>
<div class="card">
    <form class="filters" method="get">
        <div class="field search"><label>Search</label><input name="q" value="{{ request('q') }}" placeholder="Employee number, name, or department"></div>
        <div class="field"><label>Status</label><select name="status"><option value="">All statuses</option>@foreach(['ACTIVE','INACTIVE','TERMINATED'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></div>
        <button class="btn btn-secondary">Filter</button><a class="btn btn-secondary" href="{{ route('hr.employees.index') }}">Reset</a>
    </form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Employee</th><th>Department</th><th>Position</th><th>Hire Date</th><th>Monthly Salary</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($employees as $employee)<tr>
        <td><a href="{{ route('hr.employees.show',$employee) }}"><strong>{{ $employee->full_name }}</strong></a><div class="small muted mono">{{ $employee->employee_no }}</div></td>
        <td>{{ $employee->department ?: '-' }}</td><td>{{ $employee->job_title }}</td><td>{{ $employee->hire_date?->format('M d, Y') }}</td>
        <td class="money">&#8369;{{ number_format($employee->basic_monthly_salary,2) }}</td>
        <td><span class="badge {{ $employee->employment_status==='ACTIVE'?'badge-success':'badge-gray' }}">{{ $employee->employment_status }}</span></td>
        <td><div class="actions"><a class="btn btn-sm btn-secondary" href="{{ route('hr.employees.show',$employee) }}">Profile</a><a class="btn btn-sm btn-secondary" href="{{ route('hr.employees.edit',$employee) }}">Edit</a></div></td>
    </tr>@empty<tr><td colspan="7" class="empty">No employees found.</td></tr>@endforelse
    </tbody></table></div>{{ $employees->links() }}
</div>
@endsection
