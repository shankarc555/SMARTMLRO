@extends('layouts.app')

@section('title', 'Customer import history | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Customer import history</h1><p class="text-muted mb-0">Organization-scoped import runs and their outcomes.</p></div>
    <a class="btn btn-primary" href="{{ route('kyc.customers.imports.create') }}">New import</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<section class="management-section p-0 overflow-hidden">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th class="ps-3">Import</th><th>Status</th><th>Rows</th><th>Created</th><th>Started by</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
        @forelse($imports as $import)
            <tr><td class="ps-3"><strong>Import #{{ $import->id }}</strong><div class="small text-muted">{{ strtoupper($import->file_type) }} file</div></td><td><span class="status-chip {{ $import->status==='completed'?'status-approved':(in_array($import->status,['ready','queued','processing'],true)?'status-in_review':'') }}">{{ ucfirst($import->status) }}</span></td><td class="small">@if(in_array($import->status,['queued','processing'],true)){{ ucfirst($import->status) }} · {{ number_format($import->total_rows) }} rows@else{{ number_format($import->imported_rows) }} created@if($import->failed_rows), {{ number_format($import->failed_rows) }} skipped@endif @endif</td><td class="small text-muted">{{ $import->created_at->format('d M Y, H:i') }}</td><td class="small">{{ $import->creator?->name ?? 'Former user' }}</td><td class="text-end pe-3">@if(in_array($import->status,['staged','ready','queued','processing','failed','completed'],true))<a class="btn btn-sm btn-light border" href="{{ route('kyc.customers.imports.show',$import->id) }}">View details</a>@else<span class="small text-muted">No action</span>@endif</td></tr>
        @empty
            <tr><td colspan="6"><div class="empty-state m-3"><x-illustration name="onboarding" size="96"/><span>No import history yet. Start an import to add customers in bulk.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if($imports->hasPages())<div class="p-3">{{ $imports->links() }}</div>@endif
</section>
@endsection
