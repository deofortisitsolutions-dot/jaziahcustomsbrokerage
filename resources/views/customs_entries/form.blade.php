@extends('layouts.app')

@section('title', $entry->exists ? 'Edit Customs Entry' : 'New Customs Entry')
@section('page-label', 'Customs Entry Management')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $entry->exists ? 'Edit Customs Entry' : 'New Customs Entry' }}</h1>
            <p>Supports split entries and many-to-many container links.</p>
        </div>
        <a class="btn btn-secondary" href="{{ $entry->exists ? route('customs-entries.show', $entry) : route('customs-entries.index') }}">Cancel</a>
    </div>

    <form class="card" method="post" action="{{ $entry->exists ? route('customs-entries.update', $entry) : route('customs-entries.store') }}">
        @csrf
        @if($entry->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="shipment-id">Shipment / B-L *</label>
                <select id="shipment-id" name="shipment_id" required>
                    <option value="">Select shipment</option>
                    @foreach($shipments as $shipment)
                        <option value="{{ $shipment->id }}" @selected((string) old('shipment_id', $entry->shipment_id) === (string) $shipment->id)>
                            {{ $shipment->bl_no ?: 'No B/L' }} - {{ $shipment->consignee?->name }}
                        </option>
                    @endforeach
                </select>
                @error('shipment_id')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="entry-no">Entry No. *</label>
                <input id="entry-no" name="entry_no" value="{{ old('entry_no', $entry->entry_no) }}" required>
                @error('entry_no')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="split-label">Split Label</label>
                <input id="split-label" name="split_label" value="{{ old('split_label', $entry->split_label) }}" placeholder="e.g. SPLIT A">
            </div>
            <div class="field">
                <label for="cargo-quantity">Cargo Quantity / CBM</label>
                <input id="cargo-quantity" type="number" step="0.001" min="0" name="cargo_quantity" value="{{ old('cargo_quantity', $entry->cargo_quantity) }}">
            </div>
            <div class="field">
                <label for="quantity-unit">Quantity Unit</label>
                <select id="quantity-unit" name="cargo_quantity_unit">
                    <option value="">-</option>
                    @foreach(['CONTAINER', 'PACKAGE', 'CBM', 'RT'] as $unit)
                        <option @selected(old('cargo_quantity_unit', $entry->cargo_quantity_unit) === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date-filed">Date Filed</label>
                <input id="date-filed" type="date" name="date_filed" value="{{ old('date_filed', $entry->date_filed?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="entry-port">Port</label>
                <select id="entry-port" name="port_id">
                    <option value="">-</option>
                    @foreach($ports as $port)
                        <option value="{{ $port->id }}" @selected((string) old('port_id', $entry->port_id) === (string) $port->id)>{{ $port->code }} - {{ $port->name }}</option>
                    @endforeach
                </select>
            </div>
            <fieldset class="field selectivity-field">
                <legend>Selectivity</legend>
                @php($selectedSelectivity = old('selectivity', $entry->selectivity))
                <div class="selectivity-options">
                    <label class="selectivity-choice selectivity-choice-none">
                        <input type="radio" name="selectivity" value="" @checked(!$selectedSelectivity)>
                        <span class="selectivity-choice-body">
                            <span class="selectivity-swatch"></span>
                            <span>Not set</span>
                        </span>
                    </label>
                    @foreach($selectivities as $selectivity)
                        <label class="selectivity-choice selectivity-choice-{{ strtolower($selectivity->code) }}">
                            <input type="radio" name="selectivity" value="{{ $selectivity->code }}" @checked($selectedSelectivity === $selectivity->code)>
                            <span class="selectivity-choice-body">
                                <span class="selectivity-swatch" style="--selectivity-color: {{ $selectivity->color }}"></span>
                                <span>{{ $selectivity->name }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('selectivity')<div class="error">{{ $message }}</div>@enderror
            </fieldset>
            <div class="field">
                <label for="entry-status">Status *</label>
                <select id="entry-status" name="status" required>
                    <option>{{ $entry->status ?: 'ON PROCESS' }}</option>
                </select>
            </div>
            <div class="field">
                <label for="current-stage">Current Stage *</label>
                <select id="current-stage" name="current_stage" required>
                    <option>{{ $entry->current_stage ?: 'FILED' }}</option>
                </select>
            </div>
            <div class="field">
                <label for="storage-last-date">Storage Last Date</label>
                <input id="storage-last-date" type="date" name="storage_last_date" value="{{ old('storage_last_date', $entry->storage_last_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="extended-storage-date">Extended Storage Date</label>
                <input id="extended-storage-date" type="date" name="extended_storage_date" value="{{ old('extended_storage_date', $entry->extended_storage_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="do-last-date">DO Last Date</label>
                <input id="do-last-date" type="date" name="do_last_date" value="{{ old('do_last_date', $entry->do_last_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="detention-start-date">Detention Start</label>
                <input id="detention-start-date" type="date" name="detention_start_date" value="{{ old('detention_start_date', $entry->detention_start_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="detention-terms">Detention Terms</label>
                <input id="detention-terms" name="detention_terms" value="{{ old('detention_terms', $entry->detention_terms) }}">
            </div>
            <div class="field">
                <label for="trucking-provider">Trucking Provider</label>
                <select id="trucking-provider" name="trucking_provider_id">
                    <option value="">-</option>
                    @foreach($truckers as $trucker)
                        <option value="{{ $trucker->id }}" @selected((string) old('trucking_provider_id', $entry->trucking_provider_id) === (string) $trucker->id)>{{ $trucker->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="released-date">Released Date</label>
                <input id="released-date" type="date" name="released_date" value="{{ old('released_date', $entry->released_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="pull-out-date">Pull Out Date</label>
                <input id="pull-out-date" type="date" name="pull_out_date" value="{{ old('pull_out_date', $entry->pull_out_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="delivery-date">Delivery Date</label>
                <input id="delivery-date" type="date" name="delivery_date" value="{{ old('delivery_date', $entry->delivery_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="portal-status">Portal Status</label>
                <input id="portal-status" name="portal_status" value="{{ old('portal_status', $entry->portal_status) }}">
            </div>
            <div class="field">
                <label for="folder-location">Folder Location</label>
                <input id="folder-location" name="folder_location" value="{{ old('folder_location', $entry->folder_location) }}">
            </div>
            <div class="field">
                <label for="examiner-id">Examiner</label>
                <select id="examiner-id" name="examiner_id">
                    <option value="">-</option>
                    @foreach($examiners as $examiner)
                        <option value="{{ $examiner->id }}" @selected((string) old('examiner_id', $entry->examiner_id) === (string) $examiner->id)>{{ $examiner->code }} - {{ $examiner->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="appraiser-id">Appraiser</label>
                <select id="appraiser-id" name="appraiser_id">
                    <option value="">-</option>
                    @foreach($appraisers as $appraiser)
                        <option value="{{ $appraiser->id }}" @selected((string) old('appraiser_id', $entry->appraiser_id) === (string) $appraiser->id)>{{ $appraiser->code }} - {{ $appraiser->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field full">
                <label for="container-ids">Linked Containers</label>
                @php($selectedContainers = old('container_ids', $entry->exists ? $entry->containers()->pluck('containers.id')->all() : []))
                <select id="container-ids" name="container_ids[]" multiple size="8">
                    @foreach($containers as $container)
                        <option value="{{ $container->id }}" @selected(in_array($container->id, $selectedContainers))>{{ $container->container_no }} - {{ $container->size }}</option>
                    @endforeach
                </select>
                <div class="small muted">The same physical container may be linked to multiple entries for split-entry cases.</div>
            </div>
            <div class="field full">
                <label for="annotation">Annotations</label>
                <textarea id="annotation" name="annotation">{{ old('annotation', $entry->annotation) }}</textarea>
            </div>
            <div class="field full">
                <label for="requirements">Requirements</label>
                <textarea id="requirements" name="requirements">{{ old('requirements', $entry->requirements) }}</textarea>
            </div>
        </div>
        <div class="hr"></div>
        <button class="btn btn-primary" type="submit">Save Customs Entry</button>
    </form>
@endsection
