<?php

namespace App\Http\Controllers;

use App\Models\OrganizationInvitation;
use App\Services\OrganizationEntitlementService;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;

class OrganizationManagementController extends Controller
{
    public function index(
        Request $request,
        OrganizationPermissionService $permissions,
        OrganizationEntitlementService $entitlements,
    ) {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $role = (string) $request->attributes->get('organizationRole');
        $can = fn (string $permission, ?string $feature = null): bool =>
            $permissions->allows($role, $permission)
            && ($feature === null || $entitlements->allows($organizationId, $feature));

        $settings = array_values(array_filter([
            $this->card('Organization profile', 'Maintain the legal and operating profile for this workspace.', 'workspace.profile', 'organization.manage', null, 'Organization', $can),
            $this->card('Users and roles', 'Invite teammates and manage organization memberships.', 'workspace.members', 'members.manage', null, 'Access and membership', $can),
            $this->card('Custom roles', 'Create organization roles from a controlled set of module permissions.', 'workspace.roles', 'members.manage', null, 'Access and membership', $can),
            $this->card('My role and permissions', 'Review the permissions attached to your organization role.', 'workspace.permissions', 'integrations.view', null, 'Access and membership', $can),
            $this->card('Provider integrations', 'Review external data scope, setup, and organization consent.', 'workspace.integrations', 'integrations.view', null, 'Compliance controls', $can),
            $this->card('Risk methodology', 'Configure versioned risk factors, weights, and rating boundaries.', 'workspace.risk-methodology', 'risk.methodology.manage', null, 'Compliance controls', $can),
            $this->card('Case workflow defaults', 'Set intake assignments, response targets, and sequential investigator stages for new cases.', 'workspace.case-workflows', 'workspace.manage', 'case_management', 'Compliance controls', $can),
            $this->card('Organization modules', 'Review enabled workspace modules and subscription status.', 'workspace.subscription', 'workspace.manage', null, 'Subscription and usage', $can),
        ]));

        if ($request->user()->is_platform_admin) {
            $settings[] = [
                'section' => 'Platform administration',
                'title' => 'Platform administration',
                'description' => 'Manage tenant status, subscriptions, seats, and module entitlements.',
                'route' => 'platform.organizations.index',
            ];
        }

        $settingsBySection = collect($settings)->groupBy('section');

        $subscription = $organization->subscription;
        $enabledModules = is_array($subscription?->features) ? count($subscription->features) : 0;

        return view('workspace.management', [
            'organization' => $organization,
            'role' => $role,
            'activeMembers' => $organization->users()->wherePivot('status', 'active')->count(),
            'pendingInvitations' => OrganizationInvitation::where('organization_id', $organizationId)
                ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
            'enabledModules' => $enabledModules,
            'subscriptionStatus' => $subscription?->status ?? 'unprovisioned',
            'settingsBySection' => $settingsBySection,
        ]);
    }

    private function card(string $title, string $description, string $route, string $permission, ?string $feature, string $section, callable $can): ?array
    {
        return $can($permission, $feature) ? compact('title', 'description', 'route', 'section') : null;
    }
}
