@extends('layouts.app')
@section('title',$rate->exists?'Edit Rate':'New Rate')
@section('content')
<div class="page-head">
    <div><h1>{{ $rate->exists?'Edit Rate':'New Effective Rate' }}</h1><p>Historical budget lines retain the original rate snapshot.</p></div>
    <a class="btn btn-secondary" href="{{ route('rates.index') }}">Cancel</a>
</div>
<form class="card" method="post" action="{{ $rate->exists?route('rates.update',$rate):route('rates.store') }}">
    @csrf @if($rate->exists)@method('PUT')@endif
    <div class="form-grid">
        <div class="field"><label>Charge Type *</label><select name="charge_type_id" required>@foreach($charges as $charge)<option value="{{ $charge->id }}" @selected(old('charge_type_id',$rate->charge_type_id)==$charge->id)>{{ $charge->name }}</option>@endforeach</select></div>
        <div class="field"><label>Port</label><select name="port_id"><option value="">ANY</option>@foreach($ports as $port)<option value="{{ $port->id }}" @selected(old('port_id',$rate->port_id)==$port->id)>{{ $port->code }}</option>@endforeach</select></div>
        <div class="field"><label>Container Size</label><select name="container_size"><option value="">ANY</option>@foreach(config('shipment.container_sizes') as $size)<option @selected(old('container_size',$rate->container_size)===$size)>{{ $size }}</option>@endforeach</select></div>
        <div class="field"><label>Selectivity</label><select name="selectivity"><option value="">ANY</option>@foreach($selectivities as $selectivity)<option value="{{ $selectivity->code }}" @selected(old('selectivity',$rate->selectivity)===$selectivity->code)>{{ $selectivity->name }}</option>@endforeach</select></div>
        <div class="field"><label>Unit *</label><select name="unit">@foreach(['FIXED','PER ENTRY','PER CONTAINER','PER DAY','PER CBM','PER RT','PER PACKAGE'] as $unit)<option @selected(old('unit',$rate->unit)===$unit)>{{ $unit }}</option>@endforeach</select></div>
        <div class="field"><label>Amount *</label><input name="amount" type="number" step="0.0001" min="0" value="{{ old('amount',$rate->amount) }}" required></div>
        <div class="field"><label>VAT Rate %</label><input name="vat_rate" type="number" step="0.0001" min="0" max="100" value="{{ old('vat_rate',$rate->vat_rate?:0) }}"></div>
        <div class="field"><label>Cargo Type</label><input name="cargo_type" value="{{ old('cargo_type',$rate->cargo_type) }}"></div>
        <div class="field"><label>Effective From *</label><input name="effective_from" type="date" value="{{ old('effective_from',$rate->effective_from?->format('Y-m-d')) }}" required></div>
        <div class="field"><label>Effective To</label><input name="effective_to" type="date" value="{{ old('effective_to',$rate->effective_to?->format('Y-m-d')) }}"></div>
        <div class="field"><label><input type="checkbox" name="vat_inclusive" value="1" @checked(old('vat_inclusive',$rate->vat_inclusive??true))> VAT inclusive</label></div>
        <div class="field"><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$rate->is_active??true))> Active</label></div>
        <div class="field full"><label>Notes</label><textarea name="notes">{{ old('notes',$rate->notes) }}</textarea></div>
    </div>
    <div class="hr"></div><button class="btn btn-primary">Save Rate</button>
</form>
@endsection
