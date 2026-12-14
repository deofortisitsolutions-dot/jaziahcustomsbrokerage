@extends('layouts.app')
@section('title', $entry->display_entry)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $entry->display_entry }}</h1>
        <p>{{ $entry->shipment?->consignee?->name }} &middot; {{ $entry->shipment?->bl_no }} &middot; {{ $entry->port?->code }}</p>
    </div>
    <div class="actions">
        @if(auth()->user()->canPermission('customs.*'))
            <a class="btn btn-secondary" href="{{ route('customs-entries.edit', $entry) }}">Edit Entry</a>
        @endif
        @if(auth()->user()->canPermission('budgets.create'))
            <a class="btn btn-primary" href="{{ route('budgets.create', ['entry' => $entry->id]) }}">Generate Budget</a>
        @endif
    </div>
</div>

<div class="card">
    <h3 class="section-title">Processing Workflow</h3>
    @php
        $stages = config('shipment.entry_stages');
        $current = array_search($entry->current_stage, $stages);
    @endphp
    <div class="timeline">
        @foreach($stages as $index => $stage)
            <span class="step {{ $index < $current ? 'done' : ($index === $current ? 'current' : '') }}">{{ $stage }}</span>
        @endforeach
    </div>
    @if(auth()->user()->canPermission('customs.*') && $allowedNextStages)
        <form method="post" action="{{ route('customs-entries.stage', $entry) }}" class="filters" style="margin-top:15px">
            @csrf
            <div class="field">
                <label>Next Stage</label>
                <select name="stage">
                    @foreach($allowedNextStages as $stage)
                        <option>{{ $stage }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">Update Stage</button>
        </form>
    @endif
</div>

<div class="card" style="margin-top:16px">
    <div class="page-head" style="margin-bottom:14px">
        <div>
            <h3 class="section-title">IAS / PDEA / Customs Requirements</h3>
            <p>Open items block the Paid workflow stage. Waivers require a recorded reason.</p>
        </div>
    </div>
    @if(auth()->user()->canPermission('customs.*') && $entry->current_stage !== 'CLOSED')
        <form method="post" action="{{ route('customs-entries.requirements.store', $entry) }}" class="filters" style="margin-bottom:16px">
            @csrf
            <div class="field"><label>Type</label><select name="requirement_type" required><option>IAS</option><option>PDEA</option><option>OTHER</option></select></div>
            <div class="field"><label>Requirement</label><input name="title" required maxlength="255"></div>
            <div class="field"><label>Owner</label><select name="assigned_to"><option value="">Unassigned</option>@foreach($requirementUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></div>
            <div class="field"><label>Due Date</label><input type="date" name="due_date"></div>
            <div class="field"><label>Evidence</label><select name="shipment_document_id"><option value="">No document</option>@foreach($entry->documents as $document)<option value="{{ $document->id }}">{{ $document->original_name }}</option>@endforeach</select></div>
            <div class="field" style="min-width:220px"><label>Description</label><input name="description"></div>
            <button class="btn btn-primary">Add Requirement</button>
        </form>
    @endif
    <div style="overflow-x:auto">
        <table class="table">
            <thead><tr><th>Requirement</th><th>Owner / Due</th><th>Evidence</th><th>Status / Control</th></tr></thead>
            <tbody>
            @forelse($entry->requirementsChecklist as $requirement)
                <tr>
                    <td><strong>{{ $requirement->requirement_type }} &middot; {{ $requirement->title }}</strong><div class="small muted">{{ $requirement->description ?: 'No description' }}</div></td>
                    <td>{{ $requirement->assignee?->name ?: 'Unassigned' }}<div class="small muted">{{ $requirement->due_date?->format('M d, Y') ?: 'No due date' }}</div></td>
                    <td>
                        @if($requirement->document && auth()->user()->canPermission('documents.view'))
                            <a href="{{ route('documents.download', $requirement->document) }}">{{ $requirement->document->original_name }}</a>
                        @else
                            <span class="muted">None</span>
                        @endif
                    </td>
                    <td style="min-width:560px">
                        @if(auth()->user()->canPermission('customs.*') && $entry->current_stage !== 'CLOSED')
                            <form method="post" action="{{ route('customs-entries.requirements.update', [$entry, $requirement]) }}" class="filters">
                                @csrf @method('patch')
                                <div class="field"><label>Status</label><select name="status">@foreach(\App\Models\CustomsEntryRequirement::STATUSES as $status)<option @selected($requirement->status === $status)>{{ $status }}</option>@endforeach</select></div>
                                <div class="field"><label>Owner</label><select name="assigned_to"><option value="">Unassigned</option>@foreach($requirementUsers as $user)<option value="{{ $user->id }}" @selected($requirement->assigned_to === $user->id)>{{ $user->name }}</option>@endforeach</select></div>
                                <div class="field"><label>Due</label><input type="date" name="due_date" value="{{ $requirement->due_date?->format('Y-m-d') }}"></div>
                                <div class="field"><label>Evidence</label><select name="shipment_document_id"><option value="">None</option>@foreach($entry->documents as $document)<option value="{{ $document->id }}" @selected($requirement->shipment_document_id === $document->id)>{{ $document->original_name }}</option>@endforeach</select></div>
                                <div class="field"><label>Notes / Waiver Reason</label><input name="notes" value="{{ $requirement->notes }}"></div>
                                <button class="btn btn-sm btn-secondary">Update</button>
                            </form>
                        @else
                            <span class="badge badge-gray">{{ $requirement->status }}</span>
                            @if($requirement->completedBy)<div class="small muted">{{ $requirement->completedBy->name }} &middot; {{ $requirement->completed_at?->format('M d, Y H:i') }}</div>@endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">No IAS, PDEA, or other customs requirements recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($entry->requirements)
        <div class="small muted" style="margin-top:12px"><strong>Legacy requirement notes:</strong> {{ $entry->requirements }}</div>
    @endif
</div>

<div class="grid grid-2" style="margin-top:16px">
    <div class="card">
        <h3 class="section-title">Entry Details</h3>
        <div class="detail-grid" style="grid-template-columns:repeat(2,1fr)">
            <div class="detail"><div class="label">Selectivity</div><div class="value">@include('partials.selectivity-badge', ['selectivity' => $entry->selectivity])</div></div>
            <div class="detail"><div class="label">Status</div><div class="value">{{ $entry->status }}</div></div>
            <div class="detail"><div class="label">Examiner</div><div class="value">{{ $entry->examiner?->code }} {{ $entry->examiner?->name }}</div></div>
            <div class="detail"><div class="label">Appraiser</div><div class="value">{{ $entry->appraiser?->code }} {{ $entry->appraiser?->name }}</div></div>
            <div class="detail"><div class="label">Portal</div><div class="value">{{ $entry->portal_status ?: '-' }}</div></div>
            <div class="detail"><div class="label">Folder</div><div class="value">{{ $entry->folder_location ?: '-' }}</div></div>
        </div>
        <div class="hr"></div>
        <strong>Containers</strong>
        <div style="margin-top:8px">
            @forelse($entry->containers as $container)
                <span class="badge badge-gray">{{ $container->container_no }} &middot; {{ $container->size }}</span>
            @empty
                <span class="muted">No containers linked.</span>
            @endforelse
        </div>
    </div>
    <div class="card">
        <h3 class="section-title">Deadlines &amp; Movement</h3>
        <div class="detail-grid" style="grid-template-columns:repeat(2,1fr)">
            <div class="detail"><div class="label">Storage Last Date</div><div class="value">{{ $entry->storage_last_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Extended Storage</div><div class="value">{{ $entry->extended_storage_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">DO Last Date</div><div class="value">{{ $entry->do_last_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Detention</div><div class="value">{{ $entry->detention_terms ?: $entry->detention_start_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Released</div><div class="value">{{ $entry->released_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Pull Out</div><div class="value">{{ $entry->pull_out_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Delivery</div><div class="value">{{ $entry->delivery_date?->format('M d, Y') ?: '-' }}</div></div>
            <div class="detail"><div class="label">Trucking</div><div class="value">{{ $entry->truckingProvider?->name ?: '-' }}</div></div>
        </div>
    </div>
</div>

@if(auth()->user()->canPermission('budgets.view') || auth()->user()->canPermission('expenses.view'))
    <div class="grid grid-2" style="margin-top:16px">
        @if(auth()->user()->canPermission('budgets.view'))
            <div class="card">
                <h3 class="section-title">Releasing Budgets</h3>
                <table class="table">
                    <thead><tr><th>Budget</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($entry->budgets as $budget)
                        <tr>
                            <td><a href="{{ route('budgets.show', $budget) }}"><strong>{{ $budget->budget_no }}</strong></a></td>
                            <td class="money">&#8369;{{ number_format($budget->total_budget, 2) }}</td>
                            <td>{{ $budget->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">No budgets yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
        @if(auth()->user()->canPermission('expenses.view'))
            <div class="card">
                <h3 class="section-title">Actual Expenses</h3>
                <table class="table">
                    <thead><tr><th>Charge</th><th>Date</th><th>Amount</th></tr></thead>
                    <tbody>
                    @forelse($entry->expenses as $expense)
                        <tr>
                            <td>{{ $expense->chargeType?->name }}</td>
                            <td>{{ $expense->expense_date?->format('M d') }}</td>
                            <td class="money">&#8369;{{ number_format($expense->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">No expenses yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif

@if($entry->annotation)
    <div class="card" style="margin-top:16px">
        <h3 class="section-title">Annotations</h3><div style="white-space:pre-line">{{ $entry->annotation }}</div>
    </div>
@endif
@endsection
