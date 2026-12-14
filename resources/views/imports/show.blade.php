@extends('layouts.app')
@section('title','Import Analysis')
@section('content')
<div class="page-head">
    <div><h1>Import Analysis</h1><p>{{ $import->original_name }} · {{ $import->profile }} · {{ $import->status }}</p></div>
    <a class="btn btn-secondary" href="{{ route('imports.index') }}">Back</a>
</div>
<div class="grid grid-4">
    <div class="card kpi"><div class="label">Detected</div><div class="value">{{ $import->rows_detected }}</div></div>
    <div class="card kpi"><div class="label">Valid</div><div class="value success-text">{{ $import->rows_valid }}</div></div>
    <div class="card kpi"><div class="label">Warning Rows</div><div class="value warning-text">{{ $import->rows_warning }}</div></div>
    <div class="card kpi"><div class="label">Error Rows</div><div class="value danger-text">{{ $import->rows_error }}</div></div>
</div>
@php($analysis=$import->analysis??[])
@if(!empty($analysis['sample']))
<div class="card" style="margin-top:16px">
    <h3 class="section-title">Row Preview</h3>
    <div class="table-wrap"><table class="table">
        <thead><tr>@foreach(array_keys($analysis['sample'][0]) as $field)<th>{{ Str::headline($field) }}</th>@endforeach</tr></thead>
        <tbody>@foreach($analysis['sample'] as $row)<tr>@foreach(array_keys($analysis['sample'][0]) as $field)<td>{{ is_array($row[$field] ?? null) ? json_encode($row[$field], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ($row[$field] ?? '') }}</td>@endforeach</tr>@endforeach</tbody>
    </table></div>
</div>
@endif
<div class="grid grid-2" style="margin-top:16px">
    <div class="card"><h3 class="section-title">Warnings</h3><table class="table"><thead><tr><th>Row</th><th>Field</th><th>Message</th></tr></thead><tbody>@forelse($analysis['warnings']??[] as $warning)<tr><td>{{ $warning['row']??'' }}</td><td>{{ $warning['field']??'' }}</td><td>{{ $warning['message']??'' }}</td></tr>@empty<tr><td colspan="3" class="empty">No warnings.</td></tr>@endforelse</tbody></table></div>
    <div class="card"><h3 class="section-title">Errors</h3><table class="table"><thead><tr><th>Row</th><th>Field</th><th>Message</th></tr></thead><tbody>@forelse($analysis['errors']??[] as $error)<tr><td>{{ $error['row']??'' }}</td><td>{{ $error['field']??'' }}</td><td>{{ $error['message']??'' }}</td></tr>@empty<tr><td colspan="3" class="empty">No analysis errors.</td></tr>@endforelse</tbody></table></div>
</div>
@if($import->status==='VALIDATED')
<div class="card" style="margin-top:16px">
    <h3 class="section-title">Commit Import</h3>
    <form method="post" action="{{ route('imports.commit',$import) }}">@csrf<button class="btn btn-primary" data-confirm="Commit this validated workbook into the live database?">Commit Validated Data</button></form>
</div>
@endif
@if($import->error_report)
<div class="card" style="margin-top:16px"><h3 class="section-title">Commit Error Report</h3><pre style="white-space:pre-wrap">{{ json_encode($import->error_report,JSON_PRETTY_PRINT) }}</pre></div>
@endif
@endsection
