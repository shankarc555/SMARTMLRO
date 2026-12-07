@extends('layouts.app')

@section('title', 'Customer Record | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE · {{ strtoupper($customer->customer_reference) }}</div><h1>{{ $customer->legal_name }}</h1><p class="text-muted mb-0">{{ ucfirst($customer->customer_type) }} customer · {{ $organization->name }}</p></div>
    <div class="d-flex flex-wrap gap-2"><a class="btn btn-light border" href="{{ route('kyc.customers.index') }}"><x-icon name="users" size="16"/> Customer registry</a>@if($canManageCustomer)<a class="btn btn-primary" href="{{ route('kyc.customers.edit', $customer->id) }}"><x-icon name="edit" size="16"/> Edit profile</a>@endif</div>
</div>
<div class="d-flex flex-wrap gap-2 mb-3"><span class="badge text-bg-light border">KYC · {{ ucfirst(str_replace('_', ' ', $customer->kyc_status)) }}</span><span class="badge text-bg-light border">Risk · {{ ucfirst($customer->risk_rating) }}</span></div>

@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card"><div class="card-body">
    <h2 class="h5 mb-3">Customer information</h2>
    <dl class="row mb-0"><dt class="col-sm-4 col-lg-3">Legal name</dt><dd class="col-sm-8 col-lg-9">{{ $customer->legal_name }}</dd>
        @if($customer->customer_type === 'individual')<dt class="col-sm-4 col-lg-3">Name parts, as recorded</dt><dd class="col-sm-8 col-lg-9">{{ collect([$customer->given_name, $customer->middle_name, $customer->family_name])->filter(fn ($part) => filled($part))->implode(' ') ?: 'Not recorded separately' }}</dd>@endif
        <dt class="col-sm-4 col-lg-3">Trading name</dt><dd class="col-sm-8 col-lg-9">{{ $customer->trading_name ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Email</dt><dd class="col-sm-8 col-lg-9">{{ $customer->email ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Phone</dt><dd class="col-sm-8 col-lg-9">{{ $customer->phone ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Nationality</dt><dd class="col-sm-8 col-lg-9">{{ $customer->nationality ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Country of incorporation</dt><dd class="col-sm-8 col-lg-9">{{ $customer->country_of_incorporation ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Date of birth</dt><dd class="col-sm-8 col-lg-9">{{ $customer->date_of_birth?->format('d M Y') ?: '—' }}</dd>
        <dt class="col-sm-4 col-lg-3">Incorporation date</dt><dd class="col-sm-8 col-lg-9">{{ $customer->incorporation_date?->format('d M Y') ?: '—' }}</dd>
    </dl>
</div></div>

<div class="card mt-4"><div class="card-body">
    <h2>Identity document details</h2>
    @if($canViewIdentity)
        <p>Document type: {{ $customer->id_document_type ?: '—' }}</p>
        <p>Document number: {{ $customer->id_number ? '••••••••' . substr($customer->id_number, -4) : '—' }}</p>
        <p>Expiry: {{ $customer->id_expiry_date?->format('d M Y') ?: '—' }}</p>
    @else
        <p class="text-muted mb-0">Identity details are restricted to authorized compliance roles.</p>
    @endif
</div></div>

@if($canManageDocuments)
    @include('kyc.documents._upload-form', ['customer' => $customer])
@elseif($canViewDocuments)
    <div class="card mt-4"><div class="card-body">
        <h2>KYC evidence</h2>
        <p>{{ $documentCount }} document record(s) are available to your role.</p>
        <a class="btn btn-outline-primary" href="{{ route('kyc.customers.documents.index', $customer->id) }}">View KYC documents</a>
    </div></div>
@endif

<div class="card mt-4 p-3">
    <h2 class="h5">Customer profile activity</h2>
    <p class="small text-muted">Changes are recorded without copying customer field values into the audit history.</p>
    @forelse($auditLogs as $event)
        <div class="border-top py-2"><strong>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</strong> · {{ $event->user?->name ?? 'System' }} · {{ $event->created_at?->format('d M Y H:i') }}
            @if(!empty($event->metadata['changed_fields']))<div class="small text-muted">Fields: {{ implode(', ', $event->metadata['changed_fields']) }}</div>@endif
        </div>
    @empty
        <p class="text-muted mb-0">No profile activity recorded yet.</p>
    @endforelse
</div>

<div class="card mt-4"><div class="card-body">
    <h2>Compliance status</h2>
    <p>KYC status: <strong>{{ ucfirst(str_replace('_', ' ', $customer->kyc_status)) }}</strong></p>
    <p>Risk rating: <strong>{{ ucfirst(str_replace('_', ' ', $customer->risk_rating)) }}</strong></p>
    <p>Next risk review: <strong>{{ $customer->next_review_due_at?->format('d M Y') ?? 'Not scheduled' }}</strong>@if($customer->next_review_due_at && $customer->next_review_due_at->isBefore(today())) <span class="text-danger">· Overdue</span>@endif</p>
    <p>Notes: {{ $customer->notes ?: '—' }}</p>
</div></div>

<div class="card mt-4 p-3">
    <h2 class="h5">KYC review</h2>
    <p class="text-muted">A compliance officer may start review. Only the MLRO can approve, reject, or request more information. Adding a document or changing the customer profile returns a started or final review to pending.</p>
    @if($canStartKycReview && in_array($customer->kyc_status, ['pending','changes_requested'], true))
        <form method="POST" action="{{ route('kyc.customers.review.start', $customer->id) }}" class="mb-3">@csrf @method('PATCH')<button class="btn btn-outline-primary">Start KYC review</button></form>
    @endif
    @if($canDecideKyc && in_array($customer->kyc_status, ['pending','in_review','changes_requested'], true))
        <form method="POST" action="{{ route('kyc.customers.review.decision', $customer->id) }}">@csrf @method('PATCH')
            <label class="form-label" for="kyc_decision">MLRO decision</label>
            <select class="form-select mb-2" id="kyc_decision" name="decision" required><option value="approved">Approve KYC</option><option value="rejected">Reject KYC</option><option value="changes_requested">Request more information</option></select>
            <label class="form-label" for="kyc_rationale">Decision rationale</label><textarea class="form-control mb-2" id="kyc_rationale" name="rationale" rows="3" maxlength="10000" required></textarea>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2"><x-icon name="clipboard" size="16"/>Record MLRO decision</button>
        </form>
    @endif
    @if($canViewIdentity)
        <details class="mt-3"><summary>{{ $kycReviews->count() }} KYC review history events</summary>
            <ul class="small mt-2 mb-0">@forelse($kycReviews as $review)<li>{{ ucfirst(str_replace('_',' ',$review->action)) }} · {{ ucfirst(str_replace('_',' ',$review->from_status ?? 'new')) }} → {{ ucfirst(str_replace('_',' ',$review->to_status ?? '—')) }} · {{ $review->user?->name ?? 'Former user' }} · {{ $review->created_at?->format('d M Y H:i') }}@if($review->rationale)<div class="text-muted">Rationale: {{ $review->rationale }}</div>@endif</li>@empty<li>No KYC review history is recorded.</li>@endforelse</ul>
        </details>
    @endif
</div>

    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
        @if($canOpenCase)<a href="{{ route('cases.create-for-customer', $customer->id) }}" class="btn btn-outline-primary">Open investigation case</a>@endif
        @if($canViewDocuments)<a href="{{ route('kyc.customers.documents.index', $customer->id) }}" class="btn btn-outline-primary">View KYC documents</a>@endif
        @if($customer->customer_type === 'corporate' && $canViewOwnership)
            <a href="{{ route('kyc.customers.ownership.index', $customer->id) }}"
               class="btn btn-outline-primary">
                UBO &amp; Ownership Structure
            </a>
        @endif
        @if($canViewRisk)<a href="{{ route('kyc.customers.risk.index', $customer->id) }}" class="btn btn-outline-primary">Risk &amp; EDD</a>@endif
        @if($canViewScreening)<a href="{{ route('kyc.customers.screening.index', $customer->id) }}" class="btn btn-outline-primary">Screening</a>@endif
    </div>
@endsection
