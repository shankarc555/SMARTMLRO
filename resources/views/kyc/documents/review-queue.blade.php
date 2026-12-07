@extends('layouts.app')

@section('title', 'KYC document review queue | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>KYC document review</h1><p class="text-muted mb-0">Pending private documents for customers in the active organization.</p></div>
    <a class="btn btn-light border" href="{{ route('dashboard') }}">Dashboard</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card">
    <div class="list-group list-group-flush">
        @forelse($documents as $document)
            <article class="list-group-item p-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <strong>{{ $document->original_filename }}</strong>
                        <div class="small text-muted">{{ $document->customer?->legal_name ?? 'Customer unavailable' }} · {{ $document->customer?->customer_reference }} · {{ ucfirst(str_replace('_',' ',$document->document_category)) }}</div>
                        <div class="small text-muted">Uploaded by {{ $document->uploader?->name ?? 'Former user' }} · {{ $document->created_at?->format('d M Y H:i') }} · {{ number_format($document->file_size / 1024, 1) }} KB · Encrypted at rest: {{ (int) $document->encryption_version === 1 ? 'Yes' : 'Legacy private file' }}</div>
                    </div>
                    @if($document->customer)<a class="btn btn-sm btn-outline-secondary" href="{{ route('kyc.customers.documents.index', $document->customer->id) }}">Open customer documents</a>@endif
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('kyc.documents.download', $document->id) }}">Download securely for review</a>
                    <form method="POST" action="{{ route('kyc.documents.verify', $document->id) }}">@csrf @method('PATCH')<input type="hidden" name="verification_status" value="verified"><input type="hidden" name="verification_notes" value=""><button class="btn btn-sm btn-success">Mark verified</button></form>
                </div>
                <form method="POST" action="{{ route('kyc.documents.verify', $document->id) }}" class="row g-2 mt-1">@csrf @method('PATCH')<input type="hidden" name="verification_status" value="rejected"><div class="col-md-9"><label class="visually-hidden" for="rejection_{{ $document->id }}">Rejection reason</label><input class="form-control form-control-sm" id="rejection_{{ $document->id }}" name="verification_notes" maxlength="5000" placeholder="Reason for rejection" required></div><div class="col-md-3"><button class="btn btn-sm btn-outline-danger">Reject document</button></div></form>
            </article>
        @empty
            <div class="list-group-item"><div class="empty-state"><x-illustration name="verification" size="96"/><span>No active documents are awaiting verification.</span></div></div>
        @endforelse
    </div>
    @if($documents->hasPages())<div class="card-body">{{ $documents->links() }}</div>@endif
</div>
@endsection
