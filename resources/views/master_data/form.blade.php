@extends('layouts.app')

@section('title', ($item->exists ? 'Edit ' : 'New ').Str::singular($cfg['label']))
@section('page-label', 'Administration')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $item->exists ? 'Edit' : 'New' }} {{ Str::singular($cfg['label']) }}</h1>
            <p>{{ $cfg['description'] ?? 'Maintain the value used across operations and reports.' }}</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('master.index', $type) }}">Cancel</a>
    </div>

    <form class="card" method="post" action="{{ $item->exists ? route('master.update', [$type, $item->id]) : route('master.store', $type) }}">
        @csrf
        @if($item->exists)@method('PUT')@endif

        @if($item->is_system ?? false)
            <div class="alert alert-info">This is a required system option. Its code and scope are locked, but its label, color, and display order can be updated.</div>
        @endif

        <div class="form-grid">
            @foreach($cfg['fields'] as $field)
                @php($fieldType = $cfg['field_types'][$field] ?? (in_array($field, ['address', 'notes'], true) ? 'textarea' : 'text'))
                @php($locked = ($item->is_system ?? false) && in_array($field, ['code', 'scope'], true))
                <div class="field {{ $fieldType === 'textarea' ? 'full' : '' }}">
                    <label for="master-{{ $field }}">{{ Str::headline($field) }} {{ in_array($field, $cfg['required'], true) ? '*' : '' }}</label>
                    @if($fieldType === 'textarea')
                        <textarea id="master-{{ $field }}" name="{{ $field }}">{{ old($field, $item->$field) }}</textarea>
                    @elseif($fieldType === 'select')
                        <select id="master-{{ $field }}" name="{{ $field }}" @disabled($locked) required>
                            @foreach($cfg['options'][$field] as $value => $label)
                                <option value="{{ $value }}" @selected(old($field, $item->$field) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($locked)<input type="hidden" name="{{ $field }}" value="{{ $item->$field }}">@endif
                    @else
                        <input id="master-{{ $field }}" type="{{ $fieldType }}" name="{{ $field }}" value="{{ old($field, $item->$field) }}"
                               @if($fieldType === 'number') min="0" step="1" @endif @readonly($locked)
                               @required(in_array($field, $cfg['required'], true))>
                    @endif
                    @error($field)<div class="error">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>

        @if($item->exists && Schema::hasColumn($item->getTable(), 'is_active') && !($item->is_system ?? false))
            <div class="hr"></div>
            <label class="check master-active-toggle">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))>
                <span><strong>Active</strong><span class="small muted">Available in operational forms and filters.</span></span>
            </label>
        @endif

        <div class="hr"></div>
        <button class="btn btn-primary" type="submit">Save Record</button>
    </form>
@endsection
