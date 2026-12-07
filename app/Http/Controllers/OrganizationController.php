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
            ->where('organizations.status', 'active')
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
