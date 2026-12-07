@extends('layouts.app')
@section('title','Platform Administration | SmartMLRO')
@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">SAAS ADMINISTRATION</div><h1>Platform organizations</h1><p class="text-muted mb-0">Manage tenant status and manually maintained subscription records. Payment credentials and card data are not stored.</p></div><div class="d-flex align-items-center gap-2"><a class="btn btn-outline-primary" href="{{ route('platform.integrations.index') }}">Provider configuration</a><span class="role-pill">{{ $organizations->total() }} organizations</span></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@foreach($organizations as $org)
@php($enabledFeatures = $org->subscription?->features ?? [])
<details class="card mb-3"><summary><strong>{{ $org->name }}</strong> · {{ ucfirst($org->status) }} · {{ $org->subscription?->plan_code ?? 'No plan record' }} / {{ $org->subscription?->status ?? 'unassigned' }} · {{ $org->active_seat_count }} active seats{{ $org->subscription?->seat_limit !== null ? ' / '.$org->subscription->seat_limit.' limit' : '' }}</summary>
    <form method="POST" action="{{ route('platform.organizations.update',$org->id) }}" class="mt-3">@csrf @method('PATCH')
        <h2 class="h5">Tenant settings</h2><div class="row"><div class="col-md-6"><label class="form-label">Tenant status</label><select name="status" class="form-select"><option value="active" @selected($org->status==='active')>Active</option><option value="suspended" @selected($org->status==='suspended')>Suspended</option></select></div><div class="col-md-6"><label class="form-label">Legal name</label><input class="form-control" name="legal_name" maxlength="255" value="{{ $org->legal_name }}"></div></div>
        <div class="row"><div class="col-md-4"><label class="form-label">Country code</label><input class="form-control" name="country_code" maxlength="2" value="{{ $org->country_code }}" required></div><div class="col-md-4"><label class="form-label">Regulatory framework</label><input class="form-control" name="regulatory_framework" maxlength="120" value="{{ $org->regulatory_framework }}"></div><div class="col-md-4"><label class="form-label">Entity type</label><input class="form-control" name="entity_type" maxlength="80" value="{{ $org->entity_type }}"></div></div>
        <h2 class="h5 mt-3">Subscription record</h2><div class="row"><div class="col-md-4"><label class="form-label">Plan code</label><input class="form-control" name="plan_code" maxlength="80" value="{{ $org->subscription?->plan_code }}" placeholder="Organization-defined" required></div><div class="col-md-4"><label class="form-label">Subscription status</label><select class="form-select" name="subscription_status" required>@foreach(['trialing','active','past_due','suspended','cancelled'] as $state)<option value="{{ $state }}" @selected(($org->subscription?->status ?? 'trialing')===$state)>{{ ucfirst(str_replace('_',' ',$state)) }}</option>@endforeach</select></div><div class="col-md-4"><label class="form-label">Seat limit (blank means no limit recorded)</label><input class="form-control" type="number" min="1" max="100000" name="seat_limit" value="{{ $org->subscription?->seat_limit }}"></div></div>
        <div class="row"><div class="col-md-4"><label class="form-label">Period start</label><input class="form-control" type="date" name="period_starts_at" value="{{ $org->subscription?->period_starts_at?->format('Y-m-d') }}"></div><div class="col-md-4"><label class="form-label">Period end</label><input class="form-control" type="date" name="period_ends_at" value="{{ $org->subscription?->period_ends_at?->format('Y-m-d') }}"></div><div class="col-md-4"><label class="form-label">Billing system reference</label><input class="form-control" name="billing_customer_reference" maxlength="180" value="{{ $org->subscription?->billing_customer_reference }}"></div></div>
        <div class="row mt-2"><div class="col-md-4"><label class="form-label">Past-due access grace (days)</label><input class="form-control" type="number" min="0" max="365" name="past_due_grace_days" value="{{ $org->subscription?->past_due_grace_days }}"><div class="form-text">Blank keeps access under manual control. Applies only when status is past due and a period end is recorded; 0 means no extra days.</div></div></div>
        <fieldset class="mt-3"><legend class="h6">Included modules</legend><p class="form-text">KYC customer registry is required with document management, ownership, risk and EDD, screening, or case management.</p>@foreach($featureOptions as $featureCode=>$featureLabel)<label class="form-check-label me-3"><input class="form-check-input" type="checkbox" name="features[]" value="{{ $featureCode }}" @checked(in_array($featureCode,$enabledFeatures,true))> {{ $featureLabel }}</label>@endforeach</fieldset>
        <label class="form-label">Internal platform notes</label><textarea class="form-control" name="admin_notes" maxlength="5000" rows="2">{{ $org->subscription?->admin_notes }}</textarea>
        <p class="small text-muted mt-2">Plan names, pricing, and payment handling are not predefined. Only explicitly selected modules are available; a trial requires a recorded end date. This only records the status and reference; it does not charge or contact a customer.</p>
        <button class="btn btn-primary mt-2">Save tenant and subscription</button>
    </form>
</details>
@endforeach
<div>{{ $organizations->links() }}</div>

<section class="card mt-4">
    <div class="card-header"><h2 class="h5 mb-0">Recent platform audit events</h2></div>
    <div class="card-body">
        <p class="small text-muted">Showing the 50 most recent tenant, subscription, provider-configuration, and platform-admin access changes. API credentials, internal subscription notes, and billing-system references are excluded from audit metadata.</p>
        @forelse($auditEvents as $event)
            <details class="border rounded p-3 mb-2">
                <summary>
                    <strong>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</strong>
                    · {{ $event->organization_name ?? 'Platform-wide' }}
                    · {{ $event->actor_name ?? 'Console command or former user' }}
                    · {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y H:i') }}
                </summary>
                <pre class="small text-wrap mt-2 mb-0">{{ json_encode($event->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @empty
            <p class="text-muted mb-0">No platform audit events recorded yet.</p>
        @endforelse
    </div>
</section>
@endsection
