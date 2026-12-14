@extends('layouts.app')

@section('title', $batch->exists ? 'Edit Batch' : 'New Releasing Batch')
@section('page-label', 'Releasing Batches')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $batch->exists ? 'Edit Batch' : 'New Releasing Batch' }}</h1>
            @if($batch->exists)
                <p>{{ $batch->batch_code }}</p>
            @endif
        </div>
        <a class="btn btn-secondary" href="{{ $batch->exists ? route('releasing-batches.show', $batch) : route('releasing-batches.index') }}">Cancel</a>
    </div>

    <form class="card" method="post" action="{{ $batch->exists ? route('releasing-batches.update', $batch) : route('releasing-batches.store') }}">
        @csrf
        @if($batch->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="batch-code">Batch Code *</label>
                <input id="batch-code" name="batch_code" value="{{ old('batch_code', $batch->batch_code) }}" placeholder="RB-2026-0824" required>
                @error('batch_code')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="batch-status">Status</label>
                <select id="batch-status" name="status">
                    @foreach(\App\Models\ReleasingBatch::STATUSES as $status)
                        <option @selected(old('status', $batch->status ?: 'OPEN') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                @error('status')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="date-from">Date From *</label>
                <input id="date-from" type="date" name="date_from" value="{{ old('date_from', $batch->date_from?->format('Y-m-d')) }}" required>
                @error('date_from')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="date-to">Date To *</label>
                <input id="date-to" type="date" name="date_to" value="{{ old('date_to', $batch->date_to?->format('Y-m-d')) }}" required>
                @error('date_to')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field full">
                <label for="batch-notes">Notes</label>
                <textarea id="batch-notes" name="notes">{{ old('notes', $batch->notes) }}</textarea>
                @error('notes')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="hr"></div>
        <button class="btn btn-primary" type="submit">Save Batch</button>
    </form>
@endsection
