@extends('layouts.app')

@section('title', 'Case workflow defaults | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ORGANIZATION CONFIGURATION</div><h1>Case workflow defaults</h1><p class="text-muted mb-0">Configure intake assignments and response targets for {{ $organization->name }}.</p></div>
    <a class="btn btn-light border" href="{{ route('workspace.management') }}">Back to administration</a>
</div>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<div class="alert alert-info">These defaults apply only when a new case is opened. Existing cases are not reassigned or rescheduled. Response targets and escalation times are internal workload markers; an escalation does not change case status, send an external notification, or make a screening/MLRO decision. The MLRO keeps final decision authority.</div>

<div class="row g-3">
    @foreach($caseTypes as $type => $label)
        @php
            $rule = $rules->get($type);
            $assigneeId = (int) ($rule?->default_assignee_id ?? 0);
            $assigneeAvailable = $assigneeId && $activeAssigneeIds->contains($assigneeId);
        @endphp
        <div class="col-12 col-xl-6">
            <section class="card h-100" aria-labelledby="workflow-{{ $type }}">
                <div class="card-header"><h2 id="workflow-{{ $type }}" class="h6 mb-0">{{ $label }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('workspace.case-workflows.update') }}" x-data="{ stages: @js(old('case_type') === $type ? old('stages', []) : ($rule?->review_stages ?? [])) }">
                        @csrf
                        <input type="hidden" name="case_type" value="{{ $type }}">
                        <div class="mb-3">
                            <label class="form-label" for="assignee-{{ $type }}">Default investigator</label>
                            <select class="form-select" name="default_assignee_id" id="assignee-{{ $type }}">
                                <option value="">Leave unassigned</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->id }}" @selected($assigneeAvailable && $assigneeId === (int) $member->id)>{{ $member->name }} · {{ ucfirst(str_replace('_', ' ', $member->pivot->role)) }}</option>
                                @endforeach
                            </select>
                            @if($assigneeId && !$assigneeAvailable)<div class="form-text text-warning">The saved assignee is no longer active or authorized to investigate. New cases will remain unassigned until you choose an active investigator.</div>@else<div class="form-text">Only active organization members with case-investigation permission are listed.</div>@endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="escalation-{{ $type }}">Escalate overdue cases after (additional hours)</label>
                            <input class="form-control" type="number" id="escalation-{{ $type }}" name="escalation_after_hours" min="1" max="720" step="1" value="{{ old('case_type') === $type ? old('escalation_after_hours') : ($rule?->escalation_after_hours ?? '') }}" placeholder="No escalation target">
                            <div class="form-text">Requires a response target. The time is captured on newly opened cases and makes overdue escalations filterable.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="sla-{{ $type }}">Response target in hours</label>
                            <input class="form-control" type="number" id="sla-{{ $type }}" name="sla_hours" min="1" max="720" step="1" value="{{ old('case_type') === $type ? old('sla_hours') : ($rule?->sla_hours ?? '') }}" placeholder="No target">
                            <div class="form-text">Leave blank for no due time. Maximum 720 elapsed hours (30 days).</div>
                        </div>
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div><h3 class="h6 mb-1">Sequential investigator review stages</h3><p class="small text-muted">Complete these configured stages before submitting the case to the MLRO. MLRO approval remains the final decision. No stages keeps the current workflow.</p></div>
                                <button class="btn btn-sm btn-outline-secondary" type="button" x-on:click="stages.push({title:'',assigned_to:'',target_hours:''})" x-bind:disabled="stages.length >= 5">Add stage</button>
                            </div>
                            <template x-for="(stage,index) in stages" :key="index">
                                <div class="border rounded p-3 mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-2"><strong class="small" x-text="`Stage ${index+1}`"></strong><button class="btn btn-sm btn-outline-danger" type="button" x-on:click="stages.splice(index,1)">Remove stage</button></div>
                                    <div class="row g-2">
                                        <div class="col-md-4"><label class="form-label small" :for="`stage-title-${index}-{{ $type }}`">Stage name</label><input class="form-control form-control-sm" :id="`stage-title-${index}-{{ $type }}`" :name="`stages[${index}][title]`" x-model="stage.title" maxlength="100" minlength="2" required placeholder="For example, evidence review"></div>
                                        <div class="col-md-4"><label class="form-label small" :for="`stage-assignee-${index}-{{ $type }}`">Assigned investigator</label><select class="form-select form-select-sm" :id="`stage-assignee-${index}-{{ $type }}`" :name="`stages[${index}][assigned_to]`" x-model="stage.assigned_to"><option value="">Any authorized investigator</option>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></div>
                                        <div class="col-md-4"><label class="form-label small" :for="`stage-hours-${index}-{{ $type }}`">Stage target (hours)</label><input class="form-control form-control-sm" type="number" :id="`stage-hours-${index}-{{ $type }}`" :name="`stages[${index}][target_hours]`" x-model="stage.target_hours" min="1" max="720" step="1" placeholder="No stage target"></div>
                                    </div>
                                </div>
                            </template>
                            <p class="form-text mb-0" x-show="stages.length === 0">No additional investigator review stages are configured.</p>
                        </div>
                        <button class="btn btn-outline-primary" type="submit">Save {{ strtolower($label) }} defaults</button>
                    </form>
                </div>
            </section>
        </div>
    @endforeach
</div>
@endsection
