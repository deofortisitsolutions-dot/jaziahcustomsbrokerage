@extends('layouts.app')
@section('title',$expense->exists?'Edit Actual Expense':'Record Actual Expense')
@section('content')
<div class="page-head"><div><h1>{{ $expense->exists?'Edit Actual Expense':'Record Actual Expense' }}</h1><p>Amounts are linked to the customs entry and, when selected, to a budget belonging to the same entry.</p></div><a class="btn btn-secondary" href="{{ route('expenses.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ $expense->exists?route('expenses.update',$expense):route('expenses.store') }}">@csrf @if($expense->exists)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label>Customs Entry *</label><select name="customs_entry_id" required><option value="">Select entry</option>@foreach($entries as $e)<option value="{{ $e->id }}" @selected(old('customs_entry_id',$expense->customs_entry_id)==$e->id)>{{ $e->display_entry }} — {{ $e->shipment?->consignee?->name }}</option>@endforeach</select></div>
<div class="field"><label>Budget</label><select name="budget_request_id"><option value="">No budget link</option>@foreach($budgets as $b)<option value="{{ $b->id }}" @selected(old('budget_request_id',$expense->budget_request_id)==$b->id)>{{ $b->budget_no }}</option>@endforeach</select><div class="small muted">Budget must belong to the selected entry.</div></div>
<div class="field"><label>Charge Type *</label><select name="charge_type_id" required>@foreach($charges as $c)<option value="{{ $c->id }}" @selected(old('charge_type_id',$expense->charge_type_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
<div class="field"><label>Amount *</label><input name="amount" type="number" min="0" step="0.01" value="{{ old('amount',$expense->amount) }}" required></div>
<div class="field"><label>Expense Date *</label><input name="expense_date" type="date" value="{{ old('expense_date',$expense->expense_date?->format('Y-m-d')?:date('Y-m-d')) }}" required></div>
<div class="field"><label>Payee</label><input name="payee" value="{{ old('payee',$expense->payee) }}"></div>
<div class="field"><label>Receipt No.</label><input name="receipt_no" value="{{ old('receipt_no',$expense->receipt_no) }}"></div>
<div class="field"><label>Payment Method</label><select name="payment_method_id"><option value="">—</option>@foreach($methods as $x)<option value="{{ $x->id }}" @selected(old('payment_method_id',$expense->payment_method_id)==$x->id)>{{ $x->name }}</option>@endforeach</select></div>
<div class="field"><label>Bank</label><select name="bank_id"><option value="">—</option>@foreach($banks as $x)<option value="{{ $x->id }}" @selected(old('bank_id',$expense->bank_id)==$x->id)>{{ $x->name }}</option>@endforeach</select></div>
<div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$expense->notes) }}</textarea></div>
</div><div class="hr"></div><button class="btn btn-primary">{{ $expense->exists?'Save Changes':'Record Expense' }}</button></form>
@endsection
