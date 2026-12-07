@extends('layouts.app')

@section('title', 'Customers | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Customer registry</h1><p class="text-muted mb-0">Search and review customer records in {{ $organization->name }}.</p></div>
    <div class="d-flex flex-wrap gap-2">
        @if(app(\App\Services\OrganizationPermissionService::class)->allows((string)request()->attributes->get('organizationRole'),'customers.create'))
            <a class="btn btn-light border d-inline-flex align-items-center gap-2" href="{{ route('kyc.customers.imports.create') }}"><x-icon name="file" size="17"/>Import customers</a>
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('kyc.customers.create') }}"><x-icon name="users" size="17"/>Add customer</a>
        @endif
    </div>
</div>

@if(session('success'))<div class="alert alert-success d-flex align-items-start gap-2" role="status"><x-icon name="success" size="18"/><span>{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert alert-danger d-flex align-items-start gap-2" role="alert"><x-icon name="error" size="18"/><span>{{ $errors->first() }}</span></div>@endif

<section class="management-section p-0 overflow-hidden" aria-labelledby="customer-list-heading">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><h2 id="customer-list-heading" class="h6 mb-1">Customers</h2><span class="small text-muted">{{ number_format($customers->total()) }} records</span></div>
        <span class="small text-muted">Organization scoped</span>
    </div>
    <form method="GET" action="{{ route('kyc.customers.index') }}" class="customer-filters p-3 border-bottom">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-4"><label class="form-label small fw-semibold" for="customer-search">Search</label><div class="input-group"><span class="input-group-text bg-white"><x-icon name="search" size="16"/></span><input class="form-control border-start-0" id="customer-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Customer name or reference" maxlength="120"></div></div>
            <div class="col-6 col-md-3 col-lg-2"><label class="form-label small fw-semibold" for="customer-type">Type</label><select class="form-select" id="customer-type" name="customer_type"><option value="">All types</option><option value="individual" @selected(($filters['customer_type'] ?? '')==='individual')>Individual</option><option value="corporate" @selected(($filters['customer_type'] ?? '')==='corporate')>Corporate</option></select></div>
            <div class="col-6 col-md-3 col-lg-2"><label class="form-label small fw-semibold" for="kyc-status">KYC status</label><select class="form-select" id="kyc-status" name="kyc_status"><option value="">All statuses</option>@foreach(['pending','in_review','approved','rejected','changes_requested'] as $status)<option value="{{ $status }}" @selected(($filters['kyc_status'] ?? '')===$status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-3 col-lg-2"><label class="form-label small fw-semibold" for="risk-rating">Risk</label><select class="form-select" id="risk-rating" name="risk_rating"><option value="">All ratings</option>@foreach(['pending','low','medium','high','very_high','critical'] as $rating)<option value="{{ $rating }}" @selected(($filters['risk_rating'] ?? '')===$rating)>{{ ucfirst(str_replace('_',' ',$rating)) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-3 col-lg-2"><label class="form-label small fw-semibold" for="risk-review-due">Risk review</label><select class="form-select" id="risk-review-due" name="risk_review_due"><option value="">Any schedule</option><option value="overdue" @selected(($filters['risk_review_due'] ?? '')==='overdue')>Overdue</option><option value="upcoming" @selected(($filters['risk_review_due'] ?? '')==='upcoming')>Due in 30 days</option><option value="unscheduled" @selected(($filters['risk_review_due'] ?? '')==='unscheduled')>Unscheduled</option></select></div>
            <div class="col-6 col-md-3 col-lg-2"><label class="form-label small fw-semibold" for="customer-sort">Sort</label><select class="form-select" id="customer-sort" name="sort"><option value="recent" @selected(($filters['sort'] ?? 'recent')==='recent')>Most recent</option><option value="name_asc" @selected(($filters['sort'] ?? '')==='name_asc')>Name A to Z</option><option value="name_desc" @selected(($filters['sort'] ?? '')==='name_desc')>Name Z to A</option><option value="reference" @selected(($filters['sort'] ?? '')==='reference')>Reference</option></select></div>
            <div class="col-12 d-flex flex-wrap align-items-center gap-2 pt-1"><label class="form-check mb-0 me-auto"><input class="form-check-input" type="checkbox" name="review_required" value="1" @checked(request()->boolean('review_required'))><span class="form-check-label small">Needs review or information</span></label><button class="btn btn-primary btn-sm">Apply filters</button><a class="btn btn-light border btn-sm" href="{{ route('kyc.customers.index') }}">Clear</a></div>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th class="ps-3">Customer</th><th>Type</th><th>KYC status</th><th>Risk</th><th>Next risk review</th><th>Updated</th><th class="text-end pe-3">Action</th></tr></thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td class="ps-3"><a class="customer-name" href="{{ route('kyc.customers.show', $customer->id) }}">{{ $customer->legal_name }}</a><div class="small text-muted">{{ $customer->customer_reference }}</div></td>
                        <td>{{ ucfirst($customer->customer_type) }}</td>
                        <td><span class="status-chip status-{{ $customer->kyc_status }}">{{ ucfirst(str_replace('_',' ',$customer->kyc_status)) }}</span></td>
                        <td><span class="status-chip risk-{{ $customer->risk_rating }}">{{ ucfirst($customer->risk_rating) }}</span></td>
                        <td class="small @if($customer->next_review_due_at && $customer->next_review_due_at->isBefore(today())) text-danger fw-semibold @else text-muted @endif">{{ $customer->next_review_due_at?->format('d M Y') ?? 'Not scheduled' }}</td>
                        <td class="small text-muted">{{ $customer->updated_at?->format('d M Y') }}</td>
                        <td class="text-end pe-3"><a class="btn btn-sm btn-light border" href="{{ route('kyc.customers.show', $customer->id) }}">Open record</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state m-3"><x-illustration name="customer" size="96"/><span>No customers match these filters. Adjust the search or add a customer record.</span></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())<div class="p-3">{{ $customers->links() }}</div>@endif
</section>
@endsection
