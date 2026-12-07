<?php

namespace App\Http\Middleware;

use App\Services\OrganizationPermissionService;
use App\Services\OrganizationEntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationPermission
{
    public function __construct(
        private OrganizationPermissionService $permissions,
        private OrganizationEntitlementService $entitlements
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

        $feature = match (true) {
            $permission === 'integrations.approve' => match ($request->route('service')) {
                'screening' => 'screening',
                'ai_copilot' => 'case_management',
                default => null,
            },
            str_starts_with($permission, 'customers.documents.') => 'kyc_documents',
            str_starts_with($permission, 'customers.') => 'kyc',
            str_starts_with($permission, 'ownership.') => 'ownership',
            str_starts_with($permission, 'risk.'), str_starts_with($permission, 'edd.') => 'risk_edd',
            str_starts_with($permission, 'screening.') => 'screening',
            str_starts_with($permission, 'cases.') => 'case_management',
            str_starts_with($permission, 'governance.'), str_starts_with($permission, 'compliance.policy.') => 'governance',
            $permission === 'audit.view' => 'reports',
            $permission === 'reports.view' => 'reports',
            default => null,
        };
        if ($feature !== null) {
            if (!$this->entitlements->allows((int) $organization->id, $feature)) {
                abort(403, 'This organization subscription does not include the requested module.');
            }
        }

        return $next($request);
    }
}
