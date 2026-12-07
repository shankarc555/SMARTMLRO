@extends('layouts.app')

@section('title', 'Sign in | SmartMLRO')

@section('content')
<x-auth-shell eyebrow="ACCOUNT ACCESS" headline="Your compliance workspace, ready when you are." description="Sign in to continue your organization’s customer due diligence and review work.">
    <div class="auth-heading"><span class="eyebrow">SIGN IN</span><h1>Welcome back</h1><p>Use your account credentials to continue.</p></div>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-warning" role="status">{{ session('error') }}</div>@endif
    <form method="POST" action="{{ route('login.store') }}" class="auth-form">@csrf
        <div class="mb-3"><label class="form-label" for="login-email">Email address</label><input class="form-control" id="login-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>@error('email')<div class="error mt-1" role="alert">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="login-password">Password</label><input class="form-control" id="login-password" type="password" name="password" autocomplete="current-password" required>@error('password')<div class="error mt-1" role="alert">{{ $message }}</div>@enderror</div>
        <label class="form-check auth-remember"><input class="form-check-input" type="checkbox" name="remember" value="1" @checked(old('remember'))><span class="form-check-label">Remember me</span></label>
        <button class="btn btn-primary w-100 mt-3" type="submit">Sign in</button>
    </form>
    <div class="auth-form-links"><a href="{{ route('password.request') }}">Forgot your password?</a><span>New to SmartMLRO? <a href="{{ route('register') }}">Create an account</a></span></div>
</x-auth-shell>
@endsection
