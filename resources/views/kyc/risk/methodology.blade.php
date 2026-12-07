@extends('layouts.app')

@section('title', 'Risk Methodology | SmartMLRO')

@section('content')
@php
    $factorLabels = [
        'customer_profile' => 'Customer profile',
        'geographic_exposure' => 'Geographic exposure',
        'products_services' => 'Products and services',
        'delivery_channel' => 'Delivery channel',
        'transaction_profile' => 'Transaction profile',
        'ownership_transparency' => 'Ownership transparency',
    ];
@endphp

<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ADMINISTRATION · RISK CONFIGURATION</div>
        <h1>Risk methodology</h1>
        <p class="text-muted mb-0">Configure the organization's assessment weights, rating boundaries and follow-up rules.</p>
    </div>
    <a href="{{ route('workspace.management') }}" class="btn btn-light border">Back to administration</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="alert alert-info">
    The factor rating scale is Low = 0, Medium = 50, High = 100. The score is the weighted sum, from 0 to 100. Set organization-specific factor weights (they must total 100%) and the upper score boundary for Low, Medium, and High; scores above the High boundary are Very high. These are this organization's choices, not regulatory defaults. Each assessment preserves a snapshot of the methodology used. Only the MLRO can publish a methodology or approve a final customer rating.
</div>

<div class="card mb-4">
    <div class="card-header">Publish a new methodology version</div>
    <div class="card-body">
        <form method="POST" action="{{ route('workspace.risk-methodology.store') }}">
            @csrf
            <h2 class="h5">Factor weights</h2>
            <div class="row g-3 mb-3">
                @foreach($factors as $factor)
                    <div class="col-md-6">
                        <label class="form-label" for="weight_{{ $factor }}">{{ $factorLabels[$factor] }} weight (%)</label>
                        <input class="form-control" type="number" id="weight_{{ $factor }}" name="factor_weights[{{ $factor }}]" min="0" max="100" step="1" value="{{ old("factor_weights.{$factor}", 0) }}" required>
                    </div>
                @endforeach
            </div>

            <h2 class="h5">Rating boundaries</h2>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="low_max">Low maximum score</label>
                    <input class="form-control" type="number" id="low_max" name="low_max" min="0" max="100" step="0.01" value="{{ old('low_max') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="medium_max">Medium maximum score</label>
                    <input class="form-control" type="number" id="medium_max" name="medium_max" min="0" max="100" step="0.01" value="{{ old('medium_max') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="high_max">High maximum score</label>
                    <input class="form-control" type="number" id="high_max" name="high_max" min="0" max="100" step="0.01" value="{{ old('high_max') }}" required>
                </div>
            </div>
            <h2 class="h5 mt-4">Enhanced due diligence triggers</h2>
            <p class="small text-muted">When an MLRO approves a rating selected here, SmartMLRO opens an unassigned EDD task for the team to define, assign and schedule. This is an organization setting, not a regulatory default.</p>
            <div class="row g-2">
                @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'very_high' => 'Very high'] as $rating => $label)
                    <div class="col-sm-6 col-lg-3"><label class="form-check border rounded p-3"><input class="form-check-input" type="checkbox" name="edd_trigger_ratings[]" value="{{ $rating }}" @checked(in_array($rating, old('edd_trigger_ratings', $activeMethodology?->edd_trigger_ratings ?? []), true))><span class="form-check-label fw-semibold">{{ $label }}</span></label></div>
                @endforeach
            </div>
            <h2 class="h5 mt-4">Customer review frequency</h2>
            <p class="small text-muted">Set an organization-approved interval for each final rating. Leave a field blank when this organization has not set a schedule for that category.</p>
            <div class="row g-3">
                @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'very_high' => 'Very high'] as $rating => $label)
                    <div class="col-md-3"><label class="form-label" for="review_interval_{{ $rating }}">{{ $label }} review interval (months)</label><input class="form-control" type="number" id="review_interval_{{ $rating }}" name="review_intervals[{{ $rating }}]" min="1" max="120" step="1" value="{{ old("review_intervals.{$rating}", data_get($activeMethodology?->review_intervals, $rating)) }}" placeholder="Not scheduled"></div>
                @endforeach
            </div>
            <button class="btn btn-primary mt-3" type="submit">Publish methodology</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Methodology history</div>
    <div class="card-body">
        @forelse($methodologies as $methodology)
            <section class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between">
                    <strong>Version {{ $methodology->version }} {{ $methodology->is_active ? '· Active' : '' }}</strong>
                    <span class="text-muted">{{ $methodology->created_at?->format('d M Y H:i') }}</span>
                </div>
                <p class="small text-muted mb-2">Published by {{ $methodology->creator?->name ?? 'Former user' }}</p>
                <p class="mb-0">Boundaries: Low ≤ {{ number_format((float) $methodology->low_max, 2) }}, Medium ≤ {{ number_format((float) $methodology->medium_max, 2) }}, High ≤ {{ number_format((float) $methodology->high_max, 2) }}, above = Very high.</p>
                <p class="small mb-1">Review intervals (months): @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'very_high' => 'Very high'] as $rating => $label){{ $label }} {{ data_get($methodology->review_intervals, $rating) ?? 'not scheduled' }}@if(!$loop->last) · @endif @endforeach</p>
                <p class="small mb-0">EDD task triggers: {{ $methodology->edd_trigger_ratings ? implode(', ', array_map(fn ($rating) => ucfirst(str_replace('_', ' ', $rating)), $methodology->edd_trigger_ratings)) : 'None configured' }}</p>
                <ul class="small mb-0">
                    @foreach($factorLabels as $factor => $label)
                        <li>{{ $label }}: {{ $methodology->factor_weights[$factor] ?? 0 }}%</li>
                    @endforeach
                </ul>
                @php($methodologyEvents = $auditLogs->get($methodology->id, collect()))
                <details class="mt-2"><summary>{{ $methodologyEvents->count() }} audit events</summary>
                    <ul class="small mt-2 mb-0">@foreach($methodologyEvents as $event)<li>{{ ucfirst(str_replace('_', ' ', $event->action)) }} by {{ $event->user?->name ?? 'Former user' }} · {{ $event->created_at?->format('d M Y H:i') }}@if($event->action === 'methodology_superseded') · superseded by v{{ $event->metadata['superseded_by_version'] ?? '—' }}@endif</li>@endforeach</ul>
                </details>
            </section>
        @empty
            <p class="text-muted mb-0">No risk methodology has been configured. Customer assessments remain unavailable until the MLRO publishes the organization's first version.</p>
        @endforelse
    </div>
</div>
@endsection
