@extends('layouts.app')
@section('title','Payroll')
@section('content')
<div class="page-head"><div><h1>Payroll</h1><p>Payroll periods, approvals, payments, and employee payslips.</p></div><a class="btn btn-primary" href="{{ route('hr.payroll.create') }}">+ Generate Payroll</a></div>
<div class="card"><form class="filters" method="get"><div class="field"><label>Status</label><select name="status"><option value="">All statuses</option>@foreach(\App\Models\PayrollRun::STATUSES as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></div><button class="btn btn-secondary">Filter</button><a class="btn btn-secondary" href="{{ route('hr.payroll.index') }}">Reset</a></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Payroll</th><th>Period</th><th>Pay Date</th><th>Employees</th><th>Gross</th><th>Net</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($runs as $run)<tr><td><a href="{{ route('hr.payroll.show',$run) }}"><strong>{{ $run->payroll_no }}</strong></a></td><td>{{ $run->period_start?->format('M d') }} - {{ $run->period_end?->format('M d, Y') }}</td><td>{{ $run->pay_date?->format('M d, Y') }}</td><td>{{ $run->items_count }}</td><td class="money">&#8369;{{ number_format($run->items_sum_gross_pay,2) }}</td><td class="money"><strong>&#8369;{{ number_format($run->items_sum_net_pay,2) }}</strong></td><td><span class="badge {{ $run->status==='PAID'?'badge-success':($run->status==='APPROVED'?'badge-info':'badge-warning') }}">{{ $run->status }}</span></td><td><a class="btn btn-sm btn-secondary" href="{{ route('hr.payroll.show',$run) }}">Open</a></td></tr>
@empty<tr><td colspan="8" class="empty">No payroll runs generated.</td></tr>@endforelse
</tbody></table></div>{{ $runs->links() }}</div>
@endsection
