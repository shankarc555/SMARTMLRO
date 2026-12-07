@extends('layouts.app')

@section('title','Provider integrations | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">ADMINISTRATION · DATA TRANSFERS</div><h1>Provider integrations</h1><p class="text-muted mb-0">Review provider scope, application transfer controls, and organization MLRO consent.</p></div><a class="btn btn-light border" href="{{ route('workspace.management') }}">Back to administration</a></div>
<div class="alert alert-info">Organization consent is bound to the configured provider version and exact scope. Recording consent does not verify a vendor license or terms.</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

@foreach([['provider'=>$screening,'consent'=>$screeningConsent,'appGate'=>$screeningAppGate,'service'=>'screening','title'=>'External screening','canApprove'=>$screeningCanApprove,'approvalRoleAllowed'=>$screeningApprovalRoleAllowed,'entitled'=>$screeningEntitled],['provider'=>$copilot,'consent'=>$copilotConsent,'appGate'=>$copilotAppGate,'service'=>'ai_copilot','title'=>'AI investigation copilot','canApprove'=>$copilotCanApprove,'approvalRoleAllowed'=>$copilotApprovalRoleAllowed,'entitled'=>$copilotEntitled]] as $integration)
    @php($provider=$integration['provider'])
    <section class="management-section mb-4">
        <div class="section-heading"><div><div class="eyebrow">{{ $integration['service']==='screening' ? 'SCREENING PROVIDER' : 'INVESTIGATION ASSISTANCE' }}</div><h2>{{ $integration['title'] }}</h2></div><span class="status-chip {{ $provider['configured'] ? 'status-approved' : '' }}">{{ $provider['configured'] ? 'Registered' : 'Unavailable' }}</span></div>
        <dl class="row mb-2"><dt class="col-sm-3">Provider</dt><dd class="col-sm-9">{{ $provider['label'] }} ({{ $provider['key'] }})@if($provider['version']) · v{{ $provider['version'] }}@endif</dd>
            <dt class="col-sm-3">Adapter status</dt><dd class="col-sm-9">{{ $provider['configured'] ? 'Registered' : 'Unavailable or unregistered' }}@if($provider['configured'] && array_key_exists('ready',$provider)) · {{ $provider['ready'] ? 'Ready' : 'Setup incomplete' }}@endif</dd>
            @if(!empty($provider['readiness_note']))<dt class="col-sm-3">Setup</dt><dd class="col-sm-9">{{ $provider['readiness_note'] }}</dd>@endif
            <dt class="col-sm-3">Data scope</dt><dd class="col-sm-9">{{ $provider['scope'] }}</dd>
            @if($integration['service']==='screening' && !empty($provider['categories']))<dt class="col-sm-3">Accepted workflow categories</dt><dd class="col-sm-9">{{ implode(', ', $provider['categories']) }} <span class="text-muted">(not a claim about underlying data coverage)</span></dd>@endif
            @if($integration['service']==='screening')<dt class="col-sm-3">Customer fields sent</dt><dd class="col-sm-9">{{ !empty($provider['subject_fields']) ? implode(', ', $provider['subject_fields']) : 'None' }}</dd>@endif
            @if($integration['service']==='ai_copilot' && $provider['external'])<dt class="col-sm-3">Case context fields sent</dt><dd class="col-sm-9">{{ !empty($provider['context_fields']) ? implode(', ', $provider['context_fields']) : 'None' }}</dd>@endif
            <dt class="col-sm-3">Application transfer gate</dt><dd class="col-sm-9">{{ $integration['appGate'] ? 'Enabled' : 'Disabled' }}</dd>
            <dt class="col-sm-3">Organization consent</dt><dd class="col-sm-9">@if(!$provider['external'])Not required for this local or disabled adapter.@elseif($integration['consent'])Approved by {{ $integration['consent']->approver?->name ?? 'Former user' }} on {{ $integration['consent']->approved_at?->format('d M Y H:i') }}@else No current consent for this provider version and scope.@endif</dd>
        </dl>
        <div class="border rounded p-3 mb-3 bg-light-subtle">
            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-baseline mb-2"><strong>Recent activity</strong><small class="text-muted">Organization records · last 30 days · since {{ $usageSince->format('d M Y') }}</small></div>
            @if($integration['service']==='screening')
                <div class="row g-2 small"><div class="col-6 col-md-3">Runs<strong class="d-block fs-5">{{ number_format($screeningUsage['runs']) }}</strong></div><div class="col-6 col-md-3">Completed<strong class="d-block fs-5">{{ number_format($screeningUsage['completed']) }}</strong></div><div class="col-6 col-md-3">Failed<strong class="d-block fs-5">{{ number_format($screeningUsage['failed']) }}</strong></div><div class="col-6 col-md-3">Candidates returned<strong class="d-block fs-5">{{ number_format($screeningUsage['candidates']) }}</strong></div></div>
                @if($screeningUsage['failures']->isNotEmpty())<div class="small mt-3"><span class="fw-semibold">Recorded failure codes:</span> @foreach($screeningUsage['failures'] as $failure){{ $failure->failure_code ?: 'Unspecified' }} ({{ number_format($failure->total) }})@if(!$loop->last), @endif @endforeach</div>@endif
            @else
                <div class="row g-2 small"><div class="col-6">Drafts generated<strong class="d-block fs-5">{{ number_format((int)($copilotUsage->generated ?? 0)) }}</strong></div><div class="col-6">Drafts marked reviewed<strong class="d-block fs-5">{{ number_format((int)($copilotUsage->reviewed ?? 0)) }}</strong></div></div>
            @endif
            <p class="small text-muted mt-2 mb-0">Counts come from stored organization-scoped records. No customer identifiers or provider request contents are shown; counts do not represent provider billing or data coverage.</p>
        </div>
        @if($provider['external'])
            <p class="small text-muted">External processing is permitted only when the adapter is registered, the application transfer gate is enabled, and this organization has approved the exact displayed provider version and scope. A new version or scope requires new consent.</p>
            @if(!$provider['configured'])
                <p class="text-muted">The external provider adapter is unavailable, so consent cannot be recorded.</p>
            @elseif(!array_key_exists('ready',$provider) || !$provider['ready'])
                <p class="text-muted">{{ $provider['readiness_note'] ?? 'Complete provider setup before recording consent.' }}</p>
            @elseif(!$integration['approvalRoleAllowed'])
                <p class="text-muted">Only a member with the MLRO role for this organization can record provider consent.</p>
            @elseif(!$integration['entitled'])
                <p class="text-muted">The organization subscription does not currently include the {{ $integration['service']==='screening' ? 'screening' : 'case management' }} module.</p>
            @else
                <details class="mb-2"><summary>Record MLRO consent after reviewing provider terms, privacy, retention, and transfer scope</summary>
                    <form method="POST" action="{{ route('workspace.integrations.consent',$integration['service']) }}" class="mt-3">@csrf
                        <div class="row g-3"><div class="col-md-6"><label class="form-label">Reviewed terms reference</label><input class="form-control" name="terms_reference" maxlength="255" required placeholder="Provider terms or evaluation offer"></div><div class="col-md-6"><label class="form-label">Terms version/date</label><input class="form-control" name="terms_version" maxlength="120" required placeholder="Version or date you reviewed"></div></div>
                        <div class="form-check my-3"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm_{{ $integration['service'] }}" required><label class="form-check-label" for="confirm_{{ $integration['service'] }}">I am the MLRO and have reviewed the provider terms, retention, data transfer, and the scope shown above for this organization.</label></div>
                        <button class="btn btn-primary">Record organization consent</button>
                    </form>
                </details>
            @endif
            @if($canRevoke && $history->contains(fn($record)=>$record->service===$integration['service'] && $record->revoked_at===null))
                <form method="POST" action="{{ route('workspace.integrations.revoke',$integration['service']) }}">@csrf<button class="btn btn-outline-danger">Revoke organization consent</button></form>
            @endif
        @endif
    </section>
@endforeach

<section class="card p-4"><h2 class="h5">Consent history</h2>
    @forelse($history as $record)
        <div class="border-top py-2"><strong>{{ ucfirst(str_replace('_',' ',$record->service)) }}</strong> · {{ $record->provider_key }}@if($record->provider_version) v{{ $record->provider_version }}@endif · {{ $record->revoked_at ? 'Revoked' : 'Consent recorded' }} · {{ $record->approver?->name ?? 'Former user' }} · {{ $record->approved_at?->format('d M Y H:i') }}@if($record->revoked_at) · revoked {{ $record->revoked_at->format('d M Y H:i') }}@endif<div class="small text-muted">Terms reference {{ $record->terms_reference }} ({{ $record->terms_version }}) · scope fingerprint {{ substr($record->scope_hash,0,12) }}…</div></div>
    @empty<div class="empty-state"><x-illustration name="document" size="96"/><span>No provider consents have been recorded.</span></div>@endforelse
</section>
@endsection
