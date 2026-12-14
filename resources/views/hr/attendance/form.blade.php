@extends('layouts.app')
@section('title',$attendance->exists?'Edit Attendance':'Record Attendance')
@section('content')
<div class="page-head"><div><h1>{{ $attendance->exists?'Edit Attendance':'Record Attendance' }}</h1><p>Regular and overtime hours are calculated from time in and time out.</p></div><a class="btn btn-secondary" href="{{ route('hr.attendance.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ $attendance->exists?route('hr.attendance.update',$attendance):route('hr.attendance.store') }}">@csrf @if($attendance->exists)@method('PUT')@endif<div class="form-grid">
    <div class="field"><label>Employee *</label><select name="employee_id" required><option value="">Select employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id',$attendance->employee_id)==$employee->id)>{{ $employee->employee_no }} - {{ $employee->full_name }}</option>@endforeach</select></div>
    <div class="field"><label>Work Date *</label><input type="date" name="work_date" value="{{ old('work_date',$attendance->work_date?->format('Y-m-d')?:date('Y-m-d')) }}" required></div>
    <div class="field"><label>Status *</label><select name="status">@foreach(\App\Models\AttendanceRecord::STATUSES as $status)<option @selected(old('status',$attendance->status?:'PRESENT')===$status)>{{ $status }}</option>@endforeach</select></div>
    <div class="field"><label>Time In</label><input type="time" name="time_in" value="{{ old('time_in',$attendance->time_in?substr($attendance->time_in,0,5):'') }}"></div>
    <div class="field"><label>Time Out</label><input type="time" name="time_out" value="{{ old('time_out',$attendance->time_out?substr($attendance->time_out,0,5):'') }}"></div>
    <div class="field"><label>Break Minutes *</label><input type="number" min="0" max="240" name="break_minutes" value="{{ old('break_minutes',$attendance->break_minutes??60) }}" required></div>
    <div class="field"><label>Late Minutes *</label><input type="number" min="0" max="1440" name="late_minutes" value="{{ old('late_minutes',$attendance->late_minutes??0) }}" required></div>
    <div class="field"><label>Undertime Minutes *</label><input type="number" min="0" max="1440" name="undertime_minutes" value="{{ old('undertime_minutes',$attendance->undertime_minutes??0) }}" required></div>
    <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$attendance->notes) }}</textarea></div>
</div><div class="hr"></div><button class="btn btn-primary">{{ $attendance->exists?'Save Changes':'Record Attendance' }}</button></form>
@endsection
