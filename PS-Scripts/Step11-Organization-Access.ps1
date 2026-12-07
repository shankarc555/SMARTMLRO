
$ErrorActionPreference = "Stop"

$Root = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
Set-Location $Root

function Write-PhpFile {
    param([string]$Path, [string]$Content)

    $Directory = Split-Path $Path -Parent
    if (!(Test-Path $Directory)) {
        New-Item -ItemType Directory -Path $Directory -Force | Out-Null
    }

    $Content = $Content.TrimStart([char]13, [char]10)
    [System.IO.File]::WriteAllText(
        $Path,
        $Content,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CREATING ORGANIZATION ACCESS MIDDLEWARE ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Middleware\EnsureOrganizationAccess.php" @'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Organization;

class EnsureOrganizationAccess
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $organizationId = $request->session()->get('active_organization_id');

        if (!$organizationId) {
            return redirect()->route('dashboard')
                ->with('error', 'Please select an organization first.');
        }

        $membership = $user->organizations()
            ->where('organizations.id', $organizationId)
            ->wherePivot('status', 'active')
            ->first();

        if (!$membership) {
            $request->session()->forget('active_organization_id');

            abort(403, 'You do not have access to this organization.');
        }

        if ($membership->status !== 'active') {
            abort(403, 'This organization is not active.');
        }

        if (!empty($roles) && !in_array($membership->pivot->role, $roles, true)) {
            abort(403, 'Your organization role does not permit this action.');
        }

        $request->attributes->set('currentOrganization', $membership);
        $request->attributes->set('organizationRole', $membership->pivot->role);

        return $next($request);
    }
}
'@

Write-Host "`n=== CREATING ORGANIZATION SWITCH CONTROLLER ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\OrganizationController.php" @'
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function switch(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer'],
        ]);

        $membership = $request->user()->organizations()
            ->where('organizations.id', $validated['organization_id'])
            ->wherePivot('status', 'active')
            ->first();

        if (!$membership) {
            abort(403, 'You are not an active member of this organization.');
        }

        $request->session()->put(
            'active_organization_id',
            $membership->id
        );

        return redirect()->route('dashboard')
            ->with('success', 'Organization switched successfully.');
    }
}
'@

Write-Host "`n=== UPDATING DASHBOARD CONTROLLER ===" -ForegroundColor Cyan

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

        $activeOrganizationId = $request->session()
            ->get('active_organization_id');

        $activeOrganization = $organizations->firstWhere(
            'id',
            $activeOrganizationId
        );

        return view('dashboard', compact(
            'user',
            'organizations',
            'activeOrganization'
        ));
    }
}
'@

Write-Host "`n=== UPDATING DASHBOARD VIEW ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\dashboard.blade.php" @'
@extends('layouts.app')

@section('title', 'Dashboard | SmartMLRO')

@section('content')
<h1>Compliance workspace</h1>
<p class="muted">Welcome, {{ $user->name }}.</p>

@if(session('success'))
    <div class="card" style="margin-bottom:15px">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="card" style="margin-bottom:15px">
        {{ session('error') }}
    </div>
@endif

<div class="card">
    <h2>Select organization</h2>

    @forelse($organizations as $organization)
        <div class="organization">
            <strong>{{ $organization->name }}</strong>
            <p class="muted">
                {{ $organization->country_code }} ·
                {{ ucfirst(str_replace('_', ' ', $organization->pivot->role)) }}
            </p>

            @if($activeOrganizationId = session('active_organization_id'))
                @if($activeOrganizationId == $organization->id)
                    <strong>Currently active</strong>
                @else
                    <form method="POST" action="{{ route('organizations.switch') }}">
                        @csrf
                        <input type="hidden" name="organization_id"
                               value="{{ $organization->id }}">
                        <button type="submit">Switch organization</button>
                    </form>
                @endif
            @else
                <form method="POST" action="{{ route('organizations.switch') }}">
                    @csrf
                    <input type="hidden" name="organization_id"
                           value="{{ $organization->id }}">
                    <button type="submit">Open workspace</button>
                </form>
            @endif
        </div>
    @empty
        <p>No active organization memberships found.</p>
    @endforelse
</div>

@if($activeOrganization)
    <div class="card" style="margin-top:20px">
        <h2>{{ $activeOrganization->name }}</h2>
        <p class="muted">Your active compliance workspace.</p>
        <p>
            Organization role:
            <strong>{{ ucfirst(str_replace('_', ' ', $activeOrganization->pivot->role)) }}</strong>
        </p>
        <a class="button" href="{{ route('workspace') }}">Open workspace</a>
    </div>
@endif
@endsection
'@

Write-Host "`n=== REGISTERING PROTECTED ROUTES ===" -ForegroundColor Cyan

$routesPath = "$Root\routes\web.php"
$routes = @'
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationController;
use App\Http\Middleware\EnsureOrganizationAccess;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::post('/organizations/switch', [OrganizationController::class, 'switch'])
        ->name('organizations.switch');

    Route::middleware(EnsureOrganizationAccess::class)->group(function () {
        Route::get('/workspace', function () {
            $organization = request()->attributes->get('currentOrganization');

            return view('workspace', compact('organization'));
        })->name('workspace');
    });
});

Route::redirect('/', '/dashboard');
'@

[System.IO.File]::WriteAllText(
    $routesPath,
    $routes,
    (New-Object System.Text.UTF8Encoding($false))
)

Write-Host "`n=== CREATING WORKSPACE VIEW ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\workspace.blade.php" @'
@extends('layouts.app')

@section('title', 'Organization Workspace | SmartMLRO')

@section('content')
<h1>{{ $organization->name }}</h1>
<p class="muted">Organization compliance workspace</p>

<div class="card">
    <h2>Workspace access verified</h2>
    <p>Your active organization membership has been validated.</p>
    <p>Organization: <strong>{{ $organization->name }}</strong></p>
    <p>Country: {{ $organization->country_code }}</p>
    <p>Role: {{ ucfirst(str_replace('_', ' ', request()->attributes->get('organizationRole'))) }}</p>
</div>
@endsection
'@

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== STEP 11 COMPLETE ===" -ForegroundColor Green
