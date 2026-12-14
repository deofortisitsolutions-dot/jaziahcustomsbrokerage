@extends('layouts.app')
@section('title','Releasing Budgets')
@section('content')
<div class="page-head">
    <div><h1>Releasing Budgets</h1><p>Automatic costing from effective-dated port and charge rates.</p></div>
    @if(auth()->user()->canPermission('budgets.create'))<a class="btn btn-primary" href="{{ route('budgets.create') }}">+ Generate Budget</a>@endif
</div>
<div class="card">
    <form class="filters"><div class="field search"><label>Search</label><input name="q" value="{{ request('q') }}" placeholder="Budget or entry no."></div><div class="field"><label>Status</label><select name="status"><option value="">All</option>@foreach(['DRAFT','FOR APPROVAL','RETURNED','REJECTED','APPROVED','FUNDS RELEASED','LIQUIDATED','CLOSED'] as $x)<option @selected(request('status')===$x)>{{ $x }}</option>@endforeach</select></div><button class="btn btn-secondary">Filter</button></form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Budget No.</th><th>Entry</th><th>Consignee</th><th>Batch</th><th>Total Budget</th><th>Lacking</th><th>Status</th></tr></thead><tbody>@forelse($budgets as $b)<tr><td><a href="{{ route('budgets.show',$b) }}"><strong>{{ $b->budget_no }}</strong></a></td><td>{{ $b->entry?->display_entry }}</td><td>{{ $b->entry?->shipment?->consignee?->name }}</td><td>{{ $b->batch?->batch_code ?: '—' }}</td><td class="money">₱{{ number_format($b->total_budget,2) }}</td><td class="money">₱{{ number_format($b->lacking_amount,2) }}</td><td><span class="badge {{ in_array($b->status,['APPROVED','LIQUIDATED','CLOSED'])?'badge-success':'badge-warning' }}">{{ $b->status }}</span></td></tr>@empty<tr><td colspan="7" class="empty">No budgets.</td></tr>@endforelse</tbody></table></div>
    {{ $budgets->links() }}
</div>
@endsection
