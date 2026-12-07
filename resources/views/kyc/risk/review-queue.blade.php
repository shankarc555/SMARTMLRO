@extends('layouts.app')

@section('title', 'Risk review queue | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Risk assessment queue</h1><p class="text-muted mb-0">Organization-scoped proposals awaiting a human MLRO decision.</p></div>
    <a class="btn btn-light border" href="{{ route('dashboard') }}">Dashboard</a>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse($assessments as $assessment)
            <article class="list-group-item p-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <strong>{{ $assessment->customer?->legal_name ?? 'Customer unavailable' }}</strong>
                        <div class="small text-muted">{{ $assessment->customer?->customer_reference }} · Assessment v{{ $assessment->version }} · Proposed {{ ucfirst(str_replace('_',' ',$assessment->proposed_rating)) }} · Score {{ $assessment->risk_score !== null ? number_format((float) $assessment->risk_score,2).'/100' : 'not available' }} · Methodology {{ $assessment->methodology_version }}</div>
                        <div class="small text-muted">Prepared by {{ $assessment->creator?->name ?? 'Former user' }} · {{ $assessment->created_at?->format('d M Y H:i') }}</div>
                    </div>
                    @if($assessment->customer)<a class="btn btn-sm btn-primary" href="{{ route('kyc.customers.risk.index',$assessment->customer->id) }}">Review proposal</a>@endif
                </div>
            </article>
        @empty
            <div class="list-group-item"><div class="empty-state"><x-illustration name="risk" size="96"/><span>No risk assessments are awaiting MLRO review.</span></div></div>
        @endforelse
    </div>
    @if($assessments->hasPages())<div class="card-body">{{ $assessments->links() }}</div>@endif
</div>
@endsection
