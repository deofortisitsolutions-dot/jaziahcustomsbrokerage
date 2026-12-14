@extends('layouts.app')

@section('title', $shipment->bl_no ?: 'Shipment')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $shipment->bl_no ?: 'Shipment '.$shipment->id }}</h1>
            <p>{{ $shipment->consignee?->name }} &middot; {{ $shipment->shippingLine?->name }}</p>
        </div>
        <div class="actions">
            @if(auth()->user()->canPermission('customs.*'))
                <a class="btn btn-primary" href="{{ route('customs-entries.create', ['shipment_id' => $shipment->id]) }}">+ Customs Entry</a>
            @endif
            @if(auth()->user()->canPermission('shipments.*'))
                <a class="btn btn-secondary" href="{{ route('shipments.edit', $shipment) }}">Edit Shipment</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="detail-grid">
            <div class="detail">
                <div class="label">Consignee</div>
                <div class="value">{{ $shipment->consignee?->name ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Consignor / Shipper</div>
                <div class="value">{{ $shipment->consignor?->name ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Shipping Line</div>
                <div class="value">{{ $shipment->shippingLine?->name ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Port</div>
                <div class="value">{{ $shipment->destinationPort?->code ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Vessel / Voyage</div>
                <div class="value">{{ trim(($shipment->vessel ?? '').' '.($shipment->voyage_no ?? '')) ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">ETA</div>
                <div class="value">{{ $shipment->eta?->format('M d, Y') ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Delivery Location</div>
                <div class="value">{{ $shipment->delivery_location ?: '--' }}</div>
            </div>
            <div class="detail">
                <div class="label">Status</div>
                <div class="value"><span class="badge badge-info">{{ $shipment->shipment_status }}</span></div>
            </div>
            <div class="detail" style="grid-column: 1 / -1">
                <div class="label">Commodity</div>
                <div class="value">{{ $shipment->commodity ?: '--' }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top: 16px">
        <div class="card">
            <h3 class="section-title">Customs Entries</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Entry</th><th>Selectivity</th><th>Stage</th><th>Containers</th></tr>
                    </thead>
                    <tbody>
                        @forelse($shipment->entries as $entry)
                            <tr>
                                <td><a href="{{ route('customs-entries.show', $entry) }}"><strong>{{ $entry->display_entry }}</strong></a></td>
                                <td>{{ $entry->selectivity }}</td>
                                <td><span class="badge badge-info">{{ $entry->current_stage }}</span></td>
                                <td>{{ $entry->containers->pluck('container_no')->join(', ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">No customs entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->canPermission('billings.view'))
            <div class="card">
                <h3 class="section-title">Billing</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Invoice</th><th>Amount</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($shipment->billings as $billing)
                                <tr>
                                    <td><a href="{{ route('billings.show', $billing) }}">{{ $billing->invoice_no ?: '#'.$billing->id }}</a></td>
                                    <td class="money">&#8369;{{ number_format($billing->amount, 2) }}</td>
                                    <td><span class="badge {{ $billing->status === 'PAID' ? 'badge-success' : 'badge-warning' }}">{{ $billing->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="empty">No billing records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
