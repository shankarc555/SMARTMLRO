@extends('layouts.app')

@section('title', $case->case_reference . ' | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">INVESTIGATION CASE · {{ ucfirst(str_replace('_',' ',$case->status)) }}</div><h1>{{ $case->case_reference }}</h1><p class="text-muted mb-0">{{ $case->title }}</p></div>
    <a href="{{ route('cases.index') }}" class="btn btn-light border">Case queue</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Case details</div><div class="card-body">
        <dl class="row mb-0"><dt class="col-sm-4">Customer</dt><dd class="col-sm-8"><a href="{{ route('kyc.customers.show', $case->customer_id) }}">{{ $case->customer?->legal_name }}</a></dd>
        <dt class="col-sm-4">Type / priority</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $case->case_type)) }} · {{ ucfirst($case->priority) }}</dd>
        <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $case->status)) }}</dd>
        <dt class="col-sm-4">Response target</dt><dd class="col-sm-8">@if($case->due_at){{ $case->due_at->format('d M Y H:i') }} @if($case->due_at->isPast() && $case->status !== 'closed')<span class="badge bg-danger">Overdue</span>@endif @else <span class="text-muted">No target set</span>@endif</dd>
        <dt class="col-sm-4">Escalation target</dt><dd class="col-sm-8">@if($case->escalation_due_at){{ $case->escalation_due_at->format('d M Y H:i') }} @if($case->escalation_due_at->isPast() && $case->status !== 'closed')<span class="badge bg-danger">Escalation due</span>@endif @else <span class="text-muted">No escalation configured</span>@endif</dd>
        <dt class="col-sm-4">Opened by</dt><dd class="col-sm-8">{{ $case->opener?->name ?? 'Former user' }}</dd>
        @if($case->final_decision)<dt class="col-sm-4">Latest MLRO decision</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $case->final_decision)) }} by {{ $case->decider?->name ?? 'Former user' }} · {{ $case->decided_at?->format('d M Y H:i') }}</dd>@endif
        @if($case->decision_notes)<dt class="col-sm-4">Decision notes</dt><dd class="col-sm-8">{{ $case->decision_notes }}</dd>@endif</dl>
        @if($case->screeningMatch)
            <hr><h2 class="h6">Linked screening candidate</h2>
            <p class="mb-1">{{ $case->screeningMatch->candidate_name }} · {{ ucfirst(str_replace('_', ' ', $case->screeningMatch->category)) }} · {{ $case->screeningMatch->source_name }}</p>
            @if($case->screeningMatch->evidence_summary)<p class="small text-muted mb-1">{{ $case->screeningMatch->evidence_summary }}</p>@endif
            <p class="small text-muted mb-0">Provider: {{ $case->screeningMatch->run?->provider_label }}. Interpret only within the provider's recorded scope.</p>
        @endif
    </div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Assignment</div><div class="card-body">
        <p>Currently assigned to: <strong>{{ $case->assignee?->name ?? 'Unassigned' }}</strong></p>
        @if(auth()->user() && in_array(request()->attributes->get('organizationRole'), ['organization_admin','mlro','compliance_officer'], true) && $case->status !== 'closed')
        <form method="POST" action="{{ route('cases.assign', $case->id) }}">@csrf @method('PATCH')
            <label class="form-label" for="assigned_to">Assign to an active organization member</label>
            <select class="form-select mb-2" name="assigned_to" id="assigned_to"><option value="">Unassigned</option>@foreach($activeMembers as $member)<option value="{{ $member->id }}" @selected($case->assigned_to === $member->id)>{{ $member->name }}</option>@endforeach</select>
            <label class="form-label" for="priority">Case priority</label><select class="form-select mb-2" name="priority" id="priority" required>@foreach(['low','standard','high','urgent'] as $priority)<option value="{{ $priority }}" @selected($case->priority===$priority)>{{ ucfirst($priority) }}</option>@endforeach</select>
            <button class="btn btn-outline-primary" type="submit">Update case workload</button>
        </form>@endif
    </div></div></div>
</div>

