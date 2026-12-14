@extends('layouts.app')
@section('title', 'Website Inquiries')
@section('page-label', 'Website Inquiries')
@section('content')
<div class="page-head">
    <div><h1>Website Inquiries</h1><p>Requests received from the public Jaziah contact form.</p></div>
</div>
<div class="card">
    <form class="filters">
        <div class="field search"><label>Search</label><input name="q" value="{{ request('q') }}" placeholder="Name, email, or subject"></div>
        <div class="field"><label>Status</label><select name="status"><option value="">All</option>@foreach(['NEW','IN PROGRESS','RESOLVED'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></div>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Received</th><th>Contact</th><th>Inquiry</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($inquiries as $inquiry)
                <tr>
                    <td>{{ $inquiry->created_at?->format('M d, Y H:i') }}</td>
                    <td><strong>{{ $inquiry->name }}</strong><div class="small">{{ $inquiry->email }}</div><div class="small muted">{{ $inquiry->phone ?: '-' }}</div></td>
                    <td><strong>{{ $inquiry->subject }}</strong><div class="small">{{ $inquiry->message }}</div></td>
                    <td><span class="badge {{ $inquiry->status==='RESOLVED'?'badge-success':($inquiry->status==='NEW'?'badge-warning':'badge-info') }}">{{ $inquiry->status }}</span>@if($inquiry->handler)<div class="small muted">{{ $inquiry->handler->name }}</div>@endif</td>
                    <td>
                        <form method="post" action="{{ route('inquiries.update', $inquiry) }}">@csrf @method('PATCH')
                            <div class="actions"><select name="status">@foreach(['NEW','IN PROGRESS','RESOLVED'] as $status)<option @selected($inquiry->status===$status)>{{ $status }}</option>@endforeach</select><button class="btn btn-sm btn-secondary">Save</button></div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No website inquiries.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $inquiries->links() }}
</div>
@endsection
