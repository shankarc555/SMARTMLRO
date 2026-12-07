<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationSubscription;
use App\Models\User;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class OrganizationInvitationController extends Controller
{
    public function show(Request $request, string $token, OrganizationPermissionService $permissions)
    {
        $invitation = $this->activeInvitation($token);
        $existingAccount = User::where('email', $invitation->email)->exists();

        if ($request->user()) {
            abort_unless(
                mb_strtolower($request->user()->email) === mb_strtolower($invitation->email),
                403,
                'Sign in using the email address that received this invitation.'
            );
        } elseif ($existingAccount) {
            $request->session()->put('url.intended', route('invitations.show', $token));
        }

        $roleLabel = $permissions->roleName($invitation->role, (int) $invitation->organization_id);
        return view('auth.invitation', compact('invitation', 'token', 'existingAccount', 'roleLabel'));
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->activeInvitation($token);
        $currentUser = $request->user();

        if ($currentUser) {
            abort_unless(
                mb_strtolower($currentUser->email) === mb_strtolower($invitation->email),
                403,
                'Sign in using the email address that received this invitation.'
            );
            $validated = [];
        } else {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(10)],
                'email' => ['required', 'email', 'same:invited_email', 'unique:users,email'],
                'invited_email' => ['required', 'email'],
            ]);
            abort_unless(
                mb_strtolower($validated['email']) === mb_strtolower($invitation->email),
                403,
                'The account email does not match this invitation.'
            );
        }

        [$user, $organization] = DB::transaction(function () use ($request, $token, $currentUser, $validated): array {
            $tokenHash = hash('sha256', $token);
            $invitationPreview = OrganizationInvitation::where('token_hash', $tokenHash)->firstOrFail();
            $organization = Organization::whereKey($invitationPreview->organization_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();
            $invitation = OrganizationInvitation::where('token_hash', $tokenHash)
                ->lockForUpdate()->firstOrFail();
            if ($invitation->accepted_at || $invitation->revoked_at || $invitation->expires_at->isPast()) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available. Ask the organization administrator to send a new one.']);
            }
            if ((int) $invitation->organization_id !== (int) $organization->id) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is no longer available.']);
            }
            $user = $currentUser ?? User::create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
            ]);

            if (mb_strtolower($user->email) !== mb_strtolower($invitation->email)) {
                throw ValidationException::withMessages(['email' => 'The signed-in account does not match this invitation.']);
            }

            $subscription = OrganizationSubscription::where('organization_id', $organization->id)
                ->lockForUpdate()->first();
            $membership = $organization->users()->where('users.id', $user->id)->first();
            $needsSeat = !$membership || $membership->pivot->status !== 'active';
            if ($needsSeat && $subscription?->seat_limit !== null) {
                $activeSeats = $organization->users()->wherePivot('status', 'active')->count();
                $otherPendingInvitations = OrganizationInvitation::where('organization_id', $organization->id)
                    ->whereKeyNot($invitation->id)->whereNull('accepted_at')->whereNull('revoked_at')
                    ->where('expires_at', '>', now())->count();
                if ($activeSeats + $otherPendingInvitations >= $subscription->seat_limit) {
                    throw ValidationException::withMessages(['invitation' => 'The organization has reached its recorded seat limit. Contact its administrator.']);
                }
            }

            if ($membership) {
                $organization->users()->updateExistingPivot($user->id, [
                    'role' => $invitation->role,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            } else {
                $organization->users()->attach($user->id, [
                    'role' => $invitation->role,
                    'status' => 'active',
                    'invited_at' => $invitation->created_at,
                    'joined_at' => now(),
                ]);
            }

            $invitation->update(['accepted_at' => now()]);
            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organization->id,
                'subject_type' => 'member',
                'subject_id' => $user->id,
                'user_id' => $user->id,
                'action' => 'organization_invitation_accepted',
                'metadata' => json_encode(['role' => $invitation->role]),
                'created_at' => now(),
            ]);

            return [$user, $organization];
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_organization_id', $organization->id);

        return redirect()->route('dashboard')->with('success', 'Invitation accepted. You now have access to the organization workspace.');
    }

    private function activeInvitation(string $token): OrganizationInvitation
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token) === 1, 404);

        $invitation = OrganizationInvitation::with('organization')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        abort_unless(
            !$invitation->accepted_at
                && !$invitation->revoked_at
                && !$invitation->expires_at->isPast()
                && $invitation->organization?->status === 'active',
            410,
            'This invitation has expired or is no longer active.'
        );

        return $invitation;
    }
}
