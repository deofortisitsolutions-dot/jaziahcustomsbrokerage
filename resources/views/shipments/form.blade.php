@extends('layouts.app')

@section('title', $shipment->exists ? 'Edit Shipment' : 'New Shipment')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $shipment->exists ? 'Edit Shipment' : 'New Shipment' }}</h1>
            <p>Create the B/L-level record once; customs entries and containers will link to it.</p>
        </div>
        <a class="btn btn-secondary" href="{{ $shipment->exists ? route('shipments.show', $shipment) : route('shipments.index') }}">Cancel</a>
    </div>

    <form class="card" method="post" action="{{ $shipment->exists ? route('shipments.update', $shipment) : route('shipments.store') }}">
        @csrf
        @if($shipment->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="shipment-bl-no">B/L Number</label>
                <input id="shipment-bl-no" name="bl_no" value="{{ old('bl_no', $shipment->bl_no) }}" placeholder="Stored as text">
            </div>
            <div class="field">
                <label for="shipment-status">Status *</label>
                <select id="shipment-status" name="shipment_status" required>
                    @foreach($shipmentStatuses as $status)
                        <option value="{{ $status->code }}" @selected(old('shipment_status', $shipment->shipment_status ?: 'ON PROCESS') === $status->code)>{{ $status->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="shipment-consignee">Consignee</label>
                <select id="shipment-consignee" name="consignee_id">
                    <option value="">--</option>
                    @foreach($consignees as $consignee)
                        <option value="{{ $consignee->id }}" @selected(old('consignee_id', $shipment->consignee_id) == $consignee->id)>{{ $consignee->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="shipment-consignor">Consignor / Shipper</label>
                <select id="shipment-consignor" name="consignor_id">
                    <option value="">--</option>
                    @foreach($consignors as $consignor)
                        <option value="{{ $consignor->id }}" @selected(old('consignor_id', $shipment->consignor_id) == $consignor->id)>{{ $consignor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="shipment-line">Shipping Line</label>
                <select id="shipment-line" name="shipping_line_id">
                    <option value="">--</option>
                    @foreach($lines as $line)
                        <option value="{{ $line->id }}" @selected(old('shipping_line_id', $shipment->shipping_line_id) == $line->id)>{{ $line->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="shipment-port">Destination Port</label>
                <select id="shipment-port" name="destination_port_id">
                    <option value="">--</option>
                    @foreach($ports as $port)
                        <option value="{{ $port->id }}" @selected(old('destination_port_id', $shipment->destination_port_id) == $port->id)>{{ $port->code }} - {{ $port->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="shipment-vessel">Vessel</label>
                <input id="shipment-vessel" name="vessel" value="{{ old('vessel', $shipment->vessel) }}">
            </div>
            <div class="field">
                <label for="shipment-voyage">Voyage No.</label>
                <input id="shipment-voyage" name="voyage_no" value="{{ old('voyage_no', $shipment->voyage_no) }}">
            </div>
            <div class="field">
                <label for="shipment-eta">ETA</label>
                <input id="shipment-eta" type="date" name="eta" value="{{ old('eta', $shipment->eta?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="shipment-arrival">Arrival Date</label>
                <input id="shipment-arrival" type="date" name="arrival_date" value="{{ old('arrival_date', $shipment->arrival_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="shipment-origin">Origin Port</label>
                <input id="shipment-origin" name="origin_port" value="{{ old('origin_port', $shipment->origin_port) }}">
            </div>
            <div class="field">
                <label for="shipment-delivery">Delivery Location</label>
                <input id="shipment-delivery" name="delivery_location" value="{{ old('delivery_location', $shipment->delivery_location) }}">
            </div>
            <div class="field full">
                <label for="shipment-commodity">Commodity / Item Description</label>
                <textarea id="shipment-commodity" name="commodity">{{ old('commodity', $shipment->commodity) }}</textarea>
            </div>
            <div class="field full">
                <label for="shipment-notes">Notes</label>
                <textarea id="shipment-notes" name="notes">{{ old('notes', $shipment->notes) }}</textarea>
            </div>
        </div>

        @if($shipment->exists && $shipment->entries->isNotEmpty())
            <div class="hr"></div>
            <section class="entry-selectivity-editor" aria-labelledby="entry-selectivity-heading">
                <div class="section-heading">
                    <h2 id="entry-selectivity-heading" class="section-title">Selectivity by Customs Entry</h2>
                </div>
                @foreach($shipment->entries as $entry)
                    @php($selectedSelectivity = old('entry_selectivity.'.$entry->id, $entry->selectivity))
                    <fieldset class="field selectivity-field entry-selectivity-row">
                        <legend>{{ $entry->display_entry }}</legend>
                        <div class="selectivity-options">
                            <label class="selectivity-choice selectivity-choice-none">
                                <input type="radio" name="entry_selectivity[{{ $entry->id }}]" value="" @checked(!$selectedSelectivity)>
                                <span class="selectivity-choice-body">
                                    <span class="selectivity-swatch"></span>
                                    <span>None</span>
                                </span>
                            </label>
                            @foreach($selectivities as $selectivity)
                                <label class="selectivity-choice selectivity-choice-{{ strtolower($selectivity->code) }}">
                                    <input type="radio" name="entry_selectivity[{{ $entry->id }}]" value="{{ $selectivity->code }}" @checked($selectedSelectivity === $selectivity->code)>
                                    <span class="selectivity-choice-body">
                                        <span class="selectivity-swatch" style="--selectivity-color: {{ $selectivity->color }}"></span>
                                        <span>{{ $selectivity->name }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('entry_selectivity.'.$entry->id)<div class="error">{{ $message }}</div>@enderror
                    </fieldset>
                @endforeach
            </section>
        @endif

        <div class="hr"></div>
        <button class="btn btn-primary">{{ $shipment->exists ? 'Save Changes' : 'Create Shipment' }}</button>
    </form>
@endsection
