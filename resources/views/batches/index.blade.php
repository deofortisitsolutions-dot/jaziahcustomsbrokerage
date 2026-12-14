@extends('layouts.app')

@section('title', 'Releasing Batches')
@section('page-label', 'Releasing Batches')

@section('content')
    <div class="page-head">
        <div>
            <h1>Weekly Releasing Batches</h1>
            <p>Weekly entry groups and their releasing budgets.</p>
        </div>
        @if(auth()->user()->canPermission('batches.*'))
            <a class="btn btn-primary" href="{{ route('releasing-batches.create') }}">New Batch</a>
        @endif
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Period</th>
                        <th>Entries</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        <tr>
                            <td><a href="{{ route('releasing-batches.show', $batch) }}"><strong>{{ $batch->batch_code }}</strong></a></td>
                            <td>{{ $batch->date_from?->format('M d, Y') }} &ndash; {{ $batch->date_to?->format('M d, Y') }}</td>
                            <td>{{ $batch->entries_count }}</td>
                            <td><span class="badge {{ $batch->status === 'CLOSED' ? 'badge-gray' : 'badge-info' }}">{{ $batch->status }}</span></td>
                            <td class="right"><a class="btn btn-sm btn-secondary" href="{{ route('releasing-batches.show', $batch) }}">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No batches.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $batches->links() }}
    </div>
@endsection
