<?php

namespace App\Services;

use App\Enums\OrganizationRole;
use App\Models\OrganizationCustomRole;

class OrganizationPermissionService
{
    private const RESERVED_CUSTOM_PERMISSIONS = [
        'organization.manage',
        'members.manage',
        'workspace.manage',
        'integrations.approve',
        'integrations.revoke',
        'risk.methodology.manage',
        'kyc.approve',
        'ownership.review',
        'risk.approve',
        'screening.decide',
        'cases.approve',
        'governance.approve',
        'edd.waive',
    ];

    private const PERMISSIONS = [
        'organization.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
        ],
        'members.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
        ],
        'workspace.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
        ],
        'integrations.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'integrations.revoke' => [
            OrganizationRole::MLRO->value,
        ],
        'integrations.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.identity.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'customers.documents.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.documents.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'ownership.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'ownership.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'ownership.review' => [
            OrganizationRole::MLRO->value,
        ],
        'risk.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.create' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'customers.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'compliance.policy.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
        ],
        'governance.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'governance.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'governance.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'governance.sensitive_reports.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'kyc.review' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'kyc.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'screening.run' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'screening.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'screening.triage' => [
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'screening.decide' => [
            OrganizationRole::MLRO->value,
        ],
        'cases.investigate' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'cases.assign' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
        'cases.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'cases.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'risk.assess' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'risk.approve' => [
            OrganizationRole::MLRO->value,
        ],
        'risk.methodology.manage' => [
            OrganizationRole::MLRO->value,
        ],
        'edd.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
        'edd.waive' => [
            OrganizationRole::MLRO->value,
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
        return $this->allowsInOrganization($role, $permission, $this->currentOrganizationId());
    }

    public function allowsInOrganization(string $role, string $permission, ?int $organizationId): bool
    {
        if (in_array($role, array_column(OrganizationRole::cases(), 'value'), true)) {
            return in_array($role, self::PERMISSIONS[$permission] ?? [], true);
        }

        return $organizationId !== null
            && in_array($permission, $this->customRolePermissions($role, $organizationId), true);
    }

    public function permissionsFor(string $role): array
    {
        if (!in_array($role, array_column(OrganizationRole::cases(), 'value'), true)) {
            return $this->customRolePermissions($role);
        }

        $permissions = [];

        foreach (self::PERMISSIONS as $permission => $roles) {
            if (in_array($role, $roles, true)) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    public function allRoles(?int $organizationId = null): array
    {
        $roles = array_column(OrganizationRole::cases(), 'value');
        $organizationId ??= $this->currentOrganizationId();

        if ($organizationId) {
            $roles = array_merge($roles, OrganizationCustomRole::where('organization_id', $organizationId)
                ->orderBy('name')->pluck('role_key')->all());
        }

        return $roles;
    }

    /** @return array<string, string> */
    public function assignableRoles(?int $organizationId = null): array
    {
        $roles = [];
        foreach (OrganizationRole::cases() as $role) {
            if ($role !== OrganizationRole::ORGANIZATION_ADMIN) {
                $roles[$role->value] = $this->standardRoleName($role->value);
            }
        }

        $organizationId ??= $this->currentOrganizationId();
        if ($organizationId) {
            foreach (OrganizationCustomRole::where('organization_id', $organizationId)->orderBy('name')->get(['role_key', 'name']) as $customRole) {
                $roles[$customRole->role_key] = $customRole->name;
            }
        }

        return $roles;
    }

    /** @return list<string> */
    public function assignablePermissionCatalog(): array
    {
        return array_values(array_diff(array_keys(self::PERMISSIONS), self::RESERVED_CUSTOM_PERMISSIONS));
    }

    public function roleName(string $role, ?int $organizationId = null): string
    {
        $standardRoles = array_column(OrganizationRole::cases(), 'value');
        if (in_array($role, $standardRoles, true)) {
            return $this->standardRoleName($role);
        }

        $organizationId ??= $this->currentOrganizationId();
        if ($organizationId) {
            $name = OrganizationCustomRole::where('organization_id', $organizationId)
                ->where('role_key', $role)->value('name');
            if (is_string($name)) return $name;
        }

        return 'Unavailable role';
    }

    private function customRolePermissions(string $role, ?int $organizationId = null): array
    {
        if (!str_starts_with($role, 'custom:')) return [];

        $organizationId ??= $this->currentOrganizationId();
        if (!$organizationId) return [];

        $cache = request()->attributes->get('customRolePermissionSets', []);
        $cacheKey = $organizationId . ':' . $role;
        if (array_key_exists($cacheKey, $cache)) return $cache[$cacheKey];

        $permissions = OrganizationCustomRole::where('organization_id', $organizationId)
            ->where('role_key', $role)->value('permissions');
        if (is_string($permissions)) $permissions = json_decode($permissions, true);
        $permissions = is_array($permissions) ? array_values(array_intersect(
            $permissions,
            $this->assignablePermissionCatalog()
        )) : [];

        $cache[$cacheKey] = $permissions;
        request()->attributes->set('customRolePermissionSets', $cache);

        return $permissions;
    }

    private function currentOrganizationId(): ?int
    {
        $organization = request()->attributes->get('currentOrganization');
        if ($organization) return (int) $organization->id;

        $request = request();
        $organizationId = $request->hasSession() ? $request->session()->get('active_organization_id') : null;
        $user = $request->user();
        if (!$organizationId || !$user) return null;

        return $user->organizations()
            ->where('organizations.id', $organizationId)
            ->where('organizations.status', 'active')
            ->wherePivot('status', 'active')
            ->exists() ? (int) $organizationId : null;
    }

    private function standardRoleName(string $role): string
    {
        return match ($role) {
            'organization_admin' => 'Organization Admin',
            'mlro' => 'MLRO',
            'compliance_officer' => 'Compliance Officer',
            'analyst' => 'Analyst',
            'auditor' => 'Auditor',
            'read_only' => 'Read Only',
            default => 'Unavailable role',
        };
    }
}
