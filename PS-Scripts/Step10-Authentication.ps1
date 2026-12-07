
$ErrorActionPreference = "Stop"

$Root = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
Set-Location $Root

function Write-PhpFile {
    param([string]$Path, [string]$Content)

    $Directory = Split-Path $Path -Parent
    if (!(Test-Path $Directory)) {
        New-Item -ItemType Directory -Path $Directory -Force | Out-Null
    }

    [System.IO.File]::WriteAllText(
        $Path,
        $Content,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CREATING AUTHENTICATION CONTROLLERS ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\Auth\LoginController.php" @'
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The supplied credentials are incorrect.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
'@

Write-PhpFile "$Root\app\Http\Controllers\Auth\RegisterController.php" @'
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'organization_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $baseSlug = Str::slug($validated['organization_name']);
            $slug = $baseSlug;
            $counter = 1;

            while (Organization::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $organization = Organization::create([
                'name' => $validated['organization_name'],
                'slug' => $slug,
                'country_code' => 'AE',
                'status' => 'active',
                'created_by' => $user->id,
            ]);

            $organization->users()->attach($user->id, [
                'role' => 'organization_admin',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
'@

Write-Host "`n=== CREATING DASHBOARD CONTROLLER ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\DashboardController.php" @'
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $organizations = $user->organizations()
            ->wherePivot('status', 'active')
            ->get();

        return view('dashboard', compact('user', 'organizations'));
    }
}
'@

Write-Host "`n=== CREATING AUTHENTICATION VIEWS ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\layouts\app.blade.php" @'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SmartMLRO')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, Arial, sans-serif;
            background: #f3f5f8;
            color: #182230;
        }
        .topbar {
            background: #111c2e;
            color: white;
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand { font-size: 21px; font-weight: 700; letter-spacing: .3px; }
        .container { max-width: 1100px; margin: 45px auto; padding: 0 20px; }
        .card {
            background: white;
            border: 1px solid #e2e7ef;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 5px 20px rgba(20,35,55,.04);
        }
        .auth-card { max-width: 470px; margin: 35px auto; }
        h1 { font-size: 27px; margin-top: 0; }
        h2 { font-size: 19px; }
        .muted { color: #697586; }
        label { display: block; font-weight: 600; margin: 17px 0 7px; }
        input {
            width: 100%; padding: 12px 13px; border: 1px solid #ccd4df;
            border-radius: 7px; font-size: 15px;
        }
        button, .button {
            display: inline-block; border: 0; border-radius: 7px;
            padding: 12px 18px; background: #e58b27; color: white;
            font-weight: 700; cursor: pointer; text-decoration: none;
        }
        .full { width: 100%; margin-top: 22px; }
        .error { color: #bd3434; font-size: 13px; margin-top: 5px; }
        .organization {
            padding: 18px; border: 1px solid #e1e6ee;
            border-radius: 9px; margin-top: 15px;
        }
        .nav-actions { display: flex; gap: 15px; align-items: center; }
        .nav-actions form { margin: 0; }
        .nav-actions button { padding: 8px 13px; }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">SmartMLRO</div>
    @auth
        <div class="nav-actions">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Sign out</button>
            </form>
        </div>
    @endauth
</header>

<main class="container">
    @yield('content')
</main>
</body>
</html>
'@

Write-PhpFile "$Root\resources\views\auth\login.blade.php" @'
@extends('layouts.app')

@section('title', 'Sign in | SmartMLRO')

@section('content')
<div class="card auth-card">
    <h1>Welcome back</h1>
    <p class="muted">Sign in to your SmartMLRO workspace.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label>Email address</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label>Password</label>
        <input type="password" name="password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label style="font-weight:400">
            <input type="checkbox" name="remember" value="1" style="width:auto">
            Remember me
        </label>

        <button class="full" type="submit">Sign in</button>
    </form>

    <p class="muted">New to SmartMLRO?
        <a href="{{ route('register') }}">Create an account</a>
    </p>
</div>
@endsection
'@

Write-PhpFile "$Root\resources\views\auth\register.blade.php" @'
@extends('layouts.app')

@section('title', 'Create workspace | SmartMLRO')

@section('content')
<div class="card auth-card">
    <h1>Create your workspace</h1>
    <p class="muted">Register your organization and administrator account.</p>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <label>Your full name</label>
        <input name="name" value="{{ old('name') }}" required>
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label>Organization name</label>
        <input name="organization_name" value="{{ old('organization_name') }}" required>
        @error('organization_name') <div class="error">{{ $message }}</div> @enderror

        <label>Business email</label>
        <input type="email" name="email" value="{{ old('email') }}" required>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label>Password</label>
        <input type="password" name="password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label>Confirm password</label>
        <input type="password" name="password_confirmation" required>

        <button class="full" type="submit">Create workspace</button>
    </form>

    <p class="muted">Already registered?
        <a href="{{ route('login') }}">Sign in</a>
    </p>
</div>
@endsection
'@

Write-PhpFile "$Root\resources\views\dashboard.blade.php" @'
@extends('layouts.app')

@section('title', 'Dashboard | SmartMLRO')

@section('content')
<h1>Compliance workspace</h1>
<p class="muted">Welcome, {{ $user->name }}. Your SmartMLRO workspace is ready.</p>

<div class="card">
    <h2>Your organizations</h2>

    @forelse($organizations as $organization)
        <div class="organization">
            <strong>{{ $organization->name }}</strong>
            <p class="muted">
                {{ $organization->country_code }} ·
                {{ ucfirst(str_replace('_', ' ', $organization->pivot->role)) }}
            </p>
            <span class="muted">Status: {{ $organization->status }}</span>
        </div>
    @empty
        <p>No active organization memberships found.</p>
    @endforelse
</div>

<div class="card" style="margin-top:20px">
    <h2>Compliance operations</h2>
    <p class="muted">
        Screening, KYC reviews, risk assessments and investigations
        will be available as these modules are developed.
    </p>
</div>
@endsection
'@

Write-Host "`n=== REGISTERING AUTHENTICATION ROUTES ===" -ForegroundColor Cyan

$routesPath = "$Root\routes\web.php"
$routes = [System.IO.File]::ReadAllText($routesPath)

if ($routes -notmatch "SMARTMLRO_AUTH_ROUTES") {
    $routeBlock = @'

// SMARTMLRO_AUTH_ROUTES
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::redirect('/', '/dashboard');
'@

    [System.IO.File]::AppendAllText(
        $routesPath,
        $routeBlock,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CLEARING ROUTE AND VIEW CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== AUTHENTICATION FOUNDATION CREATED ===" -ForegroundColor Green
