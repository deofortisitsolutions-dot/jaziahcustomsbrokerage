@extends('layouts.app')
@section('title', 'Container Deposits')
@section('content')
@php
    $nextStatuses = [
        'NOT REQUIRED' => 'REQUIRED',
        'REQUIRED' => 'PAID',
        'PAID' => 'FOR REFUND',
        'FOR REFUND' => 'FOLLOW-UP',
        'FOLLOW-UP' => 'REFUNDED',
    ];
@endphp
<div class="page-head">
    <div>
        <h1>Container Deposit Monitoring</h1>
        <p>Track required, paid, for-refund, follow-up and refunded deposits.</p>
    </div>
    @if(auth()->user()->canPermission('deposits.*'))
        <a class="btn btn-primary" href="{{ route('container-deposits.create') }}">+ Deposit</a>
    @endif
</div>
<div class="card">
    <form class="filters" method="get">
        <div class="field search">
            <label for="deposit-entry">Entry No.</label>
            <input id="deposit-entry" name="entry_no" value="{{ request('entry_no') }}" placeholder="e.g. C-125122">
        </div>
        <div class="field search">
            <label for="deposit-container">Container No.</label>
            <input id="deposit-container" name="container_no" value="{{ request('container_no') }}" placeholder="e.g. IAAU3680164">
        </div>
        <div class="field">
            <label for="deposit-line">Shipping Line</label>
            <select id="deposit-line" name="shipping_line_id">
                <option value="">All</option>
                @foreach($lines as $line)
                    <option value="{{ $line->id }}" @selected((string) request('shipping_line_id') === (string) $line->id)>{{ $line->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="deposit-status">Status</label>
            <select id="deposit-status" name="status">
                <option value="">All</option>
                @foreach(['NOT REQUIRED', 'REQUIRED', 'PAID', 'FOR REFUND', 'FOLLOW-UP', 'REFUNDED'] as $status)
                    <option @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Filter</button>
        <a class="btn btn-secondary" href="{{ route('container-deposits.index') }}">Reset</a>
    </form>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Entry</th><th>Container</th><th>Shipping Line</th><th>Amount</th><th>Status</th><th>Paid</th><th>Refunded</th><th></th></tr></thead>
        <tbody>
        @forelse($deposits as $deposit)
            <tr>
                <td>{{ $deposit->entry?->display_entry }}</td>
                <td class="mono">{{ $deposit->container?->container_no ?: '-' }}</td>
                <td>{{ $deposit->shippingLine?->name }}</td>
                <td class="money">&#8369;{{ number_format($deposit->amount, 2) }}</td>
                <td><span class="badge {{ $deposit->status === 'REFUNDED' ? 'badge-success' : ($deposit->status === 'FOLLOW-UP' ? 'badge-danger' : 'badge-warning') }}">{{ $deposit->status }}</span></td>
                <td>{{ $deposit->paid_at?->format('M d, Y') }}</td>
                <td>{{ $deposit->refunded_at?->format('M d, Y') }}</td>
                <td>
                    @if(auth()->user()->canPermission('deposits.*'))
                        <div class="actions">
                            <a class="btn btn-sm btn-secondary" href="{{ route('container-deposits.edit', $deposit) }}">Edit</a>
                            @if(isset($nextStatuses[$deposit->status]))
                                <form method="post" action="{{ route('container-deposits.status', $deposit) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $nextStatuses[$deposit->status] }}">
                                    <button class="btn btn-sm btn-primary">Mark {{ $nextStatuses[$deposit->status] }}</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">No container deposits.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $deposits->links() }}
</div>
@endsection
