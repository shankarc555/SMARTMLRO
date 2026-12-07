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
        $roles = $permissions->allRoles();
        $matrix = [];
        $catalog = [];
        foreach ($roles as $availableRole) {
            $matrix[$availableRole] = $permissions->permissionsFor($availableRole);
            $catalog = array_merge($catalog, $matrix[$availableRole]);
        }
        $catalog = array_values(array_unique($catalog));
        $roleNames = collect($roles)->mapWithKeys(fn (string $availableRole): array => [
            $availableRole => $permissions->roleName($availableRole, (int) $request->attributes->get('currentOrganization')->id),
        ])->all();

        return view('workspace.permissions', [
            'organization' => $request->attributes->get('currentOrganization'),
            'role' => $role,
            'permissions' => $permissions->permissionsFor($role),
            'roles' => $roles,
            'matrix' => $matrix,
            'roleNames' => $roleNames,
            'permissionCatalog' => $catalog,
        ]);
    }
}
