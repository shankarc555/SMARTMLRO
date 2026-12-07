@extends('layouts.app')

@section('title', 'Screening review queue | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">SCREENING AND INVESTIGATIONS</div><h1>Screening review queue</h1><p class="text-muted mb-0">Provider candidates awaiting authorized human review in the active organization.</p></div>
    <a class="btn btn-light border" href="{{ route('dashboard') }}">Dashboard</a>
</div>

<div class="d-flex flex-wrap gap-2 mb-3"><span class="role-pill">{{ $matches->total() }} candidate(s) matching filters</span><span class="small text-muted align-self-center">Candidate records are not findings or clearance decisions.</span></div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card">
    <form method="GET" action="{{ route('screening.review-queue') }}" class="row g-2 p-3 border-bottom">
        <div class="col-md-3">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All categories</option>
                @foreach(['sanctions', 'pep', 'adverse_media'] as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="review_status">Review status</label>
            <select class="form-select" id="review_status" name="review_status">
                <option value="">All open statuses</option>
                @foreach(['pending', 'in_review', 'escalated'] as $status)
                    <option value="{{ $status }}" @selected(($filters['review_status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="search">Candidate or source</label>
            <input class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" autocomplete="off">
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2">
            <button class="btn btn-primary">Filter</button>
            <a class="btn btn-outline-secondary" href="{{ route('screening.review-queue') }}">Clear</a>
        </div>
    </form>
    <div class="list-group list-group-flush">
        @forelse($matches as $match)
            <article class="list-group-item p-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <strong>{{ $match->candidate_name }}</strong>
                        <span class="badge text-bg-light">{{ ucfirst(str_replace('_', ' ', $match->review_status)) }}</span>
                        <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $match->category)) }} · Source: {{ $match->source_name }}@if($match->source_record_reference) · Reference: {{ $match->source_record_reference }}@endif @if($match->match_type) · {{ $match->match_type }}@endif @if($match->match_score !== null) · Provider score {{ number_format((float) $match->match_score, 2) }}@endif</div>
                        <div class="small text-muted">Customer: {{ $match->run?->customer?->legal_name ?? 'Customer unavailable' }} · Run {{ $match->run?->created_at?->format('d M Y H:i') }} · {{ $match->run?->provider_label }}</div>
                    </div>
                    @if($match->run?->customer)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('kyc.customers.screening.index', $match->run->customer->id) }}">Open customer screening</a>
                    @endif
                </div>
                @if($match->evidence_summary)<p class="mb-2 mt-2">{{ $match->evidence_summary }}</p>@endif
                <p class="small text-muted mb-2">{{ $match->run?->scope_statement }}</p>

                @if($match->review_status === 'escalated')
                    @if($match->complianceCase)
                        <a class="btn btn-sm btn-outline-primary mb-2" href="{{ route('cases.show', $match->complianceCase->id) }}">Open investigation case {{ $match->complianceCase->case_reference }}</a>
                    @elseif($canInvestigate)
                        <form method="POST" action="{{ route('cases.from-screening-match', $match->id) }}" class="mb-2">@csrf<button class="btn btn-sm btn-primary">Open investigation case</button></form>
                    @endif
                @endif

                @if($match->review_status !== 'not_a_match' && $match->review_status !== 'confirmed_match' && ($canTriage || $canDecide))
                    <details><summary>Review candidate</summary>
                        <form method="POST" action="{{ route('kyc.screening-matches.review', $match->id) }}" class="mt-2">@csrf @method('PATCH')
                            <label class="form-label">Review status</label>
                            <select class="form-select mb-2" name="review_status" required>
                                @if($canTriage)<option value="in_review">In review</option><option value="escalated">Escalate for investigation</option>@endif
                                @if($canDecide)<option value="not_a_match">MLRO: Not a match</option><option value="confirmed_match">MLRO: Confirm match</option>@endif
                            </select>
                            <label class="form-label">Notes (required for escalation or final MLRO decision)</label><textarea class="form-control mb-2" name="review_notes" rows="2" maxlength="5000"></textarea>
                            <button class="btn btn-sm btn-primary d-inline-flex align-items-center gap-2"><x-icon name="save" size="15"/>Save review</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <div class="list-group-item"><div class="empty-state"><x-illustration name="screening" size="96"/><span>No candidates match these filters. Clear a filter or return when new provider results need review.</span></div></div>
        @endforelse
    </div>
    @if($matches->hasPages())<div class="card-body">{{ $matches->links() }}</div>@endif
</div>
@endsection
