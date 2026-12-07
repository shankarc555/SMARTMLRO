@extends('layouts.app')

@section('title', 'Reset password | SmartMLRO')

@section('content')
<x-auth-shell eyebrow="ACCOUNT RECOVERY" headline="Get back to your workspace securely." description="Request password reset instructions for the email address linked to your SmartMLRO account.">
    <div class="auth-heading"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Reset your password</h1><p>Enter your account email. If it matches, we’ll send reset instructions.</p></div>
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="auth-form">@csrf
        <div class="mb-3"><label class="form-label" for="reset-email">Email address</label><input class="form-control" id="reset-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
        <button class="btn btn-primary w-100" type="submit">Send reset instructions</button>
    </form>
    <p class="auth-form-links mb-0"><a href="{{ route('login') }}">Back to sign in</a></p>
</x-auth-shell>
@endsection
