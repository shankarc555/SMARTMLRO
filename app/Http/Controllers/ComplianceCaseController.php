<?php

namespace App\Http\Controllers;

use App\Models\ComplianceCase;
use App\Models\ComplianceCaseAuditLog;
use App\Models\ComplianceCaseCopilotDraft;
use App\Models\ComplianceCaseNote;
use App\Models\ComplianceCaseWorkflowStage;
use App\Models\KycCustomer;
use App\Models\ScreeningAuditLog;
use App\Models\ScreeningMatch;
use App\Models\ScreeningRun;
use App\Services\Copilot\InvestigationCopilotProvider;
use App\Services\Copilot\CopilotProviderProfile;
use App\Services\IntegrationProviderCatalog;
use App\Services\OrganizationPermissionService;
use App\Services\CaseWorkflowDefaultsService;
use App\Services\ComplianceInvestigationGraphService;
use App\Services\OrganizationProviderConsentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ComplianceCaseController extends Controller
{
    public function __construct(
        private OrganizationPermissionService $permissions,
        private OrganizationProviderConsentService $providerConsents,
        private IntegrationProviderCatalog $providerCatalog,
        private ComplianceInvestigationGraphService $investigationGraph,
        private CaseWorkflowDefaultsService $caseWorkflowDefaults
    )
    {
    }

    public function index(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['open','investigating','pending_mlro','closed'])],
            'priority' => ['nullable', Rule::in(['low','standard','high','urgent'])],
            'assignment' => ['nullable', Rule::in(['mine','unassigned'])],
            'case_type' => ['nullable', Rule::in(array_keys(CaseWorkflowDefaultsService::CASE_TYPES))],
            'due' => ['nullable', Rule::in(['overdue','upcoming','unscheduled'])],
            'escalation' => ['nullable', Rule::in(['overdue','scheduled'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $query = ComplianceCase::with(['customer', 'assignee', 'screeningMatch'])
            ->where('organization_id', $organizationId);
        if (!empty($filters['status'])) $query->where('status', $filters['status']);
        if (!empty($filters['priority'])) $query->where('priority', $filters['priority']);
        if (!empty($filters['case_type'])) $query->where('case_type', $filters['case_type']);
        if (($filters['due'] ?? null) === 'overdue') $query->whereNotNull('due_at')->where('due_at', '<', now())->whereNotIn('status', ['closed']);
        if (($filters['due'] ?? null) === 'upcoming') $query->whereNotNull('due_at')->whereBetween('due_at', [now(), now()->addDays(7)])->whereNotIn('status', ['closed']);
        if (($filters['due'] ?? null) === 'unscheduled') $query->whereNull('due_at')->whereNotIn('status', ['closed']);
        if (($filters['escalation'] ?? null) === 'overdue') $query->whereNotNull('escalation_due_at')->where('escalation_due_at', '<=', now())->whereNotIn('status', ['closed']);
        if (($filters['escalation'] ?? null) === 'scheduled') $query->whereNotNull('escalation_due_at')->where('escalation_due_at', '>', now())->whereNotIn('status', ['closed']);
        if (($filters['assignment'] ?? null) === 'mine') $query->where('assigned_to', $request->user()->id);
        if (($filters['assignment'] ?? null) === 'unassigned') $query->whereNull('assigned_to');
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($query) use ($search): void {
                $query->where('case_reference', 'like', '%' . $search . '%')
                    ->orWhere('title', 'like', '%' . $search . '%')
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->where('legal_name', 'like', '%' . $search . '%'));
            });
        }
        $cases = $query->latest()->paginate(20)->withQueryString();

        return view('cases.index', compact('cases', 'filters'));
    }

    public function show(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = ComplianceCase::with([
            'customer',
            'assignee',
            'opener',
            'decider',
            'screeningMatch.run',
            'notes.user',
            'auditLogs.user',
            'copilotDrafts.creator',
            'copilotDrafts.reviewer',
            'workflowStages.assignee',
            'workflowStages.completer',
        ])->where('organization_id', $organizationId)->findOrFail($case);

        $organization = $request->attributes->get('currentOrganization');
        $activeMembers = $organization->users()
            ->wherePivot('status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->filter(fn ($member): bool => ($this->permissions->allowsInOrganization($member->pivot->role, 'cases.investigate', $organizationId)
                && $this->permissions->allowsInOrganization($member->pivot->role, 'cases.view', $organizationId)))
            ->values();
        $activeInvestigatorIds = $activeMembers->pluck('id')->map(fn ($id) => (int) $id);

        $copilotInfo = $this->providerCatalog->copilot();
        $copilotDataUseStatement = $copilotInfo['scope'];
        $copilotAppGate = (bool) config('ai_copilot.external_data_approved');
        $copilotConsent = $this->providerConsents->allows($organizationId, $copilotInfo);
        $copilotAvailable = $copilotInfo['configured'] && $copilotInfo['external'] && $copilotAppGate && $copilotConsent;
        $copilotApprovalRequired = $copilotInfo['configured'] && $copilotInfo['external'] && !$copilotConsent;
        if ($copilotInfo['external']) {
            $copilotDataUseStatement .= $copilotConsent
                ? ' Organization consent matches this provider version and scope.'
                : ' Organization-specific MLRO consent is required before case data can be sent.';
            if (!$copilotAppGate) $copilotDataUseStatement .= ' The application-wide transfer gate is also disabled.';
        } elseif (!$copilotInfo['configured']) {
            $copilotDataUseStatement = 'No registered copilot adapter is available. No case data was sent.';
        } else {
            $copilotDataUseStatement = 'No copilot provider is enabled. Case data remains within SmartMLRO.';
        }

        $canInvestigate = $this->permissions->allows(
            (string) $request->attributes->get('organizationRole'),
            'cases.investigate'
        );
        $role = (string) $request->attributes->get('organizationRole');
        $investigationGraphData = $this->investigationGraph->forCase(
            $case,
            $organizationId,
            $this->permissions->allows($role, 'customers.view'),
            $this->permissions->allows($role, 'ownership.view'),
            $this->permissions->allows($role, 'screening.view')
        );
        $canApproveIntegrations = $this->permissions->allows((string) $request->attributes->get('organizationRole'),'integrations.approve');

        return view('cases.show', compact(
            'case', 'activeMembers', 'activeInvestigatorIds', 'copilotAvailable', 'copilotDataUseStatement', 'copilotApprovalRequired', 'canApproveIntegrations', 'canInvestigate', 'investigationGraphData'
        ));
    }

    public function createForCustomer(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = KycCustomer::where('organization_id', $organizationId)->findOrFail($customer);
        return view('cases.create', compact('customer'));
    }

    public function storeForCustomer(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $validated = $request->validate([
            'case_type' => ['required', Rule::in(['customer_due_diligence','source_of_funds','transaction_alert','adverse_media','ownership_review','other'])],
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['required', Rule::in(['low','standard','high','urgent'])],
            'opening_note' => ['required', 'string', 'max:10000'],
        ]);
        $case = DB::transaction(function () use ($request, $organizationId, $customer, $validated): ComplianceCase {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $customerRecord = KycCustomer::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($customer);
            $workflowDefaults = $this->caseWorkflowDefaults->resolve($organizationId, $validated['case_type']);
            $case = ComplianceCase::create([
                'organization_id' => $organizationId,
                'customer_id' => $customerRecord->id,
                'screening_match_id' => null,
                'case_reference' => 'CASE-' . strtoupper(Str::random(10)),
                'case_type' => $validated['case_type'],
                'title' => $validated['title'],
                'priority' => $validated['priority'],
                'status' => 'open',
                'assigned_to' => $workflowDefaults['assigned_to'],
                'due_at' => $workflowDefaults['due_at'],
                'escalation_due_at' => $workflowDefaults['escalation_due_at'],
                'opened_by' => $request->user()->id,
            ]);
            $this->caseWorkflowDefaults->createCaseStages($case);
            ComplianceCaseNote::create([
                'organization_id' => $organizationId,
                'case_id' => $case->id,
                'user_id' => $request->user()->id,
                'note_type' => 'investigation',
                'body' => $validated['opening_note'],
            ]);
            $this->recordAudit($request, $organizationId, $case, 'case_opened_from_customer', [
                'case_type' => $case->case_type,
                'priority' => $case->priority,
                'source' => 'customer_workflow',
                'assigned_by_workflow' => $case->assigned_to !== null,
                'response_target_set' => $case->due_at !== null,
                'escalation_target_set' => $case->escalation_due_at !== null,
            ]);
            return $case;
        });

        return redirect()->route('cases.show', $case->id)->with('success', 'Investigation case opened and recorded in the organization case queue.');
    }

    public function generateCopilotDraft(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = ComplianceCase::with('screeningMatch.run')
            ->where('organization_id', $organizationId)
            ->findOrFail($case);
        if (!in_array($case->status, ['open', 'investigating'], true)) {
            throw ValidationException::withMessages(['copilot' => 'Copilot drafts are available only while a case is under investigation.']);
        }

        try {
            if (!config('ai_copilot.external_data_approved')) {
                throw new \LogicException('The application-wide copilot transfer gate is disabled.');
            }
            $copilot = app(InvestigationCopilotProvider::class);
            if ($copilot->key() === 'disabled') {
                throw new \LogicException('Copilot is disabled.');
            }
            $profile = CopilotProviderProfile::describe($copilot);
            $copilotInfo = ['service'=>'ai_copilot','configured'=>true,'external'=>true,'key'=>$copilot->key(),'version'=>$copilot->version(),'scope'=>$profile['scope']];
            if (!$this->providerConsents->allows($organizationId,$copilotInfo)) {
                throw new \LogicException('The organization has not approved this copilot provider and scope.');
            }
            $availableContext = $this->minimizedCopilotContext($case);
            $context = $this->selectCopilotContext($availableContext, $profile['fields']);
            $contextSnapshot = [
                'sent_context' => $context,
                'excluded_fields' => array_values(array_diff(CopilotProviderProfile::ALLOWED_CONTEXT_FIELDS, $profile['fields'])),
            ];
            $summary = trim($copilot->draftSummary($context));
            if ($summary === '' || mb_strlen($summary) > 20000) {
                throw new \UnexpectedValueException('The copilot returned an invalid draft.');
            }
        } catch (Throwable) {
            return back()->withErrors([
                'copilot' => 'No approved copilot adapter completed this request. No MLRO decision was made.',
            ]);
        }

        $draft = DB::transaction(function () use ($request, $organizationId, $case, $copilot, $context, $contextSnapshot, $summary, $profile): ComplianceCaseCopilotDraft {
            $lockedCase = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case->id);
            if (!in_array($lockedCase->status, ['open', 'investigating'], true)) {
                throw ValidationException::withMessages(['copilot' => 'The case changed state while the draft was being prepared.']);
            }

            $draft = ComplianceCaseCopilotDraft::create([
                'organization_id' => $organizationId,
                'case_id' => $lockedCase->id,
                'provider_key' => $copilot->key(),
                'provider_version' => $copilot->version(),
                'context_snapshot' => $contextSnapshot,
                'draft_summary' => $summary,
                'status' => 'generated',
                'created_by' => $request->user()->id,
            ]);
            $this->recordAudit($request, $organizationId, $lockedCase, 'copilot_draft_generated', [
                'draft_id' => $draft->id,
                'provider_key' => $copilot->key(),
                'provider_version' => $draft->provider_version,
                'context_minimized' => true,
                'context_field_paths' => $profile['fields'],
            ]);

            return $draft;
        });

        return redirect()->route('cases.show', $case->id)
            ->with('success', 'Copilot draft saved for human review. It is not a compliance decision.');
    }

    public function reviewCopilotDraft(Request $request, int $case, int $draft)
    {
        $organizationId = $this->organizationId($request);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['adopted', 'dismissed'])],
            'human_reviewed_note' => ['required_if:decision,adopted', 'nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $organizationId, $case, $draft, $validated): void {
            $lockedCase = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case);
            $lockedDraft = ComplianceCaseCopilotDraft::where('organization_id', $organizationId)
                ->where('case_id', $lockedCase->id)
                ->lockForUpdate()->findOrFail($draft);

            if ($lockedDraft->status !== 'generated') {
                throw ValidationException::withMessages(['copilot' => 'This copilot draft has already been reviewed.']);
            }

            $note = null;
            if ($validated['decision'] === 'adopted') {
                if (!in_array($lockedCase->status, ['open', 'investigating'], true)) {
                    throw ValidationException::withMessages(['copilot' => 'Only an active investigation can accept a copilot draft.']);
                }
                $note = ComplianceCaseNote::create([
                    'organization_id' => $organizationId,
                    'case_id' => $lockedCase->id,
                    'user_id' => $request->user()->id,
                    'note_type' => 'investigation',
                    'body' => $validated['human_reviewed_note'],
                ]);
                if ($lockedCase->status === 'open') {
                    $lockedCase->update(['status' => 'investigating']);
                }
            }

            $lockedDraft->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            $this->recordAudit($request, $organizationId, $lockedCase, 'copilot_draft_' . $validated['decision'], [
                'draft_id' => $lockedDraft->id,
                'human_note_id' => $note->id ?? null,
                'human_edited_content_recorded' => $validated['decision'] === 'adopted',
            ]);
        });

        return back()->with('success', $validated['decision'] === 'adopted'
            ? 'Human-reviewed text was saved as an investigation note.'
            : 'Copilot draft dismissed and retained in the case history.');
    }

    private function minimizedCopilotContext(ComplianceCase $case): array
    {
        $match = $case->screeningMatch;
        $run = $match?->run;

        return [
            'case' => [
                'type' => $case->case_type,
                'priority' => $case->priority,
                'status' => $case->status,
            ],
            'screening' => $match ? [
                'category' => $match->category,
                'review_status' => $match->review_status,
                'source_name' => $match->source_name,
                'match_type' => $match->match_type,
                'match_score' => $match->match_score === null ? null : (float) $match->match_score,
                'source_as_of' => $match->source_as_of?->toDateString(),
                'provider_name' => $run?->provider_label,
                'provider_scope' => $run?->scope_statement,
            ] : null,
        ];
    }

    private function selectCopilotContext(array $availableContext, array $fieldPaths): array
    {
        $selected = [];
        foreach ($fieldPaths as $fieldPath) {
            \Illuminate\Support\Arr::set($selected, $fieldPath,
                \Illuminate\Support\Arr::get($availableContext, $fieldPath));
        }

        return $selected;
    }

    public function createFromScreeningMatch(Request $request, int $match)
    {
        $organizationId = $this->organizationId($request);
        $match = ScreeningMatch::where('organization_id', $organizationId)->findOrFail($match);

        if ($match->review_status !== 'escalated') {
            throw ValidationException::withMessages([
                'case' => 'Only an escalated screening candidate can be opened as an investigation case.',
            ]);
        }

        $existingCase = ComplianceCase::where('organization_id', $organizationId)
            ->where('screening_match_id', $match->id)
            ->first();

        if ($existingCase) {
            return redirect()->route('cases.show', $existingCase->id);
        }

        $run = ScreeningRun::where('organization_id', $organizationId)
            ->findOrFail($match->screening_run_id);
        $customer = KycCustomer::where('organization_id', $organizationId)
            ->findOrFail($run->customer_id);

        $case = DB::transaction(function () use ($request, $organizationId, $match, $run, $customer): ComplianceCase {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $lockedMatch=ScreeningMatch::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($match->id);

            $existing = ComplianceCase::where('organization_id', $organizationId)
                ->where('screening_match_id', $lockedMatch->id)
                ->first();
            if ($existing) {
                return $existing;
            }
            if($lockedMatch->review_status!=='escalated'){
                throw ValidationException::withMessages(['case'=>'The candidate must remain escalated while its investigation case is opened.']);
            }

            $workflowDefaults = $this->caseWorkflowDefaults->resolve($organizationId, 'screening_investigation');
            $case = ComplianceCase::create([
                'organization_id' => $organizationId,
                'customer_id' => $customer->id,
                'screening_match_id' => $lockedMatch->id,
                'case_reference' => 'CASE-' . strtoupper(Str::random(10)),
                'case_type' => 'screening_investigation',
                'title' => ucfirst(str_replace('_', ' ', $lockedMatch->category)) . ' candidate review · ' . $customer->customer_reference,
                'priority' => 'standard',
                'status' => 'open',
                'assigned_to' => $workflowDefaults['assigned_to'],
                'due_at' => $workflowDefaults['due_at'],
                'escalation_due_at' => $workflowDefaults['escalation_due_at'],
                'opened_by' => $request->user()->id,
            ]);
            $this->caseWorkflowDefaults->createCaseStages($case);

            ComplianceCaseNote::create([
                'organization_id' => $organizationId,
                'case_id' => $case->id,
                'user_id' => $request->user()->id,
                'note_type' => 'system',
                'body' => 'Case opened from an escalated screening candidate. Review the linked provider output and document evidence; no automated match decision has been made.',
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $case,
                'case_opened_from_screening',
                [
                    'category' => $lockedMatch->category,
                    'provider_key' => $run->provider_key,
                    'assigned_by_workflow' => $case->assigned_to !== null,
                    'response_target_set' => $case->due_at !== null,
                    'escalation_target_set' => $case->escalation_due_at !== null,
                ]
            );

            ScreeningAuditLog::create([
                'organization_id' => $organizationId,
                'screening_run_id' => $run->id,
                'screening_match_id' => $lockedMatch->id,
                'user_id' => $request->user()->id,
                'action' => 'investigation_case_opened',
                'metadata' => ['case_id' => $case->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $case;
        });

        return redirect()->route('cases.show', $case->id)
            ->with('success', 'Investigation case opened. The candidate remains unresolved until MLRO review.');
    }

    public function addNote(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = $this->case($case, $organizationId);
        if (in_array($case->status, ['pending_mlro', 'closed'], true)) {
            throw ValidationException::withMessages(['note' => 'This case is not accepting investigation notes in its current state.']);
        }

        $validated = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        DB::transaction(function () use ($request, $organizationId, $case, $validated): void {
            $case = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case->id);
            if (in_array($case->status, ['pending_mlro', 'closed'], true)) {
                throw ValidationException::withMessages(['body' => 'This case no longer accepts investigation notes.']);
            }

            ComplianceCaseNote::create([
                'organization_id' => $organizationId,
                'case_id' => $case->id,
                'user_id' => $request->user()->id,
                'note_type' => 'investigation',
                'body' => $validated['body'],
            ]);
            if ($case->status === 'open') {
                $case->update(['status' => 'investigating']);
            }
            $this->recordAudit($request, $organizationId, $case, 'investigation_note_added');
        });

        return back()->with('success', 'Investigation note added.');
    }

    public function assign(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = $this->case($case, $organizationId);
        $validated = $request->validate([
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('organization_user', 'user_id')
                    ->where('organization_id', $organizationId)
                    ->where('status', 'active'),
            ],
            'priority' => ['sometimes', 'required', Rule::in(['low','standard','high','urgent'])],
        ]);

        if ($case->status === 'closed') {
            throw ValidationException::withMessages(['assigned_to' => 'Closed cases cannot be reassigned.']);
        }

        DB::transaction(function () use ($request, $organizationId, $case, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $case = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case->id);
            if ($case->status === 'closed') {
                throw ValidationException::withMessages(['assigned_to' => 'Closed cases cannot be reassigned.']);
            }
            if (!empty($validated['assigned_to'])) {
                $member = DB::table('organization_user')->where('organization_id', $organizationId)
                    ->where('user_id', $validated['assigned_to'])->where('status', 'active')->first(['role']);
                if (!$member || !$this->permissions->allowsInOrganization($member->role, 'cases.investigate', $organizationId)
                    || !$this->permissions->allowsInOrganization($member->role, 'cases.view', $organizationId)) {
                    throw ValidationException::withMessages(['assigned_to' => 'Choose an active organization member with case-investigation permission.']);
                }
            }
            $oldAssignee = $case->assigned_to;
            $oldPriority = $case->priority;
            $activeStage = ComplianceCaseWorkflowStage::where('organization_id', $organizationId)
                ->where('case_id', $case->id)->where('status', 'current')->lockForUpdate()->first();
            if ($activeStage) {
                $newAssignee = $validated['assigned_to'] ?? null;
                $activeStage->update(['assigned_to' => $newAssignee]);
                DB::table('case_workflow_stage_alerts')->where('organization_id', $organizationId)
                    ->where('stage_id', $activeStage->id)->whereNull('read_at')
                    ->when($newAssignee, fn ($query) => $query->where('recipient_id', '<>', $newAssignee))
                    ->update(['read_at' => now(), 'updated_at' => now()]);
            }
            $case->update([
                'assigned_to' => $validated['assigned_to'] ?? null,
                ...(array_key_exists('priority', $validated) ? ['priority' => $validated['priority']] : []),
            ]);
            $this->recordAudit(
                $request,
                $organizationId,
                $case,
                'case_workload_updated',
                [
                    'assignee_from_user_id' => $oldAssignee,
                    'assignee_to_user_id' => $case->assigned_to,
                    'priority_from' => $oldPriority,
                    'priority_to' => $case->priority,
                    'current_stage_reassigned' => $activeStage !== null,
                ]
            );
        });

        return back()->with('success', 'Case assignment updated.');
    }

    public function completeWorkflowStage(Request $request, int $case, int $stage)
    {
        $organizationId = $this->organizationId($request);
        DB::transaction(function () use ($request, $organizationId, $case, $stage): void {
            $lockedCase = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case);
            if (!in_array($lockedCase->status, ['open', 'investigating'], true)) {
                throw ValidationException::withMessages(['stage' => 'Review stages can only be completed while the case is under investigation.']);
            }
            $workflowStage = ComplianceCaseWorkflowStage::where('organization_id', $organizationId)
                ->where('case_id', $lockedCase->id)->lockForUpdate()->findOrFail($stage);
            if ($workflowStage->status !== 'current') {
                throw ValidationException::withMessages(['stage' => 'Only the current review stage can be completed.']);
            }
            $assignedInvestigatorActive = false;
            if ($workflowStage->assigned_to !== null) {
                $assignedMembership = DB::table('organization_user')->where('organization_id', $organizationId)
                    ->where('user_id', $workflowStage->assigned_to)->where('status', 'active')->first(['role']);
                $assignedInvestigatorActive = $assignedMembership
                    && $this->permissions->allowsInOrganization($assignedMembership->role, 'cases.investigate', $organizationId)
                    && $this->permissions->allowsInOrganization($assignedMembership->role, 'cases.view', $organizationId);
            }
            if ($workflowStage->assigned_to !== null
                && (int) $workflowStage->assigned_to !== (int) $request->user()->id
                && $assignedInvestigatorActive) {
                throw ValidationException::withMessages(['stage' => 'This review stage is assigned to another active investigator.']);
            }
            $membership = DB::table('organization_user')->where('organization_id', $organizationId)
                ->where('user_id', $request->user()->id)->where('status', 'active')->first(['role']);
            if (!$membership || !$this->permissions->allowsInOrganization($membership->role, 'cases.investigate', $organizationId)
                || !$this->permissions->allowsInOrganization($membership->role, 'cases.view', $organizationId)) {
                abort(403);
            }

            $oldCaseAssignee = $lockedCase->assigned_to;
            $workflowStage->update([
                'status' => 'completed',
                'completed_by' => $request->user()->id,
                'completed_at' => now(),
            ]);
            DB::table('case_workflow_stage_alerts')->where('organization_id', $organizationId)
                ->where('stage_id', $workflowStage->id)->whereNull('read_at')
                ->update(['read_at' => now(), 'updated_at' => now()]);
            $next = ComplianceCaseWorkflowStage::where('organization_id', $organizationId)
                ->where('case_id', $lockedCase->id)->where('status', 'pending')->orderBy('step_order')
                ->lockForUpdate()->first();
            if ($next) {
                if ($next->assigned_to !== null) {
                    $nextMember = DB::table('organization_user')->where('organization_id', $organizationId)
                        ->where('user_id', $next->assigned_to)->where('status', 'active')->first(['role']);
                    if (!$nextMember || !$this->permissions->allowsInOrganization($nextMember->role, 'cases.investigate', $organizationId)
                        || !$this->permissions->allowsInOrganization($nextMember->role, 'cases.view', $organizationId)) {
                        $next->update(['assigned_to' => null]);
                    }
                }
                $next->update([
                    'status' => 'current',
                    'due_at' => $next->target_hours ? now()->addHours((int) $next->target_hours) : null,
                ]);
                $lockedCase->update(['assigned_to' => $next->assigned_to]);
            }
            $this->recordAudit($request, $organizationId, $lockedCase, 'investigator_review_stage_completed', [
                'step_order' => (int) $workflowStage->step_order,
                'stage_count' => ComplianceCaseWorkflowStage::where('organization_id', $organizationId)->where('case_id', $lockedCase->id)->count(),
                'next_stage_available' => $next !== null,
                'assignee_from_user_id' => $oldCaseAssignee,
                'assignee_to_user_id' => $next ? $next->assigned_to : $oldCaseAssignee,
                'assignment_fallback_used' => $workflowStage->assigned_to !== null
                    && (int) $workflowStage->assigned_to !== (int) $request->user()->id
                    && !$assignedInvestigatorActive,
            ]);
        });

        return back()->with('success', 'Investigator review stage completed. The next configured stage is now active.');
    }

    public function submitToMlro(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = $this->case($case, $organizationId);
        if (!in_array($case->status, ['open', 'investigating'], true)) {
            throw ValidationException::withMessages(['case' => 'This case cannot be submitted for MLRO review in its current state.']);
        }

        if (!$case->notes()->where('note_type', 'investigation')->exists()) {
            throw ValidationException::withMessages(['case' => 'Add at least one investigation note before submitting this case.']);
        }
        if ($case->workflowStages()->where('status', '<>', 'completed')->exists()) {
            throw ValidationException::withMessages(['case' => 'Complete every configured investigator review stage before submitting this case to the MLRO.']);
        }

        DB::transaction(function () use ($request, $organizationId, $case): void {
            $case = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case->id);
            if (!in_array($case->status, ['open', 'investigating'], true)) {
                throw ValidationException::withMessages(['case' => 'This case has changed and can no longer be submitted.']);
            }
            if ($case->workflowStages()->where('status', '<>', 'completed')->exists()) {
                throw ValidationException::withMessages(['case' => 'Complete every configured investigator review stage before submitting this case to the MLRO.']);
            }
            $case->update(['status' => 'pending_mlro']);
            $this->recordAudit($request, $organizationId, $case, 'submitted_to_mlro');
        });

        return back()->with('success', 'Case submitted to the MLRO for a decision.');
    }

    public function decide(Request $request, int $case)
    {
        $organizationId = $this->organizationId($request);
        $case = $this->case($case, $organizationId);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['no_action', 'confirmed_match', 'further_action'])],
            'decision_notes' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $organizationId, $case, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $case = ComplianceCase::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($case->id);
            if ($case->status !== 'pending_mlro') {
                throw ValidationException::withMessages(['decision' => 'Only a case awaiting MLRO review can receive a decision.']);
            }

            $previousDecision = $case->final_decision;
            $continued = $validated['decision'] === 'further_action';
            $case->update([
                'status' => $continued ? 'investigating' : 'closed',
                'final_decision' => $validated['decision'],
                'decision_notes' => $validated['decision_notes'],
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'closed_at' => $continued ? null : now(),
            ]);

            ComplianceCaseNote::create([
                'organization_id' => $organizationId,
                'case_id' => $case->id,
                'user_id' => $request->user()->id,
                'note_type' => 'mlro_decision',
                'body' => $validated['decision_notes'],
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $case,
                'mlro_decision_recorded',
                ['from' => $previousDecision, 'to' => $validated['decision']]
            );

            if ($case->screening_match_id && in_array($validated['decision'], ['no_action', 'confirmed_match'], true)) {
                $match = ScreeningMatch::where('organization_id', $organizationId)
                    ->lockForUpdate()->findOrFail($case->screening_match_id);
                $oldStatus = $match->review_status;
                if (in_array($oldStatus, ['not_a_match','confirmed_match'], true)) {
                    throw ValidationException::withMessages(['decision'=>'The linked screening candidate already has a final MLRO decision. It cannot be overwritten.']);
                }
                $newStatus = $validated['decision'] === 'no_action' ? 'not_a_match' : 'confirmed_match';
                $match->update([
                    'review_status' => $newStatus,
                    'review_notes' => $validated['decision_notes'],
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'updated_by' => $request->user()->id,
                ]);

                $run = ScreeningRun::where('organization_id', $organizationId)
                    ->findOrFail($match->screening_run_id);
                ScreeningAuditLog::create([
                    'organization_id' => $organizationId,
                    'screening_run_id' => $run->id,
                    'screening_match_id' => $match->id,
                    'user_id' => $request->user()->id,
                    'action' => 'mlro_case_decision_applied',
                    'metadata' => ['from' => $oldStatus, 'to' => $newStatus],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        });

        return back()->with('success', $case->screening_match_id
            ? 'MLRO decision recorded on the case and linked screening candidate.'
            : 'MLRO decision recorded on the case.');
    }

    private function case(int $id, int $organizationId): ComplianceCase
    {
        return ComplianceCase::where('organization_id', $organizationId)->findOrFail($id);
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function recordAudit(
        Request $request,
        int $organizationId,
        ComplianceCase $case,
        string $action,
        ?array $metadata = null
    ): void {
        ComplianceCaseAuditLog::create([
            'organization_id' => $organizationId,
            'case_id' => $case->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
