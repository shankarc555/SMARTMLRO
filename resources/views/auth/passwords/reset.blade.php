@extends('layouts.app')

@section('title', 'Choose a new password | SmartMLRO')

@section('content')
<x-auth-shell eyebrow="ACCOUNT RECOVERY" headline="Choose a strong, private password." description="Reset your credentials to restore access to your organization workspace.">
    <div class="auth-heading"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Choose a new password</h1><p>Use a password with at least 10 characters.</p></div>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.update', $token) }}" class="auth-form">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3"><label class="form-label" for="reset-email">Email address</label><input class="form-control" id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></div>
        <div class="mb-3"><label class="form-label" for="new-password">New password</label><input class="form-control" id="new-password" type="password" name="password" autocomplete="new-password" minlength="10" required></div>
        <div class="mb-3"><label class="form-label" for="new-password-confirmation">Confirm new password</label><input class="form-control" id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></div>
        <button class="btn btn-primary w-100" type="submit">Reset password</button>
    </form>
    <p class="auth-form-links mb-0"><a href="{{ route('login') }}">Back to sign in</a></p>
</x-auth-shell>
@endsection