@if($case->workflowStages->isNotEmpty())
<section class="card mb-3" aria-labelledby="review-stages-title">
    <div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0" id="review-stages-title">Investigator review stages</h2><span class="small text-muted">{{ $case->workflowStages->where('status','completed')->count() }} of {{ $case->workflowStages->count() }} complete</span></div>
    <div class="card-body"><p class="small text-muted">Stages run in order before MLRO submission. Only the current stage can be completed; the MLRO retains final decision authority.</p>
        <ol class="list-group list-group-numbered">
            @foreach($case->workflowStages as $workflowStage)
                @php($stageAssigneeAvailable = $workflowStage->assigned_to && $activeInvestigatorIds->contains((int) $workflowStage->assigned_to))
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div><strong>{{ $workflowStage->title }}</strong><span class="badge ms-2 {{ $workflowStage->status==='completed'?'bg-success':($workflowStage->status==='current'?'bg-primary':'bg-secondary') }}">{{ ucfirst($workflowStage->status) }}</span>
                        <div class="small text-muted">Assigned to {{ $stageAssigneeAvailable ? ($workflowStage->assignee?->name ?? 'Former member') : ($workflowStage->assigned_to ? 'No longer an eligible investigator' : 'Any authorized investigator') }} · @if($workflowStage->due_at)Target {{ $workflowStage->due_at->format('d M Y H:i') }}@else No stage target @endif</div>
                        @if($workflowStage->completed_at)<div class="small text-muted">Completed by {{ $workflowStage->completer?->name ?? 'Former member' }} · {{ $workflowStage->completed_at->format('d M Y H:i') }}</div>@endif
                        @if($workflowStage->status==='current' && $workflowStage->due_at?->isPast() && $case->status!=='closed')<div class="small text-danger">Stage target overdue</div>@endif
                    </div>
                    @if($workflowStage->status==='current' && in_array($case->status,['open','investigating'],true) && $canInvestigate && (!$stageAssigneeAvailable || (int)$workflowStage->assigned_to===(int)auth()->id()))
                        <form method="POST" action="{{ route('cases.workflow-stages.complete',[$case->id,$workflowStage->id]) }}">@csrf<button class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2"><x-icon name="success" size="15"/>Complete stage</button></form>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

<section class="card mb-3" aria-labelledby="investigation-graph-title" x-data="{
    graph: @js($investigationGraphData), selectedId: @js('case:'.$case->id),
    get selectedNode() { return this.graph.nodes.find(node => node.id === this.selectedId) || null; }
}">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 id="investigation-graph-title" class="h5 mb-0">Investigation relationship map</h2>
        <span class="small text-muted">{{ count($investigationGraphData['nodes']) }} linked records</span>
    </div>
    <div class="card-body">
        <p class="small text-muted">Connections come from recorded case, customer, screening-escalation, and ownership links. The map does not infer a relationship from similar names.</p>
        @if($investigationGraphData['truncated'])
            <div class="alert alert-warning py-2">This view is limited to {{ $investigationGraphData['limits']['related_cases'] }} related cases and {{ $investigationGraphData['limits']['ownership_links'] }} ownership links.</div>
        @endif
        <div class="border rounded bg-body-tertiary" style="overflow:auto;max-height:460px" role="region" aria-label="Scrollable investigation relationship diagram">
            <svg role="img" aria-label="Records directly linked to this investigation" :viewBox="`0 0 ${graph.width} ${graph.height}`" :width="graph.width" :height="graph.height" style="min-width:100%;font-family:inherit">
                <template x-for="edge in graph.edges" :key="edge.from+'-'+edge.to+'-'+edge.label">
                    <g>
                        <path :d="edge.path" fill="none" stroke="var(--sm-graph-edge)" stroke-width="1.5" />
                        <text :x="edge.label_x" :y="edge.label_y" text-anchor="middle" font-size="10" fill="var(--sm-graph-label)" x-text="edge.label"></text>
                    </g>
                </template>
                <template x-for="node in graph.nodes" :key="node.id">
                    <g role="button" tabindex="0" :aria-label="node.kind+': '+node.label+'. '+node.detail" @click="selectedId=node.id" @keydown.enter="selectedId=node.id" @keydown.space.prevent="selectedId=node.id" style="cursor:pointer">
                        <rect :x="node.x" :y="node.y" width="198" height="72" rx="10" :fill="node.id === selectedId ? 'var(--sm-blue-tint)' : 'var(--sm-surface)'" :stroke="node.kind === 'case' ? 'var(--sm-royal)' : (node.kind === 'customer' ? 'var(--sm-graph-company)' : 'var(--sm-graph-person)')" :stroke-width="node.id === selectedId ? 3 : 1.5" />
                        <text :x="node.x+12" :y="node.y+24" font-size="12" font-weight="600" fill="var(--sm-text)" x-text="node.label.length > 22 ? node.label.slice(0,20)+'…' : node.label"></text>
                        <text :x="node.x+12" :y="node.y+46" font-size="10" fill="var(--sm-graph-label)" x-text="node.detail.length > 29 ? node.detail.slice(0,27)+'…' : node.detail"></text>
                    </g>
                </template>
            </svg>
        </div>
        <p class="small text-muted mt-2 mb-0">Use Tab and Enter or Space to select a record. Customer and ownership details follow the user’s existing role permissions.</p>
        <div class="mt-3 p-3 border rounded" aria-live="polite" x-show="selectedNode">
            <template x-if="selectedNode"><div>
                <strong x-text="selectedNode.label"></strong>
                <span class="text-muted" x-text="'· '+selectedNode.kind+' · '+selectedNode.detail"></span>
                <template x-if="selectedNode.url"><div><a class="small" :href="selectedNode.url">Open linked record</a></div></template>
            </div></template>
        </div>
    </div>
