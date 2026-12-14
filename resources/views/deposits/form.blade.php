@extends('layouts.app')
@section('title', $deposit->exists ? 'Edit Deposit' : 'New Container Deposit')
@section('content')
<div class="page-head">
    <div><h1>{{ $deposit->exists ? 'Edit Container Deposit' : 'New Container Deposit' }}</h1></div>
    <a class="btn btn-secondary" href="{{ route('container-deposits.index') }}">Cancel</a>
</div>
<form class="card" method="post" action="{{ $deposit->exists ? route('container-deposits.update', $deposit) : route('container-deposits.store') }}">
    @csrf
    @if($deposit->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field">
            <label>Customs Entry</label>
            <select name="customs_entry_id">
                <option value="">-</option>
                @foreach($entries as $entry)
                    <option value="{{ $entry->id }}" @selected(old('customs_entry_id', $deposit->customs_entry_id) == $entry->id)>{{ $entry->display_entry }} - {{ $entry->shipment?->consignee?->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Container</label>
            <select name="container_id">
                <option value="">-</option>
                @foreach($containers as $container)
                    <option value="{{ $container->id }}" @selected(old('container_id', $deposit->container_id) == $container->id)>{{ $container->container_no }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Shipping Line</label>
            <select name="shipping_line_id">
                <option value="">-</option>
                @foreach($lines as $line)
                    <option value="{{ $line->id }}" @selected(old('shipping_line_id', $deposit->shipping_line_id) == $line->id)>{{ $line->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label>Amount *</label><input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $deposit->amount ?: 0) }}" required></div>
        <div class="field">
            <label>Status</label>
            @if($deposit->exists)
                <input value="{{ $deposit->status }}" disabled>
                <input type="hidden" name="status" value="{{ $deposit->status }}">
            @else
                <select name="status">
                    @foreach(['NOT REQUIRED', 'REQUIRED'] as $status)
                        <option @selected(old('status', $deposit->status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="field"><label>Reference</label><input name="reference_no" value="{{ old('reference_no', $deposit->reference_no) }}"></div>
        <div class="field"><label>Paid Date</label><input type="date" name="paid_at" value="{{ old('paid_at', $deposit->paid_at?->format('Y-m-d')) }}"></div>
        <div class="field"><label>For Refund Date</label><input type="date" name="for_refund_at" value="{{ old('for_refund_at', $deposit->for_refund_at?->format('Y-m-d')) }}"></div>
        <div class="field"><label>Refunded Date</label><input type="date" name="refunded_at" value="{{ old('refunded_at', $deposit->refunded_at?->format('Y-m-d')) }}"></div>
        <div class="field"><label>Refund Amount</label><input type="number" min="0" step="0.01" name="refund_amount" value="{{ old('refund_amount', $deposit->refund_amount) }}"></div>
        <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes', $deposit->notes) }}</textarea></div>
    </div>
    <div class="hr"></div>
    <button class="btn btn-primary">Save Deposit</button>
</form>
@endsection
