@extends('layouts.app')

@section('title', $cfg['label'])
@section('page-label', 'Administration')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $cfg['label'] }}</h1>
            <p>{{ $cfg['description'] ?? 'Controlled master data prevents spelling variants and inconsistent reporting.' }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('master.create', $type) }}">Add {{ Str::singular($cfg['label']) }}</a>
    </div>

    <nav class="master-tabs" aria-label="Master data sections">
        @foreach(config('master_data') as $key => $section)
            <a href="{{ route('master.index', $key) }}" @class(['active' => $key === $type])>{{ $section['label'] }}</a>
        @endforeach
    </nav>

    @error('record')<div class="alert alert-danger">{{ $message }}</div>@enderror

    <div class="card data-table-card">
        <form class="master-table-controls" method="get" action="{{ route('master.index', $type) }}">
            <div class="field master-table-search">
                <label for="master-search">Search records</label>
                <input id="master-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($cfg['label']) }}">
            </div>
            @if($hasActive)
                <div class="field">
                    <label for="master-state">State</label>
                    <select id="master-state" name="state">
                        <option value="">All states</option>
                        <option value="active" @selected(request('state') === 'active')>Active</option>
                        <option value="inactive" @selected(request('state') === 'inactive')>Inactive</option>
                    </select>
                </div>
            @endif
            <div class="field master-page-size">
                <label for="master-page-size">Rows</label>
                <select id="master-page-size" name="per_page">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($items->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">
            <button class="btn btn-secondary" type="submit">Apply</button>
            @if(request()->hasAny(['q', 'state', 'per_page', 'sort', 'direction']))
                <a class="btn btn-secondary" href="{{ route('master.index', $type) }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table data-table">
                <thead>
                    <tr>
                        @foreach($cfg['fields'] as $field)
                            @php($nextDirection = $sort === $field && $direction === 'asc' ? 'desc' : 'asc')
                            <th>
                                <a class="data-table-sort" href="{{ request()->fullUrlWithQuery(['sort' => $field, 'direction' => $nextDirection, 'page' => null]) }}">
                                    <span>{{ Str::headline($field) }}</span>
                                    <span class="sort-indicator" aria-hidden="true">{{ $sort === $field ? ($direction === 'asc' ? '▲' : '▼') : '↕' }}</span>
                                </a>
                            </th>
                        @endforeach
                        @if($hasActive)
                            @php($nextStateDirection = $sort === 'is_active' && $direction === 'asc' ? 'desc' : 'asc')
                            <th>
                                <a class="data-table-sort" href="{{ request()->fullUrlWithQuery(['sort' => 'is_active', 'direction' => $nextStateDirection, 'page' => null]) }}">
                                    <span>State</span>
                                    <span class="sort-indicator" aria-hidden="true">{{ $sort === 'is_active' ? ($direction === 'asc' ? '▲' : '▼') : '↕' }}</span>
                                </a>
                            </th>
                        @endif
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            @foreach($cfg['fields'] as $field)
                                <td>
                                    @if($field === 'color')
                                        <span class="master-color"><i style="--master-color: {{ $item->$field }}"></i><span class="mono">{{ $item->$field }}</span></span>
                                    @else
                                        {{ Str::limit($item->$field, 80) }}
                                    @endif
                                </td>
                            @endforeach
                            @if($hasActive)
                                <td><span class="badge {{ $item->is_active ? 'badge-success' : 'badge-gray' }}">{{ $item->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
                            @endif
                            <td class="table-actions">
                                <a class="btn btn-sm btn-secondary" href="{{ route('master.edit', [$type, $item->id]) }}">Edit</a>
                                @if(!($item->is_system ?? false) && ($item->is_active ?? false))
                                    <form method="post" action="{{ route('master.destroy', [$type, $item->id]) }}" onsubmit="return confirm('Deactivate this record?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger" type="submit">Deactivate</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($cfg['fields']) + ($hasActive ? 2 : 1) }}" class="empty">No records match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="data-table-footer">
            <p>
                @if($items->total())
                    Showing {{ number_format($items->firstItem()) }} to {{ number_format($items->lastItem()) }} of {{ number_format($items->total()) }} records
                @else
                    0 records
                @endif
            </p>
            {{ $items->onEachSide(1)->links() }}
        </div>
    </div>
@endsection
