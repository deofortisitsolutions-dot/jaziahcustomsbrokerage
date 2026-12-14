@extends('layouts.app')
@section('title',$budget->budget_no)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $budget->budget_no }}</h1>
        <p>{{ $budget->entry?->display_entry }} · {{ $budget->entry?->shipment?->consignee?->name }}</p>
    </div>
    <div class="actions">
        @if(auth()->user()->canPermission('budgets.edit') && in_array($budget->status,['DRAFT','RETURNED'],true))
            <form method="post" action="{{ route('budgets.submit',$budget) }}">@csrf<button class="btn btn-primary">Submit for Approval</button></form>
        @endif
        @if(auth()->user()->canPermission('budgets.approve') && $budget->status==='FOR APPROVAL')
            <form method="post" action="{{ route('budgets.approve',$budget) }}">@csrf<button class="btn btn-primary">Approve Budget</button></form>
            <form method="post" action="{{ route('budgets.return-for-correction',$budget) }}">@csrf
                <input name="reason" aria-label="Correction reason" placeholder="Reason for correction" required maxlength="2000">
                <button class="btn btn-secondary">Return for Correction</button>
            </form>
            <form method="post" action="{{ route('budgets.reject',$budget) }}">@csrf
                <input name="reason" aria-label="Rejection reason" placeholder="Reason for rejection" required maxlength="2000">
                <button class="btn btn-danger">Reject Budget</button>
            </form>
        @endif
        @if(auth()->user()->canPermission('expenses.*'))
            <a class="btn btn-secondary" href="{{ route('expenses.create',['entry'=>$budget->customs_entry_id,'budget'=>$budget->id]) }}">+ Actual Expense</a>
        @endif
        @if(auth()->user()->canPermission('liquidations.view'))
            <a class="btn btn-secondary" href="{{ route('liquidations.show',$budget) }}">Liquidation</a>
        @endif
    </div>
</div>

@if($budget->notes)
    <div class="card" style="margin-top:16px"><h3 class="section-title">Notes and Review History</h3><div class="pre-wrap">{{ $budget->notes }}</div></div>
@endif

<div class="grid grid-4">
    <div class="card kpi"><div class="label">Budget</div><div class="value">₱{{ number_format($budget->total_budget,2) }}</div></div>
    <div class="card kpi"><div class="label">Cash on Hand</div><div class="value">₱{{ number_format($budget->cash_on_hand,2) }}</div></div>
    <div class="card kpi"><div class="label">Already Paid</div><div class="value">₱{{ number_format($budget->already_paid,2) }}</div></div>
    <div class="card kpi"><div class="label">Lacking Amount</div><div class="value {{ $budget->lacking_amount>0?'warning-text':'' }}">₱{{ number_format($budget->lacking_amount,2) }}</div></div>
</div>

