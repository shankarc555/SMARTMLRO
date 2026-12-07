<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationCustomRole;
use App\Models\OrganizationSubscription;
use App\Models\ComplianceGovernanceAuditLog;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationMemberController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $permissionService = app(OrganizationPermissionService::class);
        $assignableRoles = $permissionService->assignableRoles((int) $organization->id);
        $roleLabels = ['organization_admin' => 'Organization Admin'] + $assignableRoles;
        $memberFilters = $request->validate([
            'member_search' => ['nullable', 'string', 'max:120'],
            'member_status' => ['nullable', Rule::in(['active', 'inactive'])],
            'member_role' => ['nullable', Rule::in(array_keys($roleLabels))],
            'member_sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'status_asc', 'role_asc'])],
        ]);
        $memberQuery = $organization->users();
        if (!empty($memberFilters['member_search'])) {
            $term = addcslashes(trim($memberFilters['member_search']), '%_\\');
            $memberQuery->where(fn ($query) => $query
                ->where('users.name', 'like', '%' . $term . '%')
                ->orWhere('users.email', 'like', '%' . $term . '%')
                ->orWhere('organization_user.display_name', 'like', '%' . $term . '%')
                ->orWhere('organization_user.job_title', 'like', '%' . $term . '%'));
        }
        if (!empty($memberFilters['member_status'])) $memberQuery->wherePivot('status', $memberFilters['member_status']);
        if (!empty($memberFilters['member_role'])) $memberQuery->wherePivot('role', $memberFilters['member_role']);
        $memberQuery = match ($memberFilters['member_sort'] ?? 'name_asc') {
            'name_desc' => $memberQuery->orderByDesc('users.name')->orderBy('users.id'),
            'status_asc' => $memberQuery->orderBy('organization_user.status')->orderBy('users.name')->orderBy('users.id'),
            'role_asc' => $memberQuery->orderBy('organization_user.role')->orderBy('users.name')->orderBy('users.id'),
            default => $memberQuery->orderBy('users.name')->orderBy('users.id'),
        };
        $members = $memberQuery->paginate(15, ['users.*'], 'members_page')->withQueryString();
        $members->getCollection()->each(function (User $member) use ($permissionService): void {
            $member->effective_permissions = $permissionService->permissionsFor((string) $member->pivot->role);
        });
        $activeMemberCount = $organization->users()->wherePivot('status', 'active')->count();

        $invitationFilters = $request->validate([
            'invitation_search' => ['nullable', 'string', 'max:255'],
            'invitation_sort' => ['nullable', Rule::in(['expiry_asc', 'expiry_desc', 'email_asc'])],
        ]);
        $invitationQuery = OrganizationInvitation::with('inviter')
            ->where('organization_id', $organization->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at');
        if (!empty($invitationFilters['invitation_search'])) {
            $term = addcslashes(trim($invitationFilters['invitation_search']), '%_\\');
            $invitationQuery->where('email', 'like', '%' . $term . '%');
        }
        $invitationQuery = match ($invitationFilters['invitation_sort'] ?? 'expiry_asc') {
            'expiry_desc' => $invitationQuery->orderByDesc('expires_at')->orderBy('id'),
            'email_asc' => $invitationQuery->orderBy('email')->orderBy('id'),
            default => $invitationQuery->orderBy('expires_at')->orderBy('id'),
        };
        $invitations = $invitationQuery->paginate(10, ['*'], 'invitations_page')->withQueryString();

        $activity = ComplianceGovernanceAuditLog::with('user')
            ->where('organization_id', $organization->id)
            ->whereIn('subject_type', ['member','invitation'])
            ->latest('created_at')->limit(100)->get();
        $subjectMemberIds = $activity->where('subject_type','member')->pluck('subject_id')->unique();
        $subjectMembers = User::whereIn('id',$subjectMemberIds)->get(['id','name','email'])->keyBy('id');
        $subjectInvitationIds = $activity->where('subject_type','invitation')->pluck('subject_id')->unique();
        $subjectInvitations = OrganizationInvitation::where('organization_id',$organization->id)->whereIn('id',$subjectInvitationIds)->get(['id','email'])->keyBy('id');
        $activity->each(function (ComplianceGovernanceAuditLog $event) use ($subjectMembers,$subjectInvitations): void {
            $event->subject_label = $event->subject_type === 'member'
                ? ($subjectMembers->get($event->subject_id)?->name ?? 'Former member')
                : ($subjectInvitations->get($event->subject_id)?->email ?? 'Invitation');
        });

        return view('workspace.members', compact('organization', 'members', 'invitations', 'activity', 'assignableRoles', 'roleLabels', 'memberFilters', 'activeMemberCount', 'invitationFilters'));
    }

    public function activity(Request $request, int $userId)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $member = $organization->users()->where('users.id', $userId)->firstOrFail();
        $filters = $request->validate([
            'module' => ['nullable', Rule::in(['customers', 'documents', 'ownership', 'risk', 'screening', 'investigations', 'governance'])],
        ]);

        $stream = static function (string $table, string $module, string $subjectType, string $subjectIdColumn) use ($organizationId, $userId) {
            return DB::table($table)
                ->selectRaw('organization_id, user_id as actor_id, ? as module, ? as subject_type, '.$subjectIdColumn.' as subject_id, action, created_at', [$module, $subjectType])
                ->where('organization_id', $organizationId)
                ->where('user_id', $userId);
        };

        $streams = [
            $stream('kyc_customer_audit_logs', 'customers', 'Customer', 'customer_id'),
            $stream('kyc_document_audit_logs', 'documents', 'KYC document', 'document_id'),
            $stream('kyc_ownership_audit_logs', 'ownership', 'Ownership relationship', 'relationship_id'),
            $stream('kyc_risk_audit_logs', 'risk', 'Risk assessment or EDD task', 'COALESCE(edd_task_id, assessment_id)'),
            $stream('kyc_risk_methodology_audit_logs', 'risk', 'Risk methodology', 'methodology_id'),
            $stream('screening_audit_logs', 'screening', 'Screening run or candidate', 'COALESCE(screening_match_id, screening_run_id)'),
            $stream('compliance_case_audit_logs', 'investigations', 'Investigation case', 'case_id'),
            $stream('compliance_governance_audit_logs', 'governance', 'Governance record', 'subject_id'),
        ];

        $activityQuery = array_shift($streams);
        foreach ($streams as $nextStream) {
            $activityQuery->unionAll($nextStream);
        }

        $moduleLabels = [
            'customers' => 'Customer due diligence',
            'documents' => 'KYC documents',
            'ownership' => 'Ownership and UBO',
            'risk' => 'Risk and EDD',
            'screening' => 'Screening',
            'investigations' => 'Investigations',
            'governance' => 'Governance',
        ];
        $activity = DB::query()->fromSub($activityQuery, 'member_activity')
            ->when(isset($filters['module']), fn ($query) => $query->where('module', $filters['module']))
            ->orderByDesc('created_at')->orderBy('module')->orderByDesc('subject_id')
            ->paginate(25)->withQueryString();

        return view('workspace.member-activity', compact('organization', 'member', 'activity', 'filters', 'moduleLabels'));
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        $assignableRoles = app(OrganizationPermissionService::class)->assignableRoles((int) $organization->id);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(array_keys($assignableRoles))],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            $token = Str::random(64);
            $invitation = DB::transaction(function () use ($organization, $validated, $email, $token, $request): OrganizationInvitation {
                DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
                $this->ensureAssignableRoleStillExists((int) $organization->id, $validated['role']);
                $subscription = OrganizationSubscription::where('organization_id', $organization->id)->lockForUpdate()->first();
                $existingInvitation = OrganizationInvitation::where('organization_id', $organization->id)
                    ->where('email', $email)->lockForUpdate()->first();
                $alreadyReserved = $existingInvitation
                    && !$existingInvitation->accepted_at
                    && !$existingInvitation->revoked_at
                    && !$existingInvitation->expires_at->isPast();
                if ($subscription?->seat_limit !== null) {
                    $activeSeats = $organization->users()->wherePivot('status', 'active')->count();
                    $pendingInvitations = OrganizationInvitation::where('organization_id', $organization->id)
                        ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())
                        ->when($alreadyReserved, fn ($query) => $query->whereKeyNot($existingInvitation->id))
                        ->count();
                    if ($activeSeats + $pendingInvitations + ($alreadyReserved ? 0 : 1) > $subscription->seat_limit) {
                        throw ValidationException::withMessages(['email' => 'The organization has reached its recorded seat limit, including pending invitations.']);
                    }
                }

                $invitation = OrganizationInvitation::updateOrCreate(
                    ['organization_id' => $organization->id, 'email' => $email],
                    [
                        'role' => $validated['role'],
                        'token_hash' => hash('sha256', $token),
                        'invited_by' => $request->user()->id,
                        'expires_at' => now()->addDays(7),
                        'accepted_at' => null,
                        'revoked_at' => null,
                    ]
                );
                DB::table('compliance_governance_audit_logs')->insert([
                    'organization_id' => $organization->id,
                    'subject_type' => 'invitation',
                    'subject_id' => $invitation->id,
                    'user_id' => $request->user()->id,
                    'action' => 'organization_member_invited',
                    'metadata' => json_encode(['role' => $invitation->role, 'expires_at' => $invitation->expires_at->toIso8601String()]),
                    'created_at' => now(),
                ]);

                return $invitation;
            });

            try {
                $this->sendInvitation($invitation, $token, $organization->name);
            } catch (Throwable) {
                return back()->withErrors(['email' => 'The invitation was saved, but its email could not be sent. Use Resend invitation after checking mail settings.']);
            }

            return redirect()->route('workspace.members')->with('success', $this->invitationDeliveryMessage(false));
        }

        $user = User::whereKey($user->id)->firstOrFail();

        DB::transaction(function () use ($organization, $user, $validated, $request, $email): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $this->ensureAssignableRoleStillExists((int) $organization->id, $validated['role']);
            $subscription = OrganizationSubscription::where('organization_id', $organization->id)->lockForUpdate()->first();
            if ($subscription?->seat_limit !== null) {
                $activeSeats = $organization->users()->wherePivot('status', 'active')->count();
                $otherPendingInvitations = OrganizationInvitation::where('organization_id', $organization->id)
                    ->where('email', '<>', $email)->whereNull('accepted_at')->whereNull('revoked_at')
                    ->where('expires_at', '>', now())->count();
                if ($activeSeats + $otherPendingInvitations >= $subscription->seat_limit) {
                    throw ValidationException::withMessages(['email' => 'The organization has reached its recorded subscription seat limit.']);
                }
            }
            if ($organization->users()->where('users.id', $user->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'This user is already a member of this organization.']);
            }
            $organization->users()->attach($user->id, [
                'role' => $validated['role'], 'status' => 'active', 'joined_at' => now(),
            ]);
            $pendingInvitation = OrganizationInvitation::where('organization_id', $organization->id)
                ->where('email', $email)->whereNull('accepted_at')->whereNull('revoked_at')
                ->lockForUpdate()->first();
            if ($pendingInvitation) {
                $pendingInvitation->update(['revoked_at' => now()]);
                DB::table('compliance_governance_audit_logs')->insert([
                    'organization_id' => $organization->id,
                    'subject_type' => 'invitation',
                    'subject_id' => $pendingInvitation->id,
                    'user_id' => $request->user()->id,
                    'action' => 'organization_invitation_superseded',
                    'metadata' => json_encode(['role' => $pendingInvitation->role]),
                    'created_at' => now(),
                ]);
            }
            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organization->id,
                'subject_type' => 'member',
                'subject_id' => $user->id,
                'user_id' => $request->user()->id,
                'action' => 'organization_member_added',
                'metadata' => json_encode(['role' => $validated['role'], 'status' => 'active']),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('workspace.members')
            ->with('success', 'Organization member added successfully.');
    }

    public function resendInvitation(Request $request, int $invitation)
    {
        $organization = $request->attributes->get('currentOrganization');
        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($request, $organization, $invitation, $token): OrganizationInvitation {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $row = OrganizationInvitation::where('organization_id', $organization->id)
                ->lockForUpdate()->findOrFail($invitation);
            if ($row->accepted_at || $row->revoked_at) {
                throw ValidationException::withMessages(['invitation' => 'Only a pending invitation can be resent.']);
            }
            $subscription = OrganizationSubscription::where('organization_id', $organization->id)->lockForUpdate()->first();
            if ($subscription?->seat_limit !== null) {
                $activeSeats = $organization->users()->wherePivot('status', 'active')->count();
                $otherPendingInvitations = OrganizationInvitation::where('organization_id', $organization->id)
                    ->whereKeyNot($row->id)->whereNull('accepted_at')->whereNull('revoked_at')
                    ->where('expires_at', '>', now())->count();
                if ($activeSeats + $otherPendingInvitations >= $subscription->seat_limit) {
                    throw ValidationException::withMessages(['invitation' => 'The organization has no remaining seat for this invitation.']);
                }
            }
            $row->update([
                'token_hash' => hash('sha256', $token),
                'invited_by' => $request->user()->id,
                'expires_at' => now()->addDays(7),
            ]);
            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organization->id,
                'subject_type' => 'invitation',
                'subject_id' => $row->id,
                'user_id' => $request->user()->id,
                'action' => 'organization_invitation_resent',
                'metadata' => json_encode(['role' => $row->role, 'expires_at' => $row->expires_at->toIso8601String()]),
                'created_at' => now(),
            ]);
            return $row;
        });

        try {
            $this->sendInvitation($invitation, $token, $organization->name);
        } catch (Throwable) {
            return back()->withErrors(['invitation' => 'The invitation token was refreshed, but the email could not be sent. Check mail settings and resend again.']);
        }

        return back()->with('success', $this->invitationDeliveryMessage(true));
    }

    public function updateInvitationRole(Request $request, int $invitation)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $assignableRoles = app(OrganizationPermissionService::class)->assignableRoles($organizationId);
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys($assignableRoles))],
        ]);

        DB::transaction(function () use ($request, $organizationId, $invitation, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $this->ensureAssignableRoleStillExists($organizationId, $validated['role']);
            $row = OrganizationInvitation::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($invitation);
            if ($row->accepted_at || $row->revoked_at) {
                throw ValidationException::withMessages(['invitation' => 'Only a pending invitation can have its role changed.']);
            }

            $beforeRole = (string) $row->role;
            if ($beforeRole === $validated['role']) return;

            $row->update(['role' => $validated['role']]);
            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organizationId,
                'subject_type' => 'invitation',
                'subject_id' => $row->id,
                'user_id' => $request->user()->id,
                'action' => 'organization_invitation_role_changed',
                'metadata' => json_encode(['before_role' => $beforeRole, 'after_role' => $validated['role']]),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Pending invitation role updated. The existing token and expiry date were not changed.');
    }

    public function revokeInvitation(Request $request, int $invitation)
    {
        $organization = $request->attributes->get('currentOrganization');
        DB::transaction(function () use ($request, $organization, $invitation): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $row = OrganizationInvitation::where('organization_id', $organization->id)
                ->lockForUpdate()->findOrFail($invitation);
            if (!$row->accepted_at && !$row->revoked_at) {
                $row->update(['revoked_at' => now()]);
                DB::table('compliance_governance_audit_logs')->insert([
                    'organization_id' => $organization->id,
                    'subject_type' => 'invitation',
                    'subject_id' => $row->id,
                    'user_id' => $request->user()->id,
                    'action' => 'organization_invitation_revoked',
                    'metadata' => json_encode(['role' => $row->role]),
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Invitation revoked. Its link can no longer be used.');
    }

    private function sendInvitation(OrganizationInvitation $invitation, string $token, string $organizationName): void
    {
        $url = route('invitations.show', $token);
        $roleLabel = app(OrganizationPermissionService::class)->roleName(
            (string) $invitation->role,
            (int) $invitation->organization_id
        );
        Mail::raw(
            "You have been invited to join {$organizationName} on SmartMLRO as {$roleLabel}"
                . ". This link expires on " . $invitation->expires_at->format('d M Y H:i T') . ":\n\n{$url}\n\nIf you were not expecting this invitation, you can ignore this message.",
            function ($message) use ($invitation, $organizationName): void {
                $message->to($invitation->email)
                    ->subject('SmartMLRO organization invitation: ' . $organizationName);
            }
        );
    }

    private function invitationDeliveryMessage(bool $resent): string
    {
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return ($resent ? 'A fresh invitation link was created' : 'Invitation recorded')
                . ', but the configured local mailer does not deliver email. Configure a delivery mailer or inspect the local mail log. The link expires in seven days and does not grant access until accepted.';
        }

        return ($resent ? 'A fresh invitation link was sent' : 'Invitation sent')
            . ' using the configured mail transport. It expires in seven days and does not grant access until accepted.';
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

        $assignableRoles = app(OrganizationPermissionService::class)->assignableRoles((int) $organization->id);
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys($assignableRoles))],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($organization, $userId, $validated, $request): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $this->ensureAssignableRoleStillExists((int) $organization->id, $validated['role']);
            $subscription = OrganizationSubscription::where('organization_id', $organization->id)->lockForUpdate()->first();
            $member = $organization->users()->where('users.id', $userId)->first();
            if (!$member) {
                abort(404, 'Organization member not found.');
            }
            if ($validated['status'] === 'active'
                && $member->pivot->status !== 'active'
                && $subscription?->seat_limit !== null
                && $organization->users()->wherePivot('status', 'active')->count() >= $subscription->seat_limit) {
                throw ValidationException::withMessages(['member' => 'The organization has reached its recorded subscription seat limit.']);
            }
            $before = [
                'role' => $member->pivot->role,
                'status' => $member->pivot->status,
            ];
            $organization->users()->updateExistingPivot($userId, [
                'role' => $validated['role'],
                'status' => $validated['status'],
                'joined_at' => $validated['status'] === 'active' ? now() : null,
            ]);
            if ($before !== ['role' => $validated['role'], 'status' => $validated['status']]) {
                DB::table('compliance_governance_audit_logs')->insert([
                    'organization_id' => $organization->id,
                    'subject_type' => 'member',
                    'subject_id' => $userId,
                    'user_id' => $request->user()->id,
                    'action' => 'organization_member_updated',
                    'metadata' => json_encode([
                        'before' => $before,
                        'after' => ['role' => $validated['role'], 'status' => $validated['status']],
                    ]),
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()->route('workspace.members')
            ->with('success', 'Member details updated successfully.');
    }

    public function updateProfile(Request $request, int $userId)
    {
        $organization = $request->attributes->get('currentOrganization');
        $validated = $request->validate([
            'display_name' => ['nullable', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ]);
        $profile = [
            'display_name' => isset($validated['display_name']) ? (trim($validated['display_name']) ?: null) : null,
            'job_title' => isset($validated['job_title']) ? (trim($validated['job_title']) ?: null) : null,
        ];

        DB::transaction(function () use ($request, $organization, $userId, $profile): void {
            DB::table('organizations')->where('id', $organization->id)->lockForUpdate()->first();
            $membership = DB::table('organization_user')
                ->where('organization_id', $organization->id)
                ->where('user_id', $userId)
                ->lockForUpdate()->first();
            if (!$membership) {
                abort(404, 'Organization member not found.');
            }

            $before = [
                'display_name' => $membership->display_name,
                'job_title' => $membership->job_title,
            ];
            $changedFields = collect($profile)
                ->filter(fn ($value, $field): bool => $before[$field] !== $value)
                ->keys()->values()->all();
            if ($changedFields === []) {
                return;
            }

            DB::table('organization_user')
                ->where('organization_id', $organization->id)
                ->where('user_id', $userId)
                ->update($profile + ['updated_at' => now()]);
            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organization->id,
                'subject_type' => 'member',
                'subject_id' => $userId,
                'user_id' => $request->user()->id,
                'action' => 'organization_member_profile_updated',
                'metadata' => json_encode(['changed_fields' => $changedFields]),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('workspace.members')
            ->with('success', 'Organization-specific member profile saved. The user’s global account name was not changed.');
    }

    private function ensureAssignableRoleStillExists(int $organizationId, string $role): void
    {
        if (str_starts_with($role, 'custom:') && !OrganizationCustomRole::where('organization_id', $organizationId)
            ->where('role_key', $role)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['role' => 'That organization role is no longer available. Refresh the page and choose another role.']);
        }
    }
}
