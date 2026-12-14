@extends('layouts.app')

@section('title', 'Customs Entries')
@section('page-label', 'Customs Entry Management')

@section('content')
    <div class="page-head">
        <div>
            <h1>Customs Entry Management</h1>
            <p>BOC / E-Trade processing, deadlines, personnel, release and delivery monitoring.</p>
        </div>
        @if(auth()->user()->canPermission('customs.*'))
            <a class="btn btn-primary" href="{{ route('customs-entries.create') }}">New Entry</a>
        @endif
    </div>

    <div class="card">
        <form class="filters" method="get">
            <div class="field search">
                <label for="entry-search">Search</label>
                <input id="entry-search" name="q" value="{{ request('q') }}" placeholder="Entry or B/L">
            </div>
            <div class="field">
                <label for="entry-status">Status</label>
                <select id="entry-status" name="status">
                    <option value="">All</option>
                    @foreach($entryStatuses as $status)
                        <option value="{{ $status->code }}" @selected(request('status') === $status->code)>{{ $status->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="entry-selectivity">Selectivity</label>
                <select id="entry-selectivity" name="selectivity">
                    <option value="">All</option>
                    @foreach($selectivities as $selectivity)
                        <option value="{{ $selectivity->code }}" @selected(request('selectivity') === $selectivity->code)>{{ $selectivity->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="entry-port">Port</label>
                <select id="entry-port" name="port_id">
                    <option value="">All</option>
                    <option value="unassigned" @selected(request('port_id') === 'unassigned')>Unassigned</option>
                    @foreach($ports as $port)
                        <option value="{{ $port->id }}" @selected((string) request('port_id') === (string) $port->id)>{{ $port->code }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filter</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Entry</th>
                        <th>Consignee</th>
                        <th>B/L / Line</th>
                        <th>Port</th>
                        <th>Selectivity</th>
                        <th>Stage</th>
                        <th>Storage / DO</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>
                                <a href="{{ route('customs-entries.show', $entry) }}"><strong>{{ $entry->display_entry }}</strong></a>
                                <div class="small muted">{{ $entry->date_filed?->format('M d, Y') }}</div>
                            </td>
                            <td>{{ $entry->shipment?->consignee?->name }}</td>
                            <td class="small">
                                <span class="mono">{{ $entry->shipment?->bl_no }}</span><br>
                                {{ $entry->shipment?->shippingLine?->name }}
                            </td>
                            <td>{{ $entry->port?->code }}</td>
                            <td>@include('partials.selectivity-badge', ['selectivity' => $entry->selectivity])</td>
                            <td><span class="badge badge-info">{{ $entry->current_stage }}</span></td>
                            <td class="small">
                                Storage: {{ $entry->storage_last_date?->format('M d') ?: '-' }}<br>
                                DO: {{ $entry->do_last_date?->format('M d') ?: '-' }}
                            </td>
                            <td>
                                <span class="badge {{ $entry->status === 'RELEASED' ? 'badge-success' : ($entry->status === 'CLOSED' ? 'badge-gray' : 'badge-warning') }}">{{ $entry->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">No customs entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </div>
@endsection
