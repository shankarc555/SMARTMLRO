@extends('layouts.app')

@section('title', 'Screening | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">SCREENING · {{ strtoupper($customer->customer_reference) }}</div><h1>Customer screening</h1><p class="text-muted mb-0">{{ $customer->legal_name }} · Review provider candidates within the recorded scope.</p></div>
    <a href="{{ route('kyc.customers.show', $customer->id) }}" class="btn btn-light border">Back to customer</a>
</div>

@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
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

<div class="card mb-3"><div class="card-body py-3">
    <div class="eyebrow mb-1">PROVIDER AND DATA SCOPE</div><strong>{{ $providerLabel }}</strong>
    <p class="text-muted small mb-0 mt-1">{{ $providerScope }}</p>
</div>
</div>

@if($canRun)
<div class="card mb-4"><div class="card-body">
    <div class="section-heading"><div><div class="eyebrow">NEW PROVIDER REQUEST</div><h2>Run screening</h2></div></div>
        <form method="POST" action="{{ route('kyc.customers.screening.run', $customer->id) }}">
            @csrf
            <p>Select a workflow category accepted by this adapter. Adapter support does not establish real-list coverage; review the scope statement above.</p>
            <div class="d-flex flex-wrap gap-3 mb-3">
                @foreach($categories as $category)
                    <label class="form-check-label">
                        <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $category }}" @checked(in_array($category, old('categories', $categories), true))>
                        {{ ucfirst(str_replace('_', ' ', $category)) }}
                    </label>
                @endforeach
            </div>
            <button class="btn btn-primary" type="submit">Run screening</button>
        </form>
    </div></div>
@else
<div class="alert alert-warning">
    <strong>Screening is not currently enabled.</strong>
    @if(!$providerReady)<div>{{ $providerReadinessNote }}</div>@endif
    @if($providerExternal && !$externalTransferEnabled)<div>The application-wide external-data transfer gate is disabled.</div>@endif
    @if($needsProviderConsent)<div>An MLRO must review and record consent for this provider and scope in <a href="{{ route('workspace.integrations') }}">Provider integrations</a>.</div>@endif
</div>
@endif

<div class="section-heading"><div><div class="eyebrow">RECORDED ACTIVITY</div><h2>Screening history</h2></div><span class="small text-muted">{{ $runs->count() }} recent run(s)</span></div>
<div class="card">
    <div class="card-body">
        @if($runs->isEmpty())
            <p class="text-muted mb-0">No screening runs have been recorded.</p>
        @else
            @foreach($runs as $run)
                <section class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div>
                            <strong>{{ $run->provider_label }}</strong>
                            <div class="small text-muted">
                                {{ implode(', ', array_map(fn ($category) => ucfirst(str_replace('_', ' ', $category)), $run->categories)) }}
                                · {{ $run->created_at?->format('d M Y H:i') }}
                                · Started by {{ $run->initiator?->name ?? 'Former user' }}
                                @if($run->provider_run_reference)<br>Provider request reference: {{ $run->provider_run_reference }}@endif
                            </div>
                        </div>
                                <span class="badge text-bg-light border">{{ ucfirst($run->status) }} · {{ $run->matches->count() }} candidate(s)</span>
                    </div>
                    <p class="small text-muted mt-2 mb-3">{{ $run->scope_statement }}</p>
                    @if($run->freshness_status === 'unknown')
                        <div class="alert alert-warning py-2" role="status">This historical run has no recorded customer-profile fingerprint. Run screening again before relying on it for the current profile.</div>
                    @elseif($run->freshness_status === 'changed')
                        <div class="alert alert-warning py-2" role="status">The customer screening fields or provider scope have changed since this run. Previous outcomes are retained as history; run screening again before relying on the current profile.</div>
                    @else
                        <div class="small text-success mb-2" role="status">The customer screening fields and provider scope match this run.</div>
                    @endif

                    @if($run->failure_code)
                        <div class="alert alert-danger mb-2">Provider error code: {{ $run->failure_code }}. No clearance decision was recorded.</div>
                    @elseif($run->matches->isEmpty())
                        <p class="text-muted">The configured adapter returned no candidates for this run. This result is limited to the provider scope stated above.</p>
                    @endif

                    @foreach($run->matches as $match)
                        <article class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>{{ $match->candidate_name }}</strong>
                                <span class="badge text-bg-light border">{{ ucfirst(str_replace('_', ' ', $match->review_status)) }}</span>
                            </div>
                            <p class="small text-muted mb-1">
                                {{ ucfirst(str_replace('_', ' ', $match->category)) }}
                                · Source: {{ $match->source_name }}
                                @if($match->source_record_reference) · Reference: {{ $match->source_record_reference }} @endif
                                @if($match->match_type) · Match type: {{ $match->match_type }} @endif
                                @if($match->match_score !== null) · Provider score: {{ number_format((float) $match->match_score, 2) }} @endif
                                @if($match->source_as_of) · Source date: {{ $match->source_as_of->format('d M Y') }} @endif
                            </p>
                            @if($match->evidence_summary)
                                <p>{{ $match->evidence_summary }}</p>
                            @endif
                            @if($match->reviewer)
                                <p class="small text-muted">Final MLRO decision by {{ $match->reviewer->name }} · {{ $match->reviewed_at?->format('d M Y H:i') }}</p>
                            @endif
                            @if($match->review_notes)
                                <p><strong>Review notes:</strong> {{ $match->review_notes }}</p>
                            @endif

                            @if($match->review_status === 'escalated')
                                @if($match->complianceCase)
                                    <a class="btn btn-sm btn-outline-primary mb-2" href="{{ route('cases.show', $match->complianceCase->id) }}">Open investigation case {{ $match->complianceCase->case_reference }}</a>
                                @elseif($canInvestigate)
                                    <form method="POST" action="{{ route('cases.from-screening-match', $match->id) }}" class="mb-2">
                                        @csrf
                                        <button class="btn btn-sm btn-primary" type="submit">Open investigation case</button>
                                    </form>
                                @endif
                            @endif

                            @if($match->review_status !== 'not_a_match' && $match->review_status !== 'confirmed_match' && ($canTriage || $canDecide))
                                <details>
                                    <summary>Review candidate</summary>
                                    <form method="POST" action="{{ route('kyc.screening-matches.review', $match->id) }}" class="mt-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="form-label">Review status</label>
                                        <select class="form-select mb-2" name="review_status" required>
                                            @if($canTriage)
                                                <option value="in_review">In review</option>
                                                <option value="escalated">Escalate for investigation</option>
                                            @endif
                                            @if($canDecide)
                                                <option value="not_a_match">MLRO: Not a match</option>
                                                <option value="confirmed_match">MLRO: Confirm match</option>
                                            @endif
                                        </select>
                                        <label class="form-label">Notes (required for escalation or final MLRO decision)</label>
                                        <textarea class="form-control mb-2" name="review_notes" rows="2" maxlength="5000"></textarea>
                                        <button class="btn btn-sm btn-primary" type="submit">Save review</button>
                                    </form>
                                </details>
                            @endif
                        </article>
                    @endforeach

                    <details class="mt-3">
                        <summary>{{ $run->auditLogs->count() }} audit events</summary>
                        <ul class="small mt-2 mb-0">
                            @foreach($run->auditLogs as $event)
                                <li>{{ ucfirst(str_replace('_', ' ', $event->action)) }} by {{ $event->user?->name ?? 'Former user' }} · {{ $event->created_at?->format('d M Y H:i') }}</li>
                            @endforeach
                        </ul>
                    </details>
                </section>
            @endforeach
        @endif
    </div>
</div>
@endsection
