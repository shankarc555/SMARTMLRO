@extends('layouts.app')

@section('title', 'Organization profile | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ADMINISTRATION</div><h1>Organization profile</h1><p class="text-muted mb-0">Maintain the organization details used to contextualize compliance work.</p></div>
    <a class="btn btn-light border" href="{{ route('workspace.management') }}">Back to administration</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Check the highlighted information.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="management-section" aria-labelledby="profile-form-title">
    <div class="section-heading"><div><div class="eyebrow">ORGANIZATION DETAILS</div><h2 id="profile-form-title">Business and regulatory profile</h2></div><p>Only organization administrators can edit this profile.</p></div>
    <form method="POST" action="{{ route('workspace.profile.update') }}">
        @csrf @method('PATCH')
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-semibold" for="name">Workspace display name</label><input class="form-control" id="name" name="name" value="{{ old('name',$organization->name) }}" maxlength="255" required></div>
            <div class="col-md-6"><label class="form-label fw-semibold" for="legal_name">Legal name</label><input class="form-control" id="legal_name" name="legal_name" value="{{ old('legal_name',$organization->legal_name) }}" maxlength="255"><div class="form-text">Use the registered legal entity name where applicable.</div></div>
            <div class="col-md-6"><label class="form-label fw-semibold" for="trading_name">Trading name</label><input class="form-control" id="trading_name" name="trading_name" value="{{ old('trading_name',$tradingName) }}" maxlength="255"><div class="form-text">Optional name used with customers or on business materials.</div></div>
            <div class="col-md-4"><label class="form-label fw-semibold" for="country_code">Country code</label><input class="form-control text-uppercase" id="country_code" name="country_code" value="{{ old('country_code',$organization->country_code) }}" minlength="2" maxlength="2" pattern="[A-Za-z]{2}" required><div class="form-text">ISO 3166-1 alpha-2 code, such as AE.</div></div>
            <div class="col-md-4"><label class="form-label fw-semibold" for="entity_type">Entity classification</label><input class="form-control" id="entity_type" name="entity_type" value="{{ old('entity_type',$organization->entity_type) }}" maxlength="80" placeholder="For example, DNFBP"></div>
            <div class="col-md-4"><label class="form-label fw-semibold" for="business_activity">Business activity</label><input class="form-control" id="business_activity" name="business_activity" value="{{ old('business_activity',$businessActivity) }}" maxlength="160" placeholder="Describe the organization's activity"></div>
            <div class="col-md-8"><label class="form-label fw-semibold" for="regulatory_framework">Regulatory framework</label><input class="form-control" id="regulatory_framework" name="regulatory_framework" value="{{ old('regulatory_framework',$organization->regulatory_framework) }}" maxlength="120" placeholder="Enter the framework applicable to this organization"></div>
            <div class="col-md-6"><label class="form-label fw-semibold" for="primary_regulator">Regulator / supervisory authority</label><input class="form-control" id="primary_regulator" name="primary_regulator" value="{{ old('primary_regulator',$primaryRegulator) }}" maxlength="160" placeholder="Organization's primary regulator, if applicable"></div>
            <div class="col-md-6"><label class="form-label fw-semibold" for="registration_reference">License / registration reference</label><input class="form-control" id="registration_reference" name="registration_reference" value="{{ old('registration_reference',$registrationReference) }}" maxlength="120" placeholder="Optional business registration or license reference"></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-4"><button class="btn btn-primary">Save organization profile</button><a class="btn btn-light border" href="{{ route('workspace.management') }}">Cancel</a></div>
    </form>
</section>
<p class="small text-muted mt-3">Organization status and subscription entitlements are managed separately. Profile audit history records changed field names only.</p>
@endsection
