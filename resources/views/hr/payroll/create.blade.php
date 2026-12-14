@extends('layouts.app')
@section('title','Generate Payroll')
@section('content')
<div class="page-head"><div><h1>Generate Payroll</h1><p>Create a draft for all active employees using attendance and active deduction records.</p></div><a class="btn btn-secondary" href="{{ route('hr.payroll.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ route('hr.payroll.store') }}">@csrf<div class="form-grid">
    <div class="field"><label>Period Start *</label><input type="date" name="period_start" value="{{ old('period_start',now()->startOfMonth()->format('Y-m-d')) }}" required></div>
    <div class="field"><label>Period End *</label><input type="date" name="period_end" value="{{ old('period_end',now()->day<=15?now()->startOfMonth()->addDays(14)->format('Y-m-d'):now()->endOfMonth()->format('Y-m-d')) }}" required></div>
    <div class="field"><label>Pay Date *</label><input type="date" name="pay_date" value="{{ old('pay_date',now()->day<=15?now()->startOfMonth()->addDays(14)->format('Y-m-d'):now()->endOfMonth()->format('Y-m-d')) }}" required></div>
    <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes') }}</textarea></div>
</div><div class="hr"></div><button class="btn btn-primary">Generate Draft Payroll</button></form>
@endsection
