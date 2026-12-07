@extends('layouts.app')
@section('title','Subscription | SmartMLRO')
@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">ADMINISTRATION · ENTITLEMENTS</div><h1>Subscription and usage</h1><p class="text-muted mb-0">Module access recorded for {{ $org->name }}.</p></div><a class="btn btn-light border" href="{{ route('workspace.management') }}">Back to administration</a></div>
<section class="row g-3 mb-4" aria-label="Organization seat usage">
    <div class="col-6 col-xl-3"><article class="metric-card"><span>Active members</span><strong>{{ number_format($activeMembers) }}</strong><small>Current organization memberships</small></article></div>
    <div class="col-6 col-xl-3"><article class="metric-card"><span>Reserved invitations</span><strong>{{ number_format($reservedInvitations) }}</strong><small>Unexpired, unaccepted invitations</small></article></div>
    <div class="col-6 col-xl-3"><article class="metric-card"><span>Seats in use</span><strong>{{ number_format($seatsUsed) }}@if($subscription?->seat_limit !== null)<small class="d-inline"> / {{ number_format((int)$subscription->seat_limit) }}</small>@endif</strong><small>Active members plus reserved invitations</small></article></div>
    <div class="col-6 col-xl-3"><article class="metric-card"><span>Seats remaining</span><strong>{{ $seatsRemaining === null ? '—' : number_format($seatsRemaining) }}</strong><small>{{ $seatsRemaining === null ? 'No seat limit recorded' : 'Based on the current seat limit' }}</small></article></div>
</section>
@if($seatUtilization !== null)
    <div class="mb-4"><div class="d-flex justify-content-between small mb-1"><span>Seat utilization</span><span>{{ $seatUtilization }}%</span></div><div class="progress" role="progressbar" aria-label="Seat utilization" aria-valuenow="{{ $seatUtilization }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-primary" style="width:{{ $seatUtilization }}%"></div></div></div>
@endif
<section class="management-section"><div class="section-heading"><div><div class="eyebrow">CURRENT ENTITLEMENT</div><h2>Organization plan</h2></div>@if($subscription)<span class="status-chip {{ in_array($subscription->status,['active','trialing'],true) ? 'status-approved' : '' }}">{{ ucfirst(str_replace('_',' ',$subscription->status)) }}</span>@endif</div>
    @if($subscription)
        <dl class="row"><dt class="col-sm-4">Plan</dt><dd class="col-sm-8">{{ $subscription->plan_code }}</dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_',' ',$subscription->status)) }}</dd><dt class="col-sm-4">Subscription period</dt><dd class="col-sm-8">{{ $subscription->period_starts_at?->format('d M Y') ?? 'Not specified' }} – {{ $subscription->period_ends_at?->format('d M Y') ?? 'Not specified' }}</dd><dt class="col-sm-4">Past-due grace</dt><dd class="col-sm-8">@if($subscription->past_due_grace_days === null)Manual access handling; no automatic cutoff configured.@elseif($subscription->period_ends_at){{ $subscription->past_due_grace_days }} days after the recorded period end ({{ $subscription->period_ends_at->copy()->addDays((int)$subscription->past_due_grace_days)->format('d M Y') }})@else{{ $subscription->past_due_grace_days }} days configured; it takes effect after a period end is recorded.@endif</dd></dl>
        @if($subscription->status==='trialing' && (!$subscription->period_ends_at || today()->gt($subscription->period_ends_at)))<div class="alert alert-warning mb-0">This trial has no active access because its end date is missing or has passed. Contact the SmartMLRO platform administrator.</div>@endif
        @if($subscription->period_starts_at && today()->lt($subscription->period_starts_at))<div class="alert alert-info mb-0">Access is scheduled to begin on {{ $subscription->period_starts_at->format('d M Y') }}.</div>@endif
    @else
        <p>No subscription record has been assigned to this organization, so product modules are not yet available. Contact your SmartMLRO platform administrator.</p>
    @endif
    <div class="section-heading mt-4"><div><div class="eyebrow">MODULE ENTITLEMENTS</div><h2>Enabled modules</h2></div><span class="small text-muted">Availability reflects current subscription dates and status.</span></div>
    <div class="row g-2">@foreach($modules as $module)<div class="col-md-6 col-xl-4"><div class="border rounded p-3 h-100 d-flex justify-content-between align-items-center gap-2"><div><strong class="d-block">{{ $module['label'] }}</strong><small class="text-muted">{{ $module['configured'] ? 'Included in subscription record' : 'Not included' }}</small></div><span class="status-chip {{ $module['available'] ? 'status-approved' : '' }}">{{ $module['available'] ? 'Available' : ($module['configured'] ? 'Not currently active' : 'Not enabled') }}</span></div></div>@endforeach</div>
    <p class="small text-muted mt-3 mb-0">Payment processing is not enabled in this application. This page displays the subscription record only.</p>
</section>
@endsection
