@extends('layouts.app')

@section('title', 'Organization Workspace | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">WORKSPACE ACCESS</div><h1>{{ $organization->name }}</h1><p class="text-muted mb-0">Organization compliance workspace.</p></div><span class="role-pill">{{ ucfirst(str_replace('_', ' ', request()->attributes->get('organizationRole'))) }}</span></div>

<section class="management-section" aria-labelledby="workspace-access-title">
    <div class="section-heading"><div><div class="eyebrow">ORGANIZATION</div><h2 id="workspace-access-title">Workspace access verified</h2></div><span class="status-chip status-approved">Membership active</span></div>
    <p>Your active organization membership has been validated.</p>
    <dl class="row mb-3"><dt class="col-sm-3">Organization</dt><dd class="col-sm-9">{{ $organization->name }}</dd><dt class="col-sm-3">Country</dt><dd class="col-sm-9">{{ $organization->country_code }}</dd><dt class="col-sm-3">Organization role</dt><dd class="col-sm-9">{{ ucfirst(str_replace('_', ' ', request()->attributes->get('organizationRole'))) }}</dd></dl>
    <a class="btn btn-outline-primary" href="{{ route('workspace.subscription') }}">View subscription details</a>
    @unless($hasProductAccess)
        <div class="alert alert-warning mb-0">No product modules are provisioned for this organization yet. The SmartMLRO platform administrator must assign a subscription and explicitly enable modules before the compliance workspace is available.</div>
    @endunless
    @if($canViewIntegrations)<a class="btn btn-light border mt-3" href="{{ route('workspace.integrations') }}">Provider integrations and consent</a>@endif
</section>
@endsection