<div class="grid grid-2" style="margin-top:16px">
    <div class="card">
        <h3 class="section-title">Budget Lines</h3>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Charge</th><th>Unit</th><th>Qty</th><th>Rate Snapshot</th><th>Amount</th>@if(auth()->user()->canPermission('budgets.edit')&&in_array($budget->status,['DRAFT','RETURNED'],true))<th></th>@endif</tr></thead>
            <tbody>
            @forelse($budget->lines as $line)
                <tr>
                    <td><strong>{{ $line->description ?: $line->chargeType?->name }}</strong><div class="small muted">{{ $line->rate_id ? 'Automatic rate' : 'Manual line' }}</div></td>
                    <td>{{ $line->unit }}</td>
                    <td>{{ number_format($line->quantity,3) }}</td>
                    <td class="money">₱{{ number_format($line->unit_rate,4) }}<div class="small muted">{{ $line->rate_id ? 'Rate #'.$line->rate_id : 'Manual snapshot' }}</div></td>
                    <td class="money"><strong>₱{{ number_format($line->amount,2) }}</strong></td>
                    @if(auth()->user()->canPermission('budgets.edit')&&in_array($budget->status,['DRAFT','RETURNED'],true))
                        <td><form method="post" action="{{ route('budgets.lines.destroy',[$budget,$line]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" data-confirm="Remove this budget line?">Remove</button></form></td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No budget lines.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><th colspan="4" class="right">TOTAL</th><th class="money">₱{{ number_format($budget->total_budget,2) }}</th><th></th></tr></tfoot>
        </table></div>

        @if(auth()->user()->canPermission('budgets.edit')&&in_array($budget->status,['DRAFT','RETURNED'],true))
            <div class="hr"></div>
            <h3 class="section-title">Add Manual / Variable Line</h3>
            <form method="post" action="{{ route('budgets.lines.store',$budget) }}">@csrf
                <div class="form-grid">
                    <div class="field"><label>Charge Type *</label><select name="charge_type_id" required><option value="">Select</option>@foreach($charges as $charge)<option value="{{ $charge->id }}">{{ $charge->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Description</label><input name="description" placeholder="Optional custom description"></div>
                    <div class="field"><label>Unit *</label><select name="unit" required>@foreach(['FIXED','PER CONTAINER','PER DAY','PER CBM','PER RT','PER PACKAGE','PER BL'] as $unit)<option>{{ $unit }}</option>@endforeach</select></div>
                    <div class="field"><label>Quantity *</label><input name="quantity" type="number" step="0.001" min="0" value="1" required></div>
                    <div class="field"><label>Unit Rate *</label><input name="unit_rate" type="number" step="0.0001" min="0" required></div>
                    <div class="field"><label>Notes</label><input name="notes"></div>
                </div>
                <button class="btn btn-secondary" style="margin-top:12px">Add Manual Line</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h3 class="section-title">Fund Disbursements</h3>
        <table class="table"><thead><tr><th>Date</th><th>Reference</th><th>Amount</th></tr></thead><tbody>
        @forelse($budget->disbursements as $disbursement)
            <tr><td>{{ $disbursement->disbursement_date?->format('M d, Y') }}</td><td>{{ $disbursement->reference_no ?: '—' }}</td><td class="money">₱{{ number_format($disbursement->amount,2) }}</td></tr>
        @empty
            <tr><td colspan="3" class="empty">No funds released.</td></tr>
        @endforelse
        </tbody></table>

        @if(auth()->user()->canPermission('budgets.disburse') && in_array($budget->status,['APPROVED','FUNDS RELEASED']))
            <div class="hr"></div>
            <h3 class="section-title">Release Funds</h3>
            <form method="post" action="{{ route('budgets.disburse',$budget) }}">@csrf
                <div class="form-grid">
                    <div class="field"><label>Amount</label><input name="amount" type="number" step="0.01" min="0.01" required></div>
                    <div class="field"><label>Date</label><input name="disbursement_date" type="date" value="{{ date('Y-m-d') }}" required></div>
                    <div class="field"><label>Method</label><select name="payment_method_id"><option value="">—</option>@foreach($methods as $method)<option value="{{ $method->id }}">{{ $method->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Bank</label><select name="bank_id"><option value="">—</option>@foreach($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->name }}</option>@endforeach</select></div>
                    <div class="field full"><label>Reference No.</label><input name="reference_no"></div>
                </div>
                <button class="btn btn-primary" style="margin-top:12px">Record Disbursement</button>
            </form>
        @elseif(auth()->user()->canPermission('budgets.disburse') && in_array($budget->status,['DRAFT','FOR APPROVAL']))
            <div class="small muted" style="margin-top:12px">Approve this budget before releasing funds.</div>
        @endif
    </div>
</div>

<div class="card" style="margin-top:16px">
    <h3 class="section-title">Budget vs Actual</h3>
    @php
        $actual = $budget->expenses->sum('amount');
        $variance = $budget->total_budget - $actual;
    @endphp
    <div class="grid grid-3">
        <div class="kpi"><div class="label">Budget</div><div class="value">₱{{ number_format($budget->total_budget,2) }}</div></div>
        <div class="kpi"><div class="label">Actual</div><div class="value">₱{{ number_format($actual,2) }}</div></div>
        <div class="kpi"><div class="label">Variance</div><div class="value {{ $variance<0?'danger-text':'success-text' }}">₱{{ number_format($variance,2) }}</div><div class="hint">{{ $variance<0?'Over budget':'Under / within budget' }}</div></div>
    </div>
</div>
@endsection
