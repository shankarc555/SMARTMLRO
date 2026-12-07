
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
        $Content.TrimStart([char]13, [char]10),
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CREATING MEMBER MANAGEMENT CONTROLLER ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\OrganizationMemberController.php" @'
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationMemberController extends Controller
{
    private const ASSIGNABLE_ROLES = [
        'mlro',
        'compliance_officer',
        'analyst',
        'auditor',
        'read_only',
    ];

    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        $members = $organization->users()
            ->orderBy('name')
            ->get();

        return view('workspace.members', compact('organization', 'members'));
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($organization->users()->where('users.id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This user is already a member of this organization.',
            ]);
        }

        $organization->users()->attach($user->id, [
            'role' => $validated['role'],
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return redirect()->route('workspace.members')
            ->with('success', 'Organization member added successfully.');
    }

    public function update(Request $request, int $userId)
    {
        $organization = $request->attributes->get('currentOrganization');
        $actor = $request->user();

        if ((int) $actor->id === $userId) {
            throw ValidationException::withMessages([
                'member' => 'You cannot change your own organization membership here.',
            ]);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $memberExists = $organization->users()
            ->where('users.id', $userId)
            ->exists();

        if (!$memberExists) {
            abort(404, 'Organization member not found.');
        }

        $organization->users()->updateExistingPivot($userId, [
            'role' => $validated['role'],
            'status' => $validated['status'],
            'joined_at' => $validated['status'] === 'active' ? now() : null,
        ]);

        return redirect()->route('workspace.members')
            ->with('success', 'Member details updated successfully.');
    }
}
'@

Write-Host "`n=== CREATING MEMBER MANAGEMENT VIEW ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\workspace\members.blade.php" @'
@extends('layouts.app')

@section('title', 'Organization Members | SmartMLRO')

@section('content')
<h1>Organization members</h1>
<p class="muted">{{ $organization->name }}</p>

@if(session('success'))
    <div class="card" style="margin-bottom:15px">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="card" style="margin-bottom:15px">
        @foreach($errors->all() as $error)
            <p class="error">{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="card">
    <h2>Add an existing SmartMLRO user</h2>
    <p class="muted">The user must already have a SmartMLRO account.</p>

    <form method="POST" action="{{ route('workspace.members.store') }}">
        @csrf

        <label>Registered email address</label>
        <input type="email" name="email" value="{{ old('email') }}" required>

        <label>Organization role</label>
        <select name="role" required>
            <option value="">Select a role</option>
            <option value="mlro">MLRO</option>
            <option value="compliance_officer">Compliance Officer</option>
            <option value="analyst">Analyst</option>
            <option value="auditor">Auditor</option>
            <option value="read_only">Read Only</option>
        </select>

        <button type="submit" style="margin-top:18px">Add member</button>
    </form>
</div>

<div class="card" style="margin-top:20px">
    <h2>Current members ({{ $members->count() }})</h2>

    @forelse($members as $member)
        <div class="organization">
            <strong>{{ $member->name }}</strong>
            <p class="muted">{{ $member->email }}</p>

            <form method="POST"
                  action="{{ route('workspace.members.update', $member->id) }}">
                @csrf
                @method('PATCH')

                <label>Role</label>
                <select name="role" required>
                    @foreach([
                        'mlro' => 'MLRO',
                        'compliance_officer' => 'Compliance Officer',
                        'analyst' => 'Analyst',
                        'auditor' => 'Auditor',
                        'read_only' => 'Read Only'
                    ] as $value => $label)
                        <option value="{{ $value }}"
                            @selected($member->pivot->role === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <label>Membership status</label>
                <select name="status" required>
                    <option value="active"
                        @selected($member->pivot->status === 'active')>
                        Active
                    </option>
                    <option value="inactive"
                        @selected($member->pivot->status === 'inactive')>
                        Inactive
                    </option>
                </select>

                @if($member->id !== auth()->id())
                    <button type="submit" style="margin-top:15px">
                        Update member
                    </button>
                @else
                    <p class="muted">Your own membership cannot be changed here.</p>
                @endif
            </form>
        </div>
    @empty
        <p>No organization members found.</p>
    @endforelse
</div>
@endsection
'@

Write-Host "`n=== REGISTERING MEMBER ROUTES ===" -ForegroundColor Cyan

$routes = @'
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationPermissionController;
use App\Http\Controllers\OrganizationMemberController;
use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureOrganizationPermission;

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

        Route::middleware(EnsureOrganizationPermission::class . ':members.manage')
            ->group(function () {
                Route::get('/workspace/members', [
                    OrganizationMemberController::class, 'index'
                ])->name('workspace.members');

                Route::post('/workspace/members', [
                    OrganizationMemberController::class, 'store'
                ])->name('workspace.members.store');

                Route::patch('/workspace/members/{userId}', [
                    OrganizationMemberController::class, 'update'
                ])->whereNumber('userId')
                  ->name('workspace.members.update');
            });

        Route::get('/workspace/permissions', [
            OrganizationPermissionController::class, 'index'
        ])->name('workspace.permissions');
    });
});

Route::redirect('/', '/dashboard');
'@

[System.IO.File]::WriteAllText(
    "$Root\routes\web.php",
    $routes,
    (New-Object System.Text.UTF8Encoding($false))
)

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== STEP 13 COMPLETE ===" -ForegroundColor Green
