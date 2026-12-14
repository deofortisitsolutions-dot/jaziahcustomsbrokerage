@extends('layouts.app')

@section('title', 'Liquidation '.$budget->budget_no)

@section('content')
    <div class="page-head">
        <div>
            <h1>Liquidation - {{ $budget->budget_no }}</h1>
            <p>{{ $budget->entry?->display_entry }} &middot; {{ $budget->entry?->shipment?->consignee?->name }}</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('budgets.show', $budget) }}">View Budget</a>
    </div>

    <div class="grid grid-4">
        <div class="card kpi"><div class="label">Budget</div><div class="value">&#8369;{{ number_format($liquidation->total_budget, 2) }}</div></div>
        <div class="card kpi"><div class="label">Funds Released</div><div class="value">&#8369;{{ number_format($liquidation->total_disbursed, 2) }}</div></div>
        <div class="card kpi"><div class="label">Actual Expenses</div><div class="value">&#8369;{{ number_format($liquidation->total_actual, 2) }}</div></div>
        <div class="card kpi">
            <div class="label">Variance</div>
            <div class="value {{ $liquidation->variance < 0 ? 'danger-text' : 'success-text' }}">&#8369;{{ number_format($liquidation->variance, 2) }}</div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top: 16px">
        <div class="card">
            <h3 class="section-title">Actual Expenses</h3>
            @if($unallocatedExpenseCount > 0)
                <p class="warning-text">{{ $unallocatedExpenseCount }} expense(s) for this entry have no budget link and are excluded from this liquidation. <a href="{{ route('expenses.index', ['entry' => $budget->customs_entry_id, 'allocation' => 'unallocated']) }}">Review unallocated expenses</a> before approving.</p>
            @endif
            <p>Existing cash: &#8369;{{ number_format($budget->cash_on_hand, 2) }} &middot; Previously paid: &#8369;{{ number_format($budget->already_paid, 2) }}. Reconciliation includes these amounts together with released funds. Record all related costs, including previously paid costs, as linked actual expenses.</p>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Charge</th><th>Date</th><th>Amount</th></tr></thead>
                    <tbody>
                        @forelse($budget->expenses as $expense)
                            <tr>
                                <td>{{ $expense->chargeType?->name }}</td>
                                <td>{{ $expense->expense_date?->format('M d, Y') }}</td>
                                <td class="money">&#8369;{{ number_format($expense->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No actual expenses.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="dashboard-panel-head">
                <div>
                    <h3 class="section-title">Reconciliation</h3>
                    <p><span class="badge badge-info">{{ $liquidation->status }}</span></p>
                </div>
            </div>

            <div class="liquidation-settlement-grid">
                <div class="liquidation-settlement">
                    <span>Reimbursement</span>
                    <strong>&#8369;{{ number_format($liquidation->reimbursement, 2) }}</strong>
                    <span class="badge {{ $liquidation->reimbursement_status === 'PAID' ? 'badge-success' : 'badge-warning' }}">{{ $liquidation->reimbursement_status }}</span>
                    @if($liquidation->status === 'LIQUIDATED' && $liquidation->reimbursement_status === 'PENDING')
                        <form method="post" action="{{ route('liquidations.settle', [$budget, 'reimbursement']) }}">
                            @csrf
                            <button class="btn btn-sm btn-secondary">Mark Paid</button>
                        </form>
                    @endif
                </div>
                <div class="liquidation-settlement">
                    <span>Cash Return</span>
                    <strong>&#8369;{{ number_format($liquidation->cash_return, 2) }}</strong>
                    <span class="badge {{ $liquidation->cash_return_status === 'RECEIVED' ? 'badge-success' : 'badge-warning' }}">{{ $liquidation->cash_return_status }}</span>
                    @if($liquidation->status === 'LIQUIDATED' && $liquidation->cash_return_status === 'PENDING')
                        <form method="post" action="{{ route('liquidations.settle', [$budget, 'cash-return']) }}">
                            @csrf
                            <button class="btn btn-sm btn-secondary">Mark Received</button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="post" action="{{ route('liquidations.update', $budget) }}" style="margin-top: 16px">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="additional-releasing">Additional Releasing</label>
                        <input id="additional-releasing" type="number" min="0" step="0.01" name="additional_releasing" value="{{ old('additional_releasing', $liquidation->additional_releasing) }}" @disabled(in_array($liquidation->status, ['LIQUIDATED', 'CLOSED'], true))>
                    </div>
                    <div class="field">
                        <label for="liquidation-status">Status</label>
                        <select id="liquidation-status" name="status">
                            @foreach($allowedStatuses as $status)
                                <option @selected(old('status', $liquidation->status) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field full">
                        <label for="liquidation-notes">Notes</label>
                        <textarea id="liquidation-notes" name="notes">{{ old('notes', $liquidation->notes) }}</textarea>
                        @error('notes')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button class="btn btn-primary" style="margin-top: 12px">Save Reconciliation</button>
            </form>
        </div>
    </div>
@endsection