</section>

<div class="alert alert-secondary">
    <strong>Investigation copilot:</strong> {{ $copilotDataUseStatement }}
    <p class="mb-0 mt-2">Any generated text is an unverified draft. Customer and candidate names, identity data, source record references, provider evidence summaries, investigation notes, and decision notes are excluded from the supplied case context. Human investigators verify sources and the MLRO retains final decision authority.</p>
    @if($canInvestigate && $copilotAvailable && in_array($case->status, ['open','investigating'], true))
        <form method="POST" action="{{ route('cases.copilot.drafts.store', $case->id) }}" class="mt-3">
            @csrf
            <button class="btn btn-outline-primary" type="submit">Generate investigation draft</button>
        </form>
    @elseif($canInvestigate && !$copilotAvailable)
        <p class="small mb-0 mt-2">Draft generation stays off until a copilot adapter is registered, the application transfer gate is enabled, and this organization has approved the provider and displayed data-use scope.
            @if($copilotApprovalRequired && $canApproveIntegrations)
                <a href="{{ route('workspace.integrations') }}">Review provider scope and record organization consent</a>.
            @elseif($copilotApprovalRequired)
                Ask your organization MLRO to review the provider integrations page.
            @endif
        </p>
    @endif
</div>

@if($case->copilotDrafts->isNotEmpty())
<section class="card mb-3">
    <div class="card-header">Copilot drafts</div>
    <div class="card-body">
        @foreach($case->copilotDrafts as $draft)
            <article class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <strong>{{ ucfirst($draft->status) }} · {{ $draft->provider_key }}@if($draft->provider_version) v{{ $draft->provider_version }}@endif</strong>
                    <span class="small text-muted">Generated by {{ $draft->creator?->name ?? 'Former user' }} · {{ $draft->created_at?->format('d M Y H:i') }}</span>
                </div>
                <p class="small text-muted mt-2 mb-2">AI-generated, unverified working text. Check the underlying provider record and applicable policy before relying on it.</p>
                <div class="border rounded bg-light p-3" style="white-space:pre-wrap">{{ $draft->draft_summary }}</div>
                <details class="mt-2">
                    <summary>View the exact minimized context sent and excluded field paths</summary>
                    <pre class="small text-wrap mt-2 mb-0">{{ json_encode($draft->context_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
                @if($draft->reviewer)
                    <p class="small text-muted mt-2 mb-0">Reviewed by {{ $draft->reviewer->name }} · {{ $draft->reviewed_at?->format('d M Y H:i') }}</p>
                @endif
                @if($draft->status === 'generated' && $canInvestigate)
                    <details class="mt-3">
                        <summary>Review and use as investigation note</summary>
                        <form method="POST" action="{{ route('cases.copilot.drafts.review', [$case->id, $draft->id]) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="adopted">
                            <label class="form-label" for="copilot_note_{{ $draft->id }}">Edit and verify the text before saving it as your investigation note</label>
                            <textarea class="form-control mb-2" id="copilot_note_{{ $draft->id }}" name="human_reviewed_note" rows="6" maxlength="10000" required>{{ old('human_reviewed_note', $draft->draft_summary) }}</textarea>
            <button class="btn btn-sm btn-primary d-inline-flex align-items-center gap-2" type="submit"><x-icon name="save" size="15"/>Save human-reviewed note</button>
                        </form>
                        <form method="POST" action="{{ route('cases.copilot.drafts.review', [$case->id, $draft->id]) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="dismissed">
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Dismiss draft</button>
                        </form>
                    </details>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endif

<div class="card mb-3"><div class="card-header">Investigation notes</div><div class="card-body">
    @forelse($case->notes as $note)
        <article class="border-bottom pb-2 mb-2"><div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $note->note_type)) }} · {{ $note->user?->name ?? 'System' }} · {{ $note->created_at?->format('d M Y H:i') }}</div><div style="white-space:pre-wrap">{{ $note->body }}</div></article>
    @empty<p class="text-muted">No notes have been recorded.</p>@endforelse
    @if(in_array($case->status, ['open','investigating'], true) && in_array(request()->attributes->get('organizationRole'), ['organization_admin','mlro','compliance_officer','analyst'], true))
        <form method="POST" action="{{ route('cases.notes.store', $case->id) }}" class="mt-3">@csrf
            <label class="form-label" for="body">Add investigation note</label><textarea class="form-control mb-2" name="body" id="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><x-icon name="save" size="16"/>Save note</button>
        </form>
    @endif
