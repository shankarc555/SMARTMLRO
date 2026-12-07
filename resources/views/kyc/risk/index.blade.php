@extends('layouts.app')

@section('title', 'Customer Risk & EDD | SmartMLRO')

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
    $ratingLabels = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'very_high' => 'Very high'];
@endphp

<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE · {{ strtoupper($customer->customer_reference) }}</div>
        <h1>Risk and enhanced due diligence</h1>
        <p class="text-muted mb-0">{{ $customer->legal_name }} · Assessment and MLRO review</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($canManageMethodology)
            <a href="{{ route('workspace.risk-methodology') }}" class="btn btn-outline-primary">Risk methodology</a>
        @endif
        <a href="{{ route('kyc.customers.show', $customer->id) }}" class="btn btn-light border">Back to customer</a>
    </div>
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
    Factor ratings map to Low = 0, Medium = 50, and High = 100, then use organization-configured weights and thresholds. The calculated rating is a proposal only. A human MLRO makes the final rating decision. Create EDD tasks according to the organization's approved policy.
</div>

<div class="card mb-4">
    <div class="card-header">Current customer rating</div>
    <div class="card-body">
        <strong>{{ $ratingLabels[$customer->risk_rating] ?? ucfirst(str_replace('_', ' ', $customer->risk_rating)) }}</strong>
        <span class="text-muted">· Set only when an MLRO approves an assessment</span>
        <div class="small text-muted mt-2">Next review: {{ $customer->next_review_due_at?->format('d M Y') ?? 'No schedule set' }}@if($customer->next_review_due_at && $customer->next_review_due_at->isBefore(today())) · <span class="text-danger">Overdue</span>@endif</div>
    </div>
</div>

@if(!$activeMethodology)
    <div class="alert alert-warning">
        No risk methodology is active for this organization yet.
        @if($canManageMethodology)
            <a href="{{ route('workspace.risk-methodology') }}">Configure the MLRO methodology</a> before assessing customers.
        @else
            Ask the organization's MLRO to configure one before assessing customers.
        @endif
    </div>
@endif

