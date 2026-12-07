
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

Write-Host "`n=== DEFINING ORGANIZATION ROLES ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Enums\OrganizationRole.php" @'
<?php

namespace App\Enums;

enum OrganizationRole: string
{
    case ORGANIZATION_ADMIN = 'organization_admin';
    case MLRO = 'mlro';
    case COMPLIANCE_OFFICER = 'compliance_officer';
    case ANALYST = 'analyst';
    case AUDITOR = 'auditor';
    case READ_ONLY = 'read_only';
}
'@

Write-Host "`n=== CREATING PERMISSION SERVICE ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Services\OrganizationPermissionService.php" @'
<?php

namespace App\Services;

use App\Enums\OrganizationRole;

class OrganizationPermissionService
{
    private const PERMISSIONS = [
        'organization.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
        ],
        'members.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
        ],
        'compliance.policy.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
        ],
        'kyc.review' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'screening.run' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'cases.investigate' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'cases.assign' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'cases.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'risk.assess' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'reports.view' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'audit.view' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::AUDITOR->value,
        ],
    ];

    public function allows(string $role, string $permission): bool
    {
        return in_array(
            $role,
            self::PERMISSIONS[$permission] ?? [],
            true
        );
    }

    public function permissionsFor(string $role): array
    {
        $permissions = [];

        foreach (self::PERMISSIONS as $permission => $roles) {
            if (in_array($role, $roles, true)) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    public function allRoles(): array
    {
        return array_column(OrganizationRole::cases(), 'value');
    }
}
'@

Write-Host "`n=== CREATING PERMISSION MIDDLEWARE ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Middleware\EnsureOrganizationPermission.php" @'
<?php

namespace App\Http\Middleware;

use App\Services\OrganizationPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationPermission
{
    public function __construct(
        private OrganizationPermissionService $permissions
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $organization = $request->attributes->get('currentOrganization');
        $role = $request->attributes->get('organizationRole');

        if (!$organization || !$role) {
            abort(403, 'Organization context is required.');
        }

        if (!$this->permissions->allows($role, $permission)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
'@

Write-Host "`n=== CREATING PERMISSIONS CONTROLLER ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\OrganizationPermissionController.php" @'
<?php

namespace App\Http\Controllers;

use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;

class OrganizationPermissionController extends Controller
{
    public function index(
        Request $request,
        OrganizationPermissionService $permissions
    ) {
        $role = $request->attributes->get('organizationRole');

        return view('workspace.permissions', [
            'organization' => $request->attributes->get('currentOrganization'),
            'role' => $role,
            'permissions' => $permissions->permissionsFor($role),
        ]);
    }
}
'@

Write-Host "`n=== CREATING PERMISSIONS VIEW ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\workspace\permissions.blade.php" @'
@extends('layouts.app')

@section('title', 'Role & Permissions | SmartMLRO')

@section('content')
<h1>Role & Permissions</h1>
<p class="muted">{{ $organization->name }}</p>

<div class="card">
    <h2>Your organization role</h2>
    <p><strong>{{ ucfirst(str_replace('_', ' ', $role)) }}</strong></p>

    <h2 style="margin-top:25px">Available permissions</h2>

    @forelse($permissions as $permission)
        <div class="organization">
            <strong>{{ ucfirst(str_replace('.', ' / ', $permission)) }}</strong>
            <span class="muted"> — Granted</span>
        </div>
    @empty
        <p>No permissions assigned.</p>
    @endforelse
</div>
@endsection
'@

Write-Host "`n=== REGISTERING PERMISSION ROUTE ===" -ForegroundColor Cyan

$routesPath = "$Root\routes\web.php"
$routes = [System.IO.File]::ReadAllText($routesPath)

if ($routes -notmatch "SMARTMLRO_PERMISSION_ROUTES") {
    $routeBlock = @'

// SMARTMLRO_PERMISSION_ROUTES
use App\Http\Controllers\OrganizationPermissionController;
use App\Http\Middleware\EnsureOrganizationPermission;

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureOrganizationAccess::class,
])->group(function () {
    Route::get('/workspace/permissions', [
        OrganizationPermissionController::class,
        'index'
    ])->name('workspace.permissions');
});
'@

    [System.IO.File]::AppendAllText(
        $routesPath,
        $routeBlock,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== STEP 12 COMPLETE ===" -ForegroundColor Green
