@extends('layouts.app')
@section('title','Reports')
@section('content')
<div class="page-head">
    <div><h1>Reports & Export</h1><p>Operational and finance reports from the same normalized shipment database.</p></div>
    @if(auth()->user()->canPermission('reports.*'))
    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('reports.export',['format'=>'csv']+request()->query()) }}">Export CSV</a>
        <a class="btn btn-primary" href="{{ route('reports.export',['format'=>'xlsx']+request()->query()) }}">Export Excel</a>
    </div>
    @endif
</div>

<div class="card">
<form class="filters" method="get">
    <div class="field"><label>Report Type</label><select name="report">
        @foreach($reportTypes as $key=>$label)
            <option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>
        @endforeach
    </select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="{{ request('to') }}"></div>
    <div class="field"><label>Consignee</label><select name="consignee_id"><option value="">All</option>@foreach($consignees as $x)<option value="{{ $x->id }}" @selected(request('consignee_id')==$x->id)>{{ $x->name }}</option>@endforeach</select></div>
    <div class="field"><label>Shipping Line</label><select name="shipping_line_id"><option value="">All</option>@foreach($lines as $x)<option value="{{ $x->id }}" @selected(request('shipping_line_id')==$x->id)>{{ $x->name }}</option>@endforeach</select></div>
    <div class="field"><label>Port</label><select name="port_id"><option value="">All</option>@foreach($ports as $x)<option value="{{ $x->id }}" @selected(request('port_id')==$x->id)>{{ $x->code }}</option>@endforeach</select></div>
    <div class="field"><label>Selectivity</label><select name="selectivity"><option value="">All</option>@foreach($selectivities as $x)<option value="{{ $x->code }}" @selected(request('selectivity')===$x->code)>{{ $x->name }}</option>@endforeach</select></div>
    <div class="field"><label>Batch</label><select name="batch_id"><option value="">All</option>@foreach($batches as $x)<option value="{{ $x->id }}" @selected(request('batch_id')==$x->id)>{{ $x->batch_code }}</option>@endforeach</select></div>
    <div class="field"><label>Status</label><input name="status" value="{{ request('status') }}" placeholder="e.g. RELEASED / PAID"></div>
    <button class="btn btn-secondary">Run Report</button>
    <a class="btn btn-secondary" href="{{ route('reports.index',['report'=>$type]) }}">Reset</a>
</form>

<div class="table-wrap"><table class="table">
@if($type==='budgets')
    <thead><tr><th>Budget</th><th>Date</th><th>Entry / Consignee</th><th>Batch</th><th>Budget</th><th>Disbursed</th><th>Actual</th><th>Variance</th><th>Status</th></tr></thead>
    <tbody>@forelse($records as $r)<tr><td><a href="{{ route('budgets.show',$r) }}"><strong>{{ $r->budget_no }}</strong></a></td><td>{{ $r->requested_at?->format('M d, Y') }}</td><td>{{ $r->entry?->display_entry }}<div class="small muted">{{ $r->entry?->shipment?->consignee?->name }}</div></td><td>{{ $r->batch?->batch_code ?: '—' }}</td><td class="money">₱{{ number_format($r->total_budget,2) }}</td><td class="money">₱{{ number_format($r->disbursements->sum('amount'),2) }}</td><td class="money">₱{{ number_format($r->expenses->sum('amount'),2) }}</td><td class="money">₱{{ number_format($r->total_budget-$r->expenses->sum('amount'),2) }}</td><td>{{ $r->status }}</td></tr>@empty<tr><td colspan="9" class="empty">No records match the filters.</td></tr>@endforelse</tbody>
