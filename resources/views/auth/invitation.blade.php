@extends('layouts.app')

@section('title', 'Accept SmartMLRO invitation')

@section('content')
<x-auth-shell eyebrow="ORGANIZATION INVITATION" headline="Join your team’s compliance workspace." description="Accept the invitation to access organization-scoped customer and compliance workflows under your assigned role.">
    <div class="auth-heading"><span class="eyebrow">INVITATION</span><h1>Join {{ $invitation->organization->name }}</h1><p>You were invited as <strong>{{ $roleLabel }}</strong>. This invitation expires {{ $invitation->expires_at->format('d M Y, H:i T') }}.</p></div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @auth
        <div class="auth-account-note">Signed in as <strong>{{ auth()->user()->email }}</strong>.</div>
        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="auth-form">@csrf<button class="btn btn-primary w-100" type="submit">Accept invitation</button></form>
    @elseif($existingAccount)
        <div class="alert alert-info" role="status">An account already exists for <strong>{{ $invitation->email }}</strong>. Sign in with that address, then reopen this invitation link.</div>
        <a class="btn btn-primary w-100" href="{{ route('login') }}">Sign in</a>
    @else
        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="auth-form">@csrf
            <div class="mb-3"><label class="form-label" for="invite-name">Your full name</label><input class="form-control" id="invite-name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required></div>
            <div class="mb-3"><label class="form-label" for="invite-email">Invitation email</label><input class="form-control" id="invite-email" type="email" name="email" value="{{ $invitation->email }}" autocomplete="email" readonly><input type="hidden" name="invited_email" value="{{ $invitation->email }}"></div>
            <div class="mb-3"><label class="form-label" for="invite-password">Create password</label><input class="form-control" id="invite-password" type="password" name="password" autocomplete="new-password" minlength="10" required></div>
            <div class="mb-3"><label class="form-label" for="invite-password-confirmation">Confirm password</label><input class="form-control" id="invite-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></div>
            <button class="btn btn-primary w-100" type="submit">Create account and join</button>
        </form>
    @endif
</x-auth-shell>
@endsection
