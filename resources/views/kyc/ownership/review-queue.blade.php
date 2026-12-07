@extends('layouts.app')

@section('title', 'UBO review queue | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Ownership review queue</h1><p class="text-muted mb-0">Active ownership links awaiting a human MLRO decision in this organization.</p></div>
    <a class="btn btn-light border" href="{{ route('dashboard') }}">Dashboard</a>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse($relationships as $relationship)
            <article class="list-group-item p-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <strong>{{ $relationship->ownerCustomer?->legal_name ?? 'Owner profile unavailable' }}</strong>
                        <span class="text-muted">→</span>
                        <strong>{{ $relationship->ownedCustomer?->legal_name ?? 'Customer profile unavailable' }}</strong>
                        <div class="small text-muted">{{ ucfirst($relationship->ownerCustomer?->customer_type ?? 'unknown') }} · {{ $relationship->relationship_type === 'shareholder' ? 'Shareholder' : 'Person exercising control' }}@if($relationship->ownership_percentage !== null) · {{ number_format((float) $relationship->ownership_percentage, 4) }}%@endif · Added {{ $relationship->created_at?->format('d M Y') }}</div>
                    </div>
                    @if($relationship->ownedCustomer)
                        <a class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2" href="{{ route('kyc.customers.ownership.index', $relationship->ownedCustomer->id) }}"><x-icon name="view" size="15"/>Review ownership structure</a>
                    @endif
                </div>
                @if($relationship->control_description)<p class="small mb-0 mt-2">Control basis: {{ $relationship->control_description }}</p>@endif
            </article>
        @empty
            <div class="list-group-item"><div class="empty-state">No active ownership relationships are waiting for MLRO review.</div></div>
        @endforelse
    </div>
    @if($relationships->hasPages())<div class="card-body">{{ $relationships->links() }}</div>@endif
</div>
@endsection
