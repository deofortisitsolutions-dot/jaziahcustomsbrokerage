@extends('layouts.app')
@section('title',$deduction->exists?'Edit Deduction':'New Deduction')
@section('content')
<div class="page-head"><div><h1>{{ $deduction->exists?'Edit Deduction':'New Deduction' }}</h1><p>Active deductions are snapshotted when a draft payroll is generated.</p></div><a class="btn btn-secondary" href="{{ route('hr.deductions.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ $deduction->exists?route('hr.deductions.update',$deduction):route('hr.deductions.store') }}">@csrf @if($deduction->exists)@method('PUT')@endif<div class="form-grid">
    <div class="field"><label>Employee *</label><select name="employee_id" required>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id',$deduction->employee_id)==$employee->id)>{{ $employee->employee_no }} - {{ $employee->full_name }}</option>@endforeach</select></div>
    <div class="field"><label>Type *</label><select name="deduction_type">@foreach(\App\Models\EmployeeDeduction::TYPES as $type)<option @selected(old('deduction_type',$deduction->deduction_type)===$type)>{{ $type }}</option>@endforeach</select></div>
    <div class="field"><label>Description *</label><input name="description" value="{{ old('description',$deduction->description) }}" required></div>
    <div class="field"><label>Amount *</label><input type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount',$deduction->amount) }}" required></div>
    <div class="field"><label>Frequency *</label><select name="frequency">@foreach(\App\Models\EmployeeDeduction::FREQUENCIES as $frequency)<option @selected(old('frequency',$deduction->frequency?:'PER PAYROLL')===$frequency)>{{ $frequency }}</option>@endforeach</select></div>
    <div class="field"><label>Status *</label><select name="is_active"><option value="1" @selected(old('is_active',$deduction->is_active??1)==1)>Active</option><option value="0" @selected(old('is_active',$deduction->is_active??1)==0)>Inactive</option></select></div>
    <div class="field"><label>Effective From *</label><input type="date" name="effective_from" value="{{ old('effective_from',$deduction->effective_from?->format('Y-m-d')?:date('Y-m-d')) }}" required></div>
    <div class="field"><label>Effective To</label><input type="date" name="effective_to" value="{{ old('effective_to',$deduction->effective_to?->format('Y-m-d')) }}"></div>
    <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$deduction->notes) }}</textarea></div>
</div><div class="hr"></div><button class="btn btn-primary">{{ $deduction->exists?'Save Changes':'Create Deduction' }}</button></form>
@endsection
