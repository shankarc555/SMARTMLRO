@extends('layouts.app')

@section('title', 'Create workspace | SmartMLRO')

@section('content')
<x-auth-shell eyebrow="NEW WORKSPACE" headline="Set up your organization’s compliance workspace." description="Register your organization and administrator account. Workspace jurisdiction is recorded during setup.">
    <div class="auth-heading"><span class="eyebrow">GET STARTED</span><h1>Create your workspace</h1><p>Enter your organization and administrator details.</p></div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><p class="fw-semibold mb-1">Review the highlighted fields</p><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('register.store') }}" class="auth-form">@csrf
        <div class="auth-form-grid">
            <div class="mb-3"><label class="form-label" for="register-name">Your full name</label><input class="form-control" id="register-name" name="name" value="{{ old('name') }}" autocomplete="name" required>@error('name')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-organization">Organization name</label><input class="form-control" id="register-organization" name="organization_name" value="{{ old('organization_name') }}" autocomplete="organization" required>@error('organization_name')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-country">Organization country code</label><input class="form-control text-uppercase" id="register-country" name="country_code" value="{{ old('country_code') }}" minlength="2" maxlength="2" pattern="[A-Za-z]{2}" autocapitalize="characters" autocomplete="country" aria-describedby="register-country-help" required><small class="form-text" id="register-country-help">Two-letter ISO 3166-1 country code.</small>@error('country_code')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-framework">Regulatory framework <span class="text-muted fw-normal">Optional</span></label><input class="form-control" id="register-framework" name="regulatory_framework" value="{{ old('regulatory_framework') }}" maxlength="120">@error('regulatory_framework')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-entity-type">Organization type <span class="text-muted fw-normal">Optional</span></label><input class="form-control" id="register-entity-type" name="entity_type" value="{{ old('entity_type') }}" maxlength="80">@error('entity_type')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-email">Business email</label><input class="form-control" id="register-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-password">Password</label><input class="form-control" id="register-password" type="password" name="password" autocomplete="new-password" required>@error('password')<div class="error mt-1">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="register-password-confirmation">Confirm password</label><input class="form-control" id="register-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
        </div>
        <button class="btn btn-primary w-100 mt-2" type="submit">Create workspace</button>
    </form>
    <p class="auth-form-links mb-0">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
</x-auth-shell>
@endsection