@if($canAssess && !$hasPendingAssessment && $activeMethodology)
<div class="card mb-4">
    <div class="card-header">Prepare a risk assessment</div>
    <div class="card-body">
        <p class="small text-muted">Using methodology v{{ $activeMethodology->version }}. Each factor rating is mapped to a score, weighted, and compared with this organization's thresholds.</p>
        <form method="POST" action="{{ route('kyc.customers.risk.store', $customer->id) }}">
            @csrf
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Risk factor</th><th>Assessment</th><th>Reason / evidence summary</th></tr></thead>
                    <tbody>
                        @foreach($factors as $factor)
                            <tr>
                                <th>{{ $factorLabels[$factor] }}</th>
                                <td>
                                    <select class="form-select" name="factors[{{ $factor }}][rating]" required>
                                        <option value="">Select</option>
                                        @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old("factors.{$factor}.rating") === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input class="form-control" name="factors[{{ $factor }}][notes]" value="{{ old("factors.{$factor}.notes") }}" maxlength="2000" placeholder="Brief reasoning or source reference">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mb-3">
                <label class="form-label" for="rationale">Overall rationale</label>
                <textarea class="form-control" name="rationale" id="rationale" rows="4" maxlength="10000" required>{{ old('rationale') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Submit for MLRO review</button>
        </form>
    </div>
</div>
@elseif($hasPendingAssessment)
    <div class="alert alert-warning">An assessment is awaiting MLRO review. A new version can be prepared after the MLRO records a decision.</div>
@endif

<div class="card">
    <div class="card-header">Assessment history and EDD plan</div>
    <div class="card-body">
        @if($assessments->isEmpty())
            <p class="text-muted mb-0">No risk assessments have been recorded.</p>
        @else
            @foreach($assessments as $assessment)
                <section class="border rounded p-3 mb-4">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h2 class="h5 mb-1">Assessment v{{ $assessment->version }}</h2>
                            <p class="small text-muted mb-0">
                                Proposed: {{ $ratingLabels[$assessment->proposed_rating] ?? $assessment->proposed_rating }}
                                · Weighted score: {{ $assessment->risk_score !== null ? number_format((float) $assessment->risk_score, 2) . '/100' : 'not calculated' }}
                                · Methodology {{ $assessment->methodology_version }}
                                · {{ ucfirst(str_replace('_', ' ', $assessment->status)) }}
                                · Prepared by {{ $assessment->creator?->name ?? 'Former user' }}
                            </p>
                        </div>
                        @if($assessment->final_rating)
                            <strong>MLRO rating: {{ $ratingLabels[$assessment->final_rating] ?? $assessment->final_rating }}</strong>
                        @endif
                    </div>

                    <p class="mt-3 mb-2"><strong>Rationale</strong><br>{{ $assessment->rationale }}</p>

                    <details class="mb-3">
                        <summary>Risk factor details</summary>
                        <ul class="mt-2">
                            @foreach($factorLabels as $factor => $label)
                                <li>
                                    <strong>{{ $label }}:</strong>
                                    {{ ucfirst($assessment->factors[$factor]['rating'] ?? 'not recorded') }}
                                    @if(!empty($assessment->factors[$factor]['notes']))
                                        · {{ $assessment->factors[$factor]['notes'] }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>

                    @if($assessment->reviewer)
                        <p class="small text-muted">Reviewed by {{ $assessment->reviewer->name }} on {{ $assessment->reviewed_at?->format('d M Y H:i') }}</p>
                    @endif
                    @if($assessment->review_notes)
                        <p><strong>MLRO review notes:</strong> {{ $assessment->review_notes }}</p>
                    @endif

                    @if($canApprove && $assessment->status === 'pending_mlro')
                        <details class="mb-3">
                            <summary>Record MLRO decision</summary>
                            <form method="POST" action="{{ route('kyc.risk-assessments.review', $assessment->id) }}" class="mt-2">
                                @csrf
                                @method('PATCH')
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Decision</label>
                                        <select class="form-select" name="status" required>
                                            <option value="approved">Approve</option>
                                            <option value="changes_requested">Request changes</option>
                                            <option value="not_approved">Do not approve</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Final rating (required to approve)</label>
                                        <select class="form-select" name="final_rating">
                                            <option value="">Select rating</option>
                                            @foreach($ratingLabels as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Review notes (required for changes / non-approval)</label>
                                        <textarea class="form-control" name="review_notes" rows="2" maxlength="5000"></textarea>
                                    </div>
                                </div>
                                <button class="btn btn-success mt-3" type="submit">Save MLRO decision</button>
                            </form>
                        </details>
                    @endif

                    @if($assessment->eddTasks->isNotEmpty())
                        <h3 class="h6 mt-3">Enhanced due diligence tasks</h3>
                        @foreach($assessment->eddTasks as $task)
                            <div class="border rounded p-3 mb-2">
                                <div class="d-flex justify-content-between flex-wrap gap-2">
                                    <strong>{{ $task->title }}</strong>
                                    <span>{{ ucfirst(str_replace('_', ' ', $task->status)) }}</span>
                                </div>
                                <p class="small text-muted mb-2">
                                    {{ ucfirst(str_replace('_', ' ', $task->category)) }}
                                    · Assigned to {{ $task->assignee?->name ?? 'Unassigned' }}
                                    @if($task->due_date) · Due {{ $task->due_date->format('d M Y') }} @endif
                                </p>
                                @if($task->description)<p>{{ $task->description }}</p>@endif
                                @if($task->evidence_notes)<p><strong>Completion evidence:</strong> {{ $task->evidence_notes }}</p>@endif
                                @if($task->evidenceDocument)
                                    <p class="small mb-2">
                                        <strong>Linked KYC document:</strong> {{ ucfirst(str_replace('_', ' ', $task->evidenceDocument->document_category)) }} · {{ ucfirst($task->evidenceDocument->verification_status) }}
                                        @if(!$task->evidenceDocument->trashed())
                                            · <a href="{{ route('kyc.documents.download', $task->evidenceDocument->id) }}">Open private document</a>
                                        @else
                                            · Archived
                                        @endif
                                    </p>
                                @endif

                                @if($canManageEdd)
                                    <details>
                                        <summary>Update task</summary>
                                        <form method="POST" action="{{ route('kyc.edd-tasks.update', $task->id) }}" class="mt-2">
                                            @csrf
                                            @method('PATCH')
                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <label class="form-label">Status</label>
                                                    <select class="form-select" name="status" required>
                                                        @foreach(['open' => 'Open', 'in_progress' => 'In progress', 'completed' => 'Completed'] as $value => $label)
                                                            <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                                        @endforeach
                                                        @if($canApprove)
                                                            <option value="waived" @selected($task->status === 'waived')>Waived by MLRO</option>
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Assignee</label>
                                                    <select class="form-select" name="assigned_to">
                                                        <option value="">Unassigned</option>
                                                        @foreach($activeMembers as $member)
                                                            <option value="{{ $member->id }}" @selected($task->assigned_to === $member->id)>{{ $member->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Due date</label>
                                                    <input class="form-control" type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Evidence / completion notes</label>
                                                    <textarea class="form-control" name="evidence_notes" rows="2" maxlength="10000">{{ $task->evidence_notes }}</textarea>
                                                    <div class="form-text">Record a concise outcome or secure evidence reference; keep identity documents in private document storage.</div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Linked private KYC document</label>
                                                    <select class="form-select" name="evidence_document_id">
                                                        <option value="">No document linked</option>
                                                        @foreach($evidenceOptions as $document)
                                                            <option value="{{ $document->id }}" @selected((int) $task->evidence_document_id === (int) $document->id)>
                                                                {{ ucfirst(str_replace('_', ' ', $document->document_category)) }} · {{ ucfirst($document->verification_status) }} · {{ $document->created_at?->format('d M Y') }}
                                                            </option>
                                                        @endforeach
                                                        @if($task->evidenceDocument?->trashed())
                                                            <option value="{{ $task->evidence_document_id }}" selected>{{ ucfirst(str_replace('_', ' ', $task->evidenceDocument->document_category)) }} · Archived (existing link)</option>
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            <button class="btn btn-sm btn-primary mt-2" type="submit">Update EDD task</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        @endforeach
                    @endif

                    @if($canManageEdd && $assessment->status === 'approved')
                        <details class="mt-3 mb-3">
                            <summary>Add EDD task</summary>
                            <form method="POST" action="{{ route('kyc.risk-assessments.edd.store', $assessment->id) }}" class="mt-2">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Task category</label>
                                        <select class="form-select" name="category" required>
                                            @foreach(['identity', 'ownership', 'source_of_funds', 'source_of_wealth', 'business_activity', 'transaction_profile', 'other'] as $category)
                                                <option value="{{ $category }}">{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label">Task title</label>
                                        <input class="form-control" name="title" maxlength="255" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Assign to</label>
                                        <select class="form-select" name="assigned_to">
                                            <option value="">Unassigned</option>
                                            @foreach($activeMembers as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Due date</label>
                                        <input class="form-control" type="date" name="due_date">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Instructions / required evidence</label>
                                        <textarea class="form-control" name="description" rows="2" maxlength="5000"></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Link existing private KYC evidence (optional)</label>
                                        <select class="form-select" name="evidence_document_id">
                                            <option value="">No document linked</option>
                                            @foreach($evidenceOptions as $document)
                                                <option value="{{ $document->id }}">{{ ucfirst(str_replace('_', ' ', $document->document_category)) }} · {{ ucfirst($document->verification_status) }} · {{ $document->created_at?->format('d M Y') }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <button class="btn btn-primary mt-3" type="submit">Add EDD task</button>
                            </form>
                        </details>
                    @endif

                    <details class="mt-3">
                        <summary>{{ ($auditLogs->get($assessment->id) ?? collect())->count() }} assessment and EDD history events</summary>
                        <ul class="small mt-2 mb-0">
                            @foreach($auditLogs->get($assessment->id, collect()) as $event)
                                <li>
                                    {{ ucfirst(str_replace('_', ' ', $event->action)) }} by {{ $event->user?->name ?? 'Former user' }} · {{ $event->created_at?->format('d M Y H:i') }}
                                    @if(!empty($event->metadata['changed_fields']))
                                        <span class="text-muted">(changed: {{ implode(', ', $event->metadata['changed_fields']) }}; evidence text is not copied into the audit log)</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                </section>
            @endforeach
        @endif
    </div>
</div>
@endsection
