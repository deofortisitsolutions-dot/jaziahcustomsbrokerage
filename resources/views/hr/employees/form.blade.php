@extends('layouts.app')
@section('title',$employee->exists?'Edit Employee':'New Employee')
@section('content')
<div class="page-head"><div><h1>{{ $employee->exists?'Edit Employee':'New Employee' }}</h1><p>Maintain employment, payroll, contact, and statutory profile information.</p></div><a class="btn btn-secondary" href="{{ $employee->exists?route('hr.employees.show',$employee):route('hr.employees.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ $employee->exists?route('hr.employees.update',$employee):route('hr.employees.store') }}">@csrf @if($employee->exists)@method('PUT')@endif
    <h3 class="section-title">Employment</h3><div class="form-grid">
        <div class="field"><label>Employee Number *</label><input name="employee_no" value="{{ old('employee_no',$employee->employee_no) }}" required></div>
        <div class="field"><label>Linked User Account</label><select name="user_id"><option value="">No linked login</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('user_id',$employee->user_id)==$user->id)>{{ $user->name }} - {{ $user->email }}</option>@endforeach</select></div>
        <div class="field"><label>First Name *</label><input name="first_name" value="{{ old('first_name',$employee->first_name) }}" required></div>
        <div class="field"><label>Middle Name</label><input name="middle_name" value="{{ old('middle_name',$employee->middle_name) }}"></div>
        <div class="field"><label>Last Name *</label><input name="last_name" value="{{ old('last_name',$employee->last_name) }}" required></div>
        <div class="field"><label>Job Title *</label><input name="job_title" value="{{ old('job_title',$employee->job_title) }}" required></div>
        <div class="field"><label>Department</label><input name="department" value="{{ old('department',$employee->department) }}"></div>
        <div class="field"><label>Hire Date *</label><input type="date" name="hire_date" value="{{ old('hire_date',$employee->hire_date?->format('Y-m-d')?:date('Y-m-d')) }}" required></div>
        <div class="field"><label>Employment Status *</label><select name="employment_status">@foreach(['ACTIVE','INACTIVE','TERMINATED'] as $status)<option @selected(old('employment_status',$employee->employment_status?:'ACTIVE')===$status)>{{ $status }}</option>@endforeach</select></div>
        <div class="field"><label>Basic Monthly Salary *</label><input type="number" min="0" step="0.01" name="basic_monthly_salary" value="{{ old('basic_monthly_salary',$employee->basic_monthly_salary) }}" required></div>
    </div><div class="hr"></div>
    <h3 class="section-title">Attendance Assignment</h3><div class="form-grid">
        <div class="field"><label>Assigned Location</label><input name="assigned_location_name" value="{{ old('assigned_location_name',$employee->assigned_location_name) }}" placeholder="Office or site name"></div>
        <div class="field"><label>Allowed Radius (meters) *</label><input type="number" min="25" max="5000" name="attendance_radius_meters" value="{{ old('attendance_radius_meters',$employee->attendance_radius_meters??150) }}" required></div>
        <div class="field"><label>Latitude</label><input id="assigned-latitude" type="number" min="-90" max="90" step="0.0000001" name="assigned_latitude" value="{{ old('assigned_latitude',$employee->assigned_latitude) }}"></div>
        <div class="field"><label>Longitude</label><input id="assigned-longitude" type="number" min="-180" max="180" step="0.0000001" name="assigned_longitude" value="{{ old('assigned_longitude',$employee->assigned_longitude) }}"></div>
        <div class="field"><label>Shift Start</label><input type="time" name="shift_start" value="{{ old('shift_start',$employee->shift_start?substr($employee->shift_start,0,5):'') }}"></div>
        <div class="field"><label>Shift End</label><input type="time" name="shift_end" value="{{ old('shift_end',$employee->shift_end?substr($employee->shift_end,0,5):'') }}"></div>
        <div class="field full"><button class="btn btn-secondary" type="button" id="use-assigned-location">Use Current Location</button><span class="small muted" id="assigned-location-status" style="margin-left:10px"></span></div>
    </div><div class="hr"></div>
    <h3 class="section-title">Contact and Personal</h3><div class="form-grid">
        <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email',$employee->email) }}"></div>
        <div class="field"><label>Phone</label><input name="phone" value="{{ old('phone',$employee->phone) }}"></div>
        <div class="field"><label>Birth Date</label><input type="date" name="birth_date" value="{{ old('birth_date',$employee->birth_date?->format('Y-m-d')) }}"></div>
        <div class="field full"><label>Address</label><textarea name="address">{{ old('address',$employee->address) }}</textarea></div>
        <div class="field"><label>Emergency Contact</label><input name="emergency_contact_name" value="{{ old('emergency_contact_name',$employee->emergency_contact_name) }}"></div>
        <div class="field"><label>Emergency Phone</label><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone',$employee->emergency_contact_phone) }}"></div>
    </div><div class="hr"></div>
    <h3 class="section-title">Payroll and Government Details</h3><div class="form-grid">
        <div class="field"><label>Bank Name</label><input name="bank_name" value="{{ old('bank_name',$employee->bank_name) }}"></div>
        <div class="field"><label>Bank Account Number</label><input name="bank_account_no" value="{{ old('bank_account_no',$employee->bank_account_no) }}"></div>
        <div class="field"><label>TIN</label><input name="tin" value="{{ old('tin',$employee->tin) }}"></div>
        <div class="field"><label>SSS Number</label><input name="sss_no" value="{{ old('sss_no',$employee->sss_no) }}"></div>
        <div class="field"><label>PhilHealth Number</label><input name="philhealth_no" value="{{ old('philhealth_no',$employee->philhealth_no) }}"></div>
        <div class="field"><label>Pag-IBIG Number</label><input name="pagibig_no" value="{{ old('pagibig_no',$employee->pagibig_no) }}"></div>
        <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$employee->notes) }}</textarea></div>
    </div><div class="hr"></div><button class="btn btn-primary">{{ $employee->exists?'Save Changes':'Create Employee' }}</button>
</form>
@endsection
@push('scripts')<script>document.getElementById('use-assigned-location')?.addEventListener('click',function(){const status=document.getElementById('assigned-location-status');status.textContent='Locating...';navigator.geolocation.getCurrentPosition(function(position){document.getElementById('assigned-latitude').value=position.coords.latitude.toFixed(7);document.getElementById('assigned-longitude').value=position.coords.longitude.toFixed(7);status.textContent='Location captured within '+Math.round(position.coords.accuracy)+' meters.'},function(error){status.textContent=error.message},{enableHighAccuracy:true,timeout:15000,maximumAge:0})});</script>@endpush
