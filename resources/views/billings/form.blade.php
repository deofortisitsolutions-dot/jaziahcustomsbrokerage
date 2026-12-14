@extends('layouts.app')
@section('title',$billing->exists?'Edit Billing':'New Billing')
@section('content')
<div class="page-head"><div><h1>{{ $billing->exists?'Edit Client Billing':'New Client Billing' }}</h1></div><a class="btn btn-secondary" href="{{ $billing->exists?route('billings.show',$billing):route('billings.index') }}">Cancel</a></div>
<form class="card" method="post" action="{{ $billing->exists?route('billings.update',$billing):route('billings.store') }}">@csrf @if($billing->exists)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label>Shipment *</label><select name="shipment_id" required><option value="">Select</option>@foreach($shipments as $s)<option value="{{ $s->id }}" @selected(old('shipment_id',$billing->shipment_id)==$s->id)>{{ $s->bl_no ?: 'No B/L' }} — {{ $s->consignee?->name }}</option>@endforeach</select></div>
<div class="field"><label>Customs Entry</label><select name="customs_entry_id"><option value="">—</option>@foreach($entries as $e)<option value="{{ $e->id }}" @selected(old('customs_entry_id',$billing->customs_entry_id)==$e->id)>{{ $e->display_entry }}</option>@endforeach</select><div class="small muted">The selected entry must belong to the shipment.</div></div>
<div class="field"><label>Invoice No.</label><input name="invoice_no" value="{{ old('invoice_no',$billing->invoice_no) }}"></div>
<div class="field"><label>Status</label>@if($billing->exists && $billing->payments()->doesntExist())<select name="status">@foreach(['PENDING','CANCELLED'] as $x)<option @selected(old('status',$billing->status?:'PENDING')===$x)>{{ $x }}</option>@endforeach</select>@else<input type="hidden" name="status" value="{{ $billing->status ?: 'PENDING' }}"><div class="value">{{ $billing->status ?: 'PENDING' }}</div>@endif</div>
<div class="field"><label>Billing Date *</label><input type="date" name="billing_date" value="{{ old('billing_date',$billing->billing_date?->format('Y-m-d')?:date('Y-m-d')) }}" required></div>
<div class="field"><label>Due Date</label><input type="date" name="due_date" value="{{ old('due_date',$billing->due_date?->format('Y-m-d')) }}"></div>
<div class="field"><label>Amount *</label><input type="number" min="0" step="0.01" name="amount" value="{{ old('amount',$billing->amount) }}" required></div>
<div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$billing->notes) }}</textarea></div>
</div><div class="hr"></div><button class="btn btn-primary">{{ $billing->exists?'Save Changes':'Create Billing' }}</button></form>
@endsection
