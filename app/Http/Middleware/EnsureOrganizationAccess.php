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

        $limitedConsentRoute = in_array($request->route()?->getName(), [
            'workspace.integrations',
            'workspace.integrations.revoke',
        ], true);
        if ($membership->status !== 'active' && !$limitedConsentRoute) {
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
