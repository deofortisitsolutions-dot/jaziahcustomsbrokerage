@extends('layouts.app')

@section('title', $batch->batch_code)
@section('page-label', 'Releasing Batches')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $batch->batch_code }}</h1>
            <p>{{ $batch->date_from?->format('F d, Y') }} &ndash; {{ $batch->date_to?->format('F d, Y') }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('releasing-batches.index') }}">Back to Batches</a>
            @if(auth()->user()->canPermission('batches.*'))
                <a class="btn btn-secondary" href="{{ route('releasing-batches.edit', $batch) }}">Edit Batch</a>
            @endif
        </div>
    </div>

    <div class="batch-summary-grid">
        <div class="batch-stat">
            <div class="label">Entries</div>
            <div class="value">{{ $batch->entries->count() }}</div>
        </div>
        <div class="batch-stat">
            <div class="label">Budgets</div>
            <div class="value">{{ $batch->budgets->count() }}</div>
        </div>
        <div class="batch-stat">
            <div class="label">Total Budget</div>
            <div class="value money">&#8369;{{ number_format($batch->budgets->sum('total_budget'), 2) }}</div>
        </div>
        <div class="batch-stat">
            <div class="label">Status</div>
            <div class="value"><span class="badge {{ $batch->status === 'CLOSED' ? 'badge-gray' : 'badge-info' }}">{{ $batch->status }}</span></div>
        </div>
    </div>

    <div class="batch-workspace">
        <section class="card batch-entries-card">
            <div class="section-heading">
                <h2 class="section-title">Batch Entries</h2>
                <span class="small muted">{{ $batch->entries->count() }} assigned</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Entry</th>
                            <th>Consignee</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batch->entries as $entry)
                            <tr>
                                <td><a href="{{ route('customs-entries.show', $entry) }}"><strong>{{ $entry->display_entry }}</strong></a></td>
                                <td>{{ $entry->shipment?->consignee?->name ?: '-' }}</td>
                                <td><span class="badge badge-info">{{ $entry->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No entries attached.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if(auth()->user()->canPermission('batches.*'))
            <section class="card batch-assignment-card">
                <div class="section-heading">
                    <h2 class="section-title">Manage Entries</h2>
                    <span class="small muted" data-selected-count>{{ count($selectedEntryIds) }} selected</span>
                </div>
                <form method="post" action="{{ route('releasing-batches.entries', $batch) }}">
                    @csrf
                    <div class="field batch-entry-search">
                        <label for="entry-search">Search entries</label>
                        <input id="entry-search" type="search" placeholder="Entry number or consignee" autocomplete="off" data-entry-filter>
                    </div>
                    <div class="batch-entry-options" data-entry-options>
                        @forelse($available as $entry)
                            @php($isSelected = in_array($entry->id, $selectedEntryIds, true))
                            <label class="check batch-entry-option {{ $isSelected ? 'is-selected' : '' }}"
                                data-entry-option
                                data-search="{{ Str::lower($entry->display_entry.' '.$entry->shipment?->consignee?->name) }}">
                                <input type="checkbox" name="entry_ids[]" value="{{ $entry->id }}" @checked($isSelected)>
                                <span>
                                    <strong>{{ $entry->display_entry }}</strong>
                                    <span class="small muted">{{ $entry->shipment?->consignee?->name ?: 'No consignee' }}</span>
                                </span>
                            </label>
                        @empty
                            <div class="empty">No eligible entries found.</div>
                        @endforelse
                        <div class="empty batch-entry-no-results" hidden data-entry-no-results>No matching entries.</div>
                    </div>
                    <div class="batch-assignment-actions">
                        <span class="small muted"><span data-visible-count>{{ $available->count() }}</span> entries shown</span>
                        <button class="btn btn-primary" type="submit">Save Batch Entries</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filter = document.querySelector('[data-entry-filter]');
            const options = [...document.querySelectorAll('[data-entry-option]')];
            const visibleCount = document.querySelector('[data-visible-count]');
            const selectedCount = document.querySelector('[data-selected-count]');
            const noResults = document.querySelector('[data-entry-no-results]');

            if (!filter) return;

            const updateCounts = () => {
                const selected = options.filter(option => option.querySelector('input').checked).length;
                selectedCount.textContent = `${selected} selected`;
                options.forEach(option => option.classList.toggle('is-selected', option.querySelector('input').checked));
            };

            filter.addEventListener('input', () => {
                const query = filter.value.trim().toLowerCase();
                let visible = 0;

                options.forEach(option => {
                    const matches = option.dataset.search.includes(query);
                    option.hidden = !matches;
                    if (matches) visible++;
                });

                visibleCount.textContent = visible;
                noResults.hidden = visible !== 0;
            });

            options.forEach(option => option.querySelector('input').addEventListener('change', updateCounts));
        });
    </script>
@endpush
