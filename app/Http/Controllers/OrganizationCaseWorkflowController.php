<?php

namespace App\Http\Controllers;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\OrganizationCaseWorkflowRule;
use App\Services\CaseWorkflowDefaultsService;
use App\Services\OrganizationEntitlementService;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationCaseWorkflowController extends Controller
{
    public function __construct(
        private OrganizationPermissionService $permissions,
        private OrganizationEntitlementService $entitlements
    ) {
    }

    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        abort_unless($this->entitlements->allows($organizationId, 'case_management'), 403);

        $members = $organization->users()
            ->wherePivot('status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->filter(fn ($member): bool => ($this->permissions->allowsInOrganization($member->pivot->role, 'cases.investigate', $organizationId)
                && $this->permissions->allowsInOrganization($member->pivot->role, 'cases.view', $organizationId)))
            ->values();
        $rules = OrganizationCaseWorkflowRule::where('organization_id', $organizationId)
            ->with('defaultAssignee:id,name')
            ->get()
            ->keyBy('case_type');
        $activeAssigneeIds = $members->pluck('id')->map(fn ($id) => (int) $id);

        return view('workspace.case-workflows', [
            'organization' => $organization,
            'caseTypes' => CaseWorkflowDefaultsService::CASE_TYPES,
            'members' => $members,
            'rules' => $rules,
            'activeAssigneeIds' => $activeAssigneeIds,
        ]);
    }

    public function update(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        abort_unless($this->entitlements->allows($organizationId, 'case_management'), 403);

        $validated = $request->validate([
            'case_type' => ['required', Rule::in(array_keys(CaseWorkflowDefaultsService::CASE_TYPES))],
            'default_assignee_id' => [
                'nullable',
                'integer',
                Rule::exists('organization_user', 'user_id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->where('status', 'active')),
            ],
            'sla_hours' => ['nullable', 'integer', 'between:1,720'],
            'escalation_after_hours' => ['nullable', 'integer', 'between:1,720'],
            'stages' => ['nullable', 'array', 'max:5'],
            'stages.*.title' => ['required', 'string', 'min:2', 'max:100'],
            'stages.*.assigned_to' => [
                'nullable', 'integer',
                Rule::exists('organization_user', 'user_id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)->where('status', 'active')),
            ],
            'stages.*.target_hours' => ['nullable', 'integer', 'between:1,720'],
        ]);

        if (!empty($validated['escalation_after_hours']) && empty($validated['sla_hours'])) {
            throw ValidationException::withMessages([
                'escalation_after_hours' => 'Set a response target before configuring an escalation time.',
            ]);
        }

        if (!empty($validated['default_assignee_id'])) {
            $member = DB::table('organization_user')
                ->where('organization_id', $organizationId)
                ->where('user_id', $validated['default_assignee_id'])
                ->where('status', 'active')
                ->first(['role']);
            if (!$member || !$this->permissions->allowsInOrganization($member->role, 'cases.investigate', $organizationId)
                    || !$this->permissions->allowsInOrganization($member->role, 'cases.view', $organizationId)) {
                throw ValidationException::withMessages([
                    'default_assignee_id' => 'The default assignee must be an active organization member who can investigate cases.',
                ]);
            }
        }

        $reviewStages = [];
        foreach (array_values($validated['stages'] ?? []) as $stage) {
            $assigneeId = isset($stage['assigned_to']) && $stage['assigned_to'] !== '' ? (int) $stage['assigned_to'] : null;
            if ($assigneeId) {
                $member = DB::table('organization_user')->where('organization_id', $organizationId)
                    ->where('user_id', $assigneeId)->where('status', 'active')->first(['role']);
                if (!$member || !$this->permissions->allowsInOrganization($member->role, 'cases.investigate', $organizationId)
                    || !$this->permissions->allowsInOrganization($member->role, 'cases.view', $organizationId)) {
                    throw ValidationException::withMessages([
                        'stages' => 'Each stage assignee must be an active organization member with case-investigation permission.',
                    ]);
                }
            }
            $reviewStages[] = [
                'title' => trim($stage['title']),
                'assigned_to' => $assigneeId,
                'target_hours' => isset($stage['target_hours']) && $stage['target_hours'] !== '' ? (int) $stage['target_hours'] : null,
            ];
        }
        $validated['review_stages'] = $reviewStages;

        DB::transaction(function () use ($request, $organizationId, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $rule = OrganizationCaseWorkflowRule::where('organization_id', $organizationId)
                ->where('case_type', $validated['case_type'])
                ->lockForUpdate()
                ->first();
            $before = [
                'default_assignee_id' => $rule?->default_assignee_id ? (int) $rule->default_assignee_id : null,
                'sla_hours' => $rule?->sla_hours ? (int) $rule->sla_hours : null,
                'escalation_after_hours' => $rule?->escalation_after_hours ? (int) $rule->escalation_after_hours : null,
                'review_stages' => array_values($rule?->review_stages ?? []),
            ];
            $after = [
                'default_assignee_id' => $validated['default_assignee_id'] ?? null,
                'sla_hours' => $validated['sla_hours'] ?? null,
                'escalation_after_hours' => $validated['escalation_after_hours'] ?? null,
                'review_stages' => $validated['review_stages'],
            ];
            $changedFields = array_keys(array_filter(
                array_intersect_key($after, array_flip(['default_assignee_id','sla_hours','escalation_after_hours'])),
                fn ($value, $field): bool => $before[$field] !== ($value === null ? null : (int) $value),
                ARRAY_FILTER_USE_BOTH
            ));
            if (json_encode($before['review_stages']) !== json_encode($after['review_stages'])) $changedFields[] = 'review_stages';

            if (!$rule && $after['default_assignee_id'] === null && $after['sla_hours'] === null && $after['escalation_after_hours'] === null && $after['review_stages'] === []) {
                return;
            }

            if ($rule) {
                $rule->update($after);
            } else {
                $rule = OrganizationCaseWorkflowRule::create($after + [
                    'organization_id' => $organizationId,
                    'case_type' => $validated['case_type'],
                ]);
            }

            if ($changedFields !== []) {
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $organizationId,
                    'subject_type' => 'case_workflow_rule',
                    'subject_id' => $rule->id,
                    'user_id' => $request->user()->id,
                    'action' => 'case_workflow_rule_updated',
                    'metadata' => ['case_type' => $validated['case_type'], 'changed_fields' => $changedFields, 'review_stage_count' => count($after['review_stages'])],
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Workflow defaults saved. Intake and review stages apply to newly opened cases; existing cases and MLRO decisions are unchanged.');
    }
}