</div></div>

@if(in_array($case->status, ['open','investigating'], true) && in_array(request()->attributes->get('organizationRole'), ['organization_admin','mlro','compliance_officer','analyst'], true))
<form method="POST" action="{{ route('cases.submit-to-mlro', $case->id) }}" class="mb-3">@csrf<button class="btn btn-outline-primary d-inline-flex align-items-center gap-2" type="submit">Submit case to MLRO<x-icon name="continue" size="16"/></button></form>
@endif

@if($case->status === 'pending_mlro' && request()->attributes->get('organizationRole') === 'mlro')
<div class="card mb-3"><div class="card-header">MLRO decision</div><div class="card-body">
    <p class="text-muted">The MLRO records the human decision. “Further action” returns the case to investigation.</p>
    <form method="POST" action="{{ route('cases.decide', $case->id) }}">@csrf @method('PATCH')
        <label class="form-label" for="decision">Decision</label><select class="form-select mb-2" name="decision" id="decision" required><option value="no_action">No action / not a match</option><option value="confirmed_match">Confirmed match</option><option value="further_action">Further action required</option></select>
        <label class="form-label" for="decision_notes">Reason and rationale</label><textarea class="form-control mb-2" name="decision_notes" id="decision_notes" rows="4" maxlength="10000" required></textarea>
        <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><x-icon name="clipboard" size="16"/>Record MLRO decision</button>
    </form>
</div></div>
@endif

<details class="card"><summary class="card-header">{{ $case->auditLogs->count() }} case audit events</summary><div class="card-body"><ul class="mb-0">@foreach($case->auditLogs as $event)<li>{{ ucfirst(str_replace('_',' ',$event->action)) }} by {{ $event->user?->name ?? 'Former user' }} · {{ $event->created_at?->format('d M Y H:i') }}</li>@endforeach</ul></div></details>
@endsection