@elseif($type==='expenses')
    <thead><tr><th>Date</th><th>Entry</th><th>Consignee</th><th>Charge</th><th>Budget / Batch</th><th>Payee</th><th>Receipt</th><th>Amount</th></tr></thead>
    <tbody>@forelse($records as $r)<tr><td>{{ $r->expense_date?->format('M d, Y') }}</td><td>{{ $r->entry?->display_entry }}</td><td>{{ $r->entry?->shipment?->consignee?->name }}</td><td>{{ $r->chargeType?->name }}</td><td>{{ $r->budget?->budget_no ?: '—' }}<div class="small muted">{{ $r->budget?->batch?->batch_code }}</div></td><td>{{ $r->payee }}</td><td>{{ $r->receipt_no }}</td><td class="money">₱{{ number_format($r->amount,2) }}</td></tr>@empty<tr><td colspan="8" class="empty">No records match the filters.</td></tr>@endforelse</tbody>
@elseif($type==='deposits')
    <thead><tr><th>Entry</th><th>Container</th><th>Consignee</th><th>Shipping Line</th><th>Amount</th><th>Status</th><th>Paid</th><th>For Refund</th><th>Refunded</th></tr></thead>
    <tbody>@forelse($records as $r)<tr><td>{{ $r->entry?->display_entry }}</td><td class="mono">{{ $r->container?->container_no }}</td><td>{{ $r->entry?->shipment?->consignee?->name }}</td><td>{{ $r->shippingLine?->name ?: $r->entry?->shipment?->shippingLine?->name }}</td><td class="money">₱{{ number_format($r->amount,2) }}</td><td>{{ $r->status }}</td><td>{{ $r->paid_at?->format('M d, Y') }}</td><td>{{ $r->for_refund_at?->format('M d, Y') }}</td><td>{{ $r->refunded_at?->format('M d, Y') }}</td></tr>@empty<tr><td colspan="9" class="empty">No records match the filters.</td></tr>@endforelse</tbody>
@elseif($type==='billings')
    <thead><tr><th>Invoice</th><th>Date / Due</th><th>Entry / B-L</th><th>Consignee</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
    <tbody>@forelse($records as $r)<tr><td><a href="{{ route('billings.show',$r) }}"><strong>{{ $r->invoice_no ?: '#'.$r->id }}</strong></a></td><td>{{ $r->billing_date?->format('M d, Y') }}<div class="small muted">Due {{ $r->due_date?->format('M d, Y') ?: '—' }}</div></td><td>{{ $r->entry?->display_entry ?: '—' }}<div class="mono small">{{ $r->shipment?->bl_no }}</div></td><td>{{ $r->shipment?->consignee?->name }}</td><td class="money">₱{{ number_format($r->amount,2) }}</td><td class="money">₱{{ number_format($r->payments->sum('amount'),2) }}</td><td class="money">₱{{ number_format(max(0,$r->amount-$r->payments->sum('amount')),2) }}</td><td>{{ $r->status }}</td></tr>@empty<tr><td colspan="8" class="empty">No records match the filters.</td></tr>@endforelse</tbody>
@else
    <thead><tr><th>Entry</th><th>Date Filed</th><th>Consignee</th><th>Shipping Line / B-L</th><th>Port</th><th>Selectivity</th><th>Stage</th><th>Status</th><th>Containers</th></tr></thead>
    <tbody>@forelse($records as $r)<tr><td><a href="{{ route('customs-entries.show',$r) }}"><strong>{{ $r->display_entry }}</strong></a></td><td>{{ $r->date_filed?->format('M d, Y') }}</td><td>{{ $r->shipment?->consignee?->name }}</td><td>{{ $r->shipment?->shippingLine?->name }}<div class="mono small">{{ $r->shipment?->bl_no }}</div></td><td>{{ $r->port?->code }}</td><td>{{ $r->selectivity }}</td><td>{{ $r->current_stage }}</td><td>{{ $r->status }}</td><td class="small">{{ $r->containers->pluck('container_no')->join(', ') }}</td></tr>@empty<tr><td colspan="9" class="empty">No records match the filters.</td></tr>@endforelse</tbody>
@endif
</table></div>
{{ $records->links() }}
</div>
@endsection
