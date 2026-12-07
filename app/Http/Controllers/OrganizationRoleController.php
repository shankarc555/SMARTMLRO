<?php

namespace App\Http\Controllers;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\OrganizationCustomRole;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationRoleController extends Controller
{
    public function index(Request $request, OrganizationPermissionService $permissions)
    {
        $organization = $request->attributes->get('currentOrganization');
        $roles = OrganizationCustomRole::where('organization_id', $organization->id)->orderBy('name')->get();
        $roles->each(function (OrganizationCustomRole $role): void {
            $role->member_count = DB::table('organization_user')
                ->where('organization_id', $role->organization_id)->where('role', $role->role_key)->count();
            $role->active_member_count = DB::table('organization_user')
                ->where('organization_id', $role->organization_id)
                ->where('role', $role->role_key)->where('status', 'active')->count();
            $role->pending_invitation_count = DB::table('organization_invitations')
                ->where('organization_id', $role->organization_id)->where('role', $role->role_key)
                ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count();
        });

        $assignablePermissions = $permissions->assignablePermissionCatalog();
        $permissionGroups = collect($assignablePermissions)->groupBy(fn (string $permission): string => match (true) {
            str_starts_with($permission, 'customers.') => 'Customer due diligence',
            str_starts_with($permission, 'ownership.') => 'Ownership',
            str_starts_with($permission, 'risk.'), str_starts_with($permission, 'edd.') => 'Risk and EDD',
            str_starts_with($permission, 'screening.') => 'Screening',
            str_starts_with($permission, 'cases.') => 'Cases',
            str_starts_with($permission, 'governance.'), str_starts_with($permission, 'compliance.policy.') => 'Governance',
            str_starts_with($permission, 'reports.'), str_starts_with($permission, 'audit.') => 'Reports and audit',
            default => 'Other access',
        });
        $roleActivity = ComplianceGovernanceAuditLog::with('user')
            ->where('organization_id', $organization->id)
            ->where('subject_type', 'organization_role')
            ->latest('created_at')->limit(100)->get();
        $oldPermissions = old('permissions', []);
        if (!is_array($oldPermissions)) $oldPermissions = [];

        return view('workspace.roles', compact('organization', 'roles', 'permissionGroups', 'roleActivity', 'oldPermissions'));
    }

    public function store(Request $request, OrganizationPermissionService $permissions)
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $this->validatedRole($request, $permissions, (int) $organization->id);

        $role = DB::transaction(function () use ($request, $organization, $data): OrganizationCustomRole {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $role = OrganizationCustomRole::create([
                'organization_id' => $organization->id,
                'role_key' => 'custom:' . Str::uuid(),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'permissions' => $data['permissions'],
                'created_by' => $request->user()->id,
            ]);
            $this->audit($organization->id, $request->user()->id, $role->id, 'organization_custom_role_created', $role);
            return $role;
        });

        return redirect()->route('workspace.roles')->with('success', $role->name . ' role created.');
    }

    public function update(Request $request, int $role, OrganizationPermissionService $permissions)
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $this->validatedRole($request, $permissions, (int) $organization->id, $role);

        DB::transaction(function () use ($request, $organization, $role, $data): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $record = OrganizationCustomRole::where('organization_id', $organization->id)->lockForUpdate()->findOrFail($role);
            $before = ['name' => $record->name, 'description' => $record->description, 'permissions' => $record->permissions ?? []];
            $record->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'permissions' => $data['permissions'],
            ]);
            $this->audit($organization->id, $request->user()->id, $record->id, 'organization_custom_role_updated', $record, $before);
        });

        return redirect()->route('workspace.roles')->with('success', 'Role permissions updated.');
    }

    public function destroy(Request $request, int $role)
    {
        $organization = $request->attributes->get('currentOrganization');
        DB::transaction(function () use ($request, $organization, $role): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $record = OrganizationCustomRole::where('organization_id', $organization->id)->lockForUpdate()->findOrFail($role);
            $inUse = DB::table('organization_user')->where('organization_id', $organization->id)->where('role', $record->role_key)->exists()
                || DB::table('organization_invitations')->where('organization_id', $organization->id)->where('role', $record->role_key)
                    ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->exists();
            if ($inUse) {
                throw ValidationException::withMessages(['role' => 'Reassign members and revoke or let pending invitations expire before deleting this role.']);
            }

            $this->audit($organization->id, $request->user()->id, $record->id, 'organization_custom_role_deleted', $record);
            $record->delete();
        });

        return redirect()->route('workspace.roles')->with('success', 'Role deleted.');
    }

    private function validatedRole(Request $request, OrganizationPermissionService $permissions, int $organizationId, ?int $ignoreId = null): array
    {
        $catalog = $permissions->assignablePermissionCatalog();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('organization_custom_roles', 'name')
                ->where('organization_id', $organizationId)->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in($catalog)],
        ]);
        $validated['permissions'] = array_values(array_unique($validated['permissions']));
        sort($validated['permissions']);
        return $validated;
    }

    private function audit(int $organizationId, int $userId, int $roleId, string $action, OrganizationCustomRole $role, ?array $before = null): void
    {
        $metadata = [
            'name' => $role->name,
            'permissions' => $role->permissions ?? [],
        ];
        if ($before !== null) $metadata['before'] = $before;

        ComplianceGovernanceAuditLog::create([
            'organization_id' => $organizationId,
            'subject_type' => 'organization_role',
            'subject_id' => $roleId,
            'user_id' => $userId,
            'action' => $action,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
