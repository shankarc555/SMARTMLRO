<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\KycEddTask;
use App\Models\KycCustomerDocument;
use App\Models\KycRiskAssessment;
use App\Models\KycRiskAuditLog;
use App\Models\KycRiskMethodology;
use App\Services\OrganizationPermissionService;
use App\Services\KycRiskScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KycRiskAssessmentController extends Controller
{
    private const FACTORS = [
        'customer_profile',
        'geographic_exposure',
        'products_services',
        'delivery_channel',
        'transaction_profile',
        'ownership_transparency',
    ];

    public function __construct(
        private OrganizationPermissionService $permissions,
        private KycRiskScoringService $scoring
    ) {
    }

    public function index(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);
        $assessments = KycRiskAssessment::with([
            'creator',
            'reviewer',
            'eddTasks.assignee',
            'eddTasks.evidenceDocument',
        ])->where('organization_id', $organizationId)
            ->where('customer_id', $customer->id)
            ->latest('version')
            ->get();

        $auditLogs = KycRiskAuditLog::with('user')
            ->where('organization_id', $organizationId)
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('assessment_id');

        $organization = $request->attributes->get('currentOrganization');
        $activeMembers = $organization->users()
            ->wherePivot('status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name']);

        $role = (string) $request->attributes->get('organizationRole');
        $activeMethodology = \App\Models\KycRiskMethodology::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->first();
        $evidenceOptions = KycCustomerDocument::where('organization_id', $organizationId)
            ->where('kyc_customer_id', $customer->id)
            ->whereNull('deleted_at')
            ->orderBy('document_category')
            ->get(['id', 'document_category', 'verification_status', 'created_at']);

        return view('kyc.risk.index', [
            'customer' => $customer,
            'assessments' => $assessments,
            'auditLogs' => $auditLogs,
            'activeMembers' => $activeMembers,
            'canAssess' => $this->permissions->allows($role, 'risk.assess'),
            'canManageEdd' => $this->permissions->allows($role, 'edd.manage'),
            'canApprove' => $this->permissions->allows($role, 'risk.approve'),
            'canManageMethodology' => $this->permissions->allows($role, 'risk.methodology.manage'),
            'hasPendingAssessment' => $assessments->contains('status', 'pending_mlro'),
            'activeMethodology' => $activeMethodology,
            'evidenceOptions' => $evidenceOptions,
            'factors' => self::FACTORS,
        ]);
    }

    public function eddQueue(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['open','in_progress','completed','waived'])],
            'due' => ['nullable', Rule::in(['overdue','upcoming','unscheduled'])],
            'assignment' => ['nullable', Rule::in(['mine','unassigned'])],
        ]);
        $query = KycEddTask::with(['assessment.customer', 'assignee', 'evidenceDocument'])
            ->where('organization_id', $organizationId);
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->whereIn('status', ['open','in_progress']);
        }
        if (($filters['due'] ?? null) === 'overdue') $query->whereNotNull('due_date')->whereDate('due_date','<',today());
        if (($filters['due'] ?? null) === 'upcoming') $query->whereNotNull('due_date')->whereBetween('due_date',[today()->toDateString(),today()->addDays(14)->toDateString()]);
        if (($filters['due'] ?? null) === 'unscheduled') $query->whereNull('due_date');
        if (($filters['assignment'] ?? null) === 'mine') $query->where('assigned_to',$request->user()->id);
        if (($filters['assignment'] ?? null) === 'unassigned') $query->whereNull('assigned_to');
        $tasks = $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')->latest('created_at')->paginate(25)->withQueryString();

        return view('kyc.risk.edd-queue', compact('tasks','filters'));
    }

    public function reviewQueue(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $assessments = KycRiskAssessment::with(['customer','creator'])
            ->where('organization_id', $organizationId)
            ->where('status', 'pending_mlro')
            ->latest('created_at')->paginate(25)->withQueryString();
        return view('kyc.risk.review-queue', compact('assessments'));
    }

    public function store(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);

        $rules = [
            'rationale' => ['required', 'string', 'max:10000'],
        ];
        foreach (self::FACTORS as $factor) {
            $rules["factors.{$factor}.rating"] = ['required', Rule::in(['low', 'medium', 'high'])];
            $rules["factors.{$factor}.notes"] = ['nullable', 'string', 'max:2000'];
        }

        $validated = $request->validate($rules);
        $methodology = KycRiskMethodology::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->first();

        if (!$methodology) {
            throw ValidationException::withMessages([
                'proposed_rating' => 'An MLRO must configure an active risk methodology before assessments can be submitted.',
            ]);
        }

        DB::transaction(function () use ($customer, $organizationId, $validated, $methodology, $request): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $methodology=KycRiskMethodology::where('organization_id',$organizationId)
                ->whereKey($methodology->id)->where('is_active',true)->lockForUpdate()->first();
            if(!$methodology){
                throw ValidationException::withMessages(['proposed_rating'=>'The active risk methodology changed. Reload the page and submit the assessment again.']);
            }
            $scored=$this->scoring->calculate($validated['factors'],$methodology);
            $factorSnapshot=$validated['factors'];
            $factorSnapshot['_methodology_snapshot']=[
                'version'=>$methodology->version,
                'factor_weights'=>$methodology->factor_weights,
                'review_intervals'=>$methodology->review_intervals ?? [],
                'edd_trigger_ratings'=>$methodology->edd_trigger_ratings ?? [],
                'thresholds'=>['low_max'=>(float)$methodology->low_max,'medium_max'=>(float)$methodology->medium_max,'high_max'=>(float)$methodology->high_max],
                'rating_points'=>['low'=>0,'medium'=>50,'high'=>100],
            ];
            KycCustomer::where('organization_id', $organizationId)
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pendingExists = KycRiskAssessment::where('organization_id', $organizationId)
                ->where('customer_id', $customer->id)
                ->where('status', 'pending_mlro')
                ->exists();

            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'proposed_rating' => 'An assessment is already awaiting MLRO review.',
                ]);
            }

            $version = ((int) KycRiskAssessment::where('organization_id', $organizationId)
                ->where('customer_id', $customer->id)
                ->max('version')) + 1;

            $assessment = KycRiskAssessment::create([
                'organization_id' => $organizationId,
                'customer_id' => $customer->id,
                'version' => $version,
                'methodology_version' => 'org-v' . $methodology->version,
                'proposed_rating' => $scored['rating'],
                'risk_score' => $scored['score'],
                'factors' => $factorSnapshot,
                'rationale' => $validated['rationale'],
                'status' => 'pending_mlro',
                'created_by' => $request->user()->id,
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $assessment,
                null,
                'submitted',
                [
                    'version' => $version,
                    'proposed_rating' => $assessment->proposed_rating,
                    'risk_score' => $assessment->risk_score,
                ]
            );
        });

        return back()->with('success', 'Risk assessment submitted for MLRO review.');
    }

    public function review(Request $request, int $assessment)
    {
        $organizationId = $this->organizationId($request);
        $assessment = $this->assessment($assessment, $organizationId);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'changes_requested', 'not_approved'])],
            'final_rating' => [
                'required_if:status,approved',
                'nullable',
                Rule::in(['low', 'medium', 'high', 'very_high']),
            ],
            'review_notes' => [
                'required_if:status,changes_requested,not_approved',
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        if ($assessment->status !== 'pending_mlro') {
            throw ValidationException::withMessages([
                'status' => 'Only assessments awaiting MLRO review can receive a decision.',
            ]);
        }

        DB::transaction(function () use ($request, $organizationId, $assessment, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();

            $assessment = KycRiskAssessment::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($assessment->id);

            if ($assessment->status !== 'pending_mlro') {
                throw ValidationException::withMessages([
                    'status' => 'This assessment has already been reviewed.',
                ]);
            }

            if ($validated['status'] === 'approved'
                && (int) $assessment->version < (int) KycRiskAssessment::where('organization_id',$organizationId)
                    ->where('customer_id',$assessment->customer_id)
                    ->max('version')) {
                throw ValidationException::withMessages([
                    'status' => 'A newer risk assessment exists. Review the latest version before setting the customer’s current rating.',
                ]);
            }

            $assessment->update([
                'status' => $validated['status'],
                'final_rating' => $validated['status'] === 'approved'
                    ? $validated['final_rating'] : null,
                'review_notes' => $validated['review_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($validated['status'] === 'approved') {
                $reviewIntervals = data_get($assessment->factors, '_methodology_snapshot.review_intervals', []);
                $intervalMonths = is_array($reviewIntervals) ? ($reviewIntervals[$validated['final_rating']] ?? null) : null;
                $reviewDueAt = $intervalMonths ? today()->addMonthsNoOverflow((int) $intervalMonths) : null;
                KycCustomer::where('organization_id', $organizationId)
                    ->whereKey($assessment->customer_id)
                    ->update(['risk_rating' => $validated['final_rating'], 'next_review_due_at' => $reviewDueAt]);
                $eddTriggers = data_get($assessment->factors, '_methodology_snapshot.edd_trigger_ratings', []);
                if (is_array($eddTriggers) && in_array($validated['final_rating'], $eddTriggers, true)) {
                    $task = KycEddTask::create([
                        'organization_id' => $organizationId,
                        'assessment_id' => $assessment->id,
                        'category' => 'other',
                        'title' => 'Risk-triggered enhanced due diligence review',
                        'description' => 'Created by organization methodology v' . ((int) data_get($assessment->factors, '_methodology_snapshot.version', 0)) . ' after MLRO approval of a ' . str_replace('_', ' ', $validated['final_rating']) . ' rating. Define the EDD scope, assign an owner, and set an organization-appropriate due date.',
                        'status' => 'open',
                        'created_by' => $request->user()->id,
                    ]);
                    $this->recordAudit(
                        $request,
                        $organizationId,
                        $assessment,
                        $task,
                        'edd_task_created_by_risk_methodology',
                        ['rating' => $validated['final_rating'], 'category' => $task->category]
                    );
                }
            } else {
                $reviewDueAt = null;
            }

            $this->recordAudit(
                $request,
                $organizationId,
                $assessment,
                null,
                $validated['status'],
                ['final_rating' => $validated['final_rating'] ?? null, 'next_review_due_at' => $reviewDueAt?->toDateString()]
            );
        });

        return back()->with('success', 'MLRO risk decision recorded.');
    }

    public function addEddTask(Request $request, int $assessment)
    {
        $organizationId = $this->organizationId($request);
        $assessment = $this->assessment($assessment, $organizationId);
        if ($assessment->status !== 'approved') {
            throw ValidationException::withMessages([
                'title' => 'EDD tasks can be added after the MLRO approves the assessment.',
            ]);
        }

        $validated = $request->validate([
            'category' => ['required', Rule::in([
                'identity',
                'ownership',
                'source_of_funds',
                'source_of_wealth',
                'business_activity',
                'transaction_profile',
                'other',
            ])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('organization_user', 'user_id')
                    ->where('organization_id', $organizationId)
                    ->where('status', 'active'),
            ],
            'due_date' => ['nullable', 'date'],
            'evidence_document_id' => [
                'nullable',
                'integer',
                Rule::exists('kyc_customer_documents', 'id')
                    ->where('organization_id', $organizationId)
                    ->where('kyc_customer_id', $assessment->customer_id)
                    ->whereNull('deleted_at'),
            ],
        ]);

        DB::transaction(function () use ($request, $organizationId, $assessment, $validated): void {
            $task = KycEddTask::create([
                'organization_id' => $organizationId,
                'assessment_id' => $assessment->id,
                'category' => $validated['category'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => 'open',
                'assigned_to' => $validated['assigned_to'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'evidence_document_id' => $validated['evidence_document_id'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $assessment,
                $task,
                'edd_task_created',
                [
                    'category' => $task->category,
                    'evidence_document_linked' => $task->evidence_document_id !== null,
                ]
            );
        });

        return back()->with('success', 'EDD task added.');
    }

    public function updateEddTask(Request $request, int $task)
    {
        $organizationId = $this->organizationId($request);
        $task = KycEddTask::where('organization_id', $organizationId)->findOrFail($task);
        $assessment = KycRiskAssessment::where('organization_id', $organizationId)
            ->findOrFail($task->assessment_id);
        if ($task->status === 'waived'
            && !$this->permissions->allows(
                (string) $request->attributes->get('organizationRole'),
                'edd.waive'
            )) {
            abort(403, 'Only the MLRO may change a waived EDD task.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'completed', 'waived'])],
            'evidence_notes' => [
                'required_if:status,completed,waived',
                'nullable',
                'string',
                'max:10000',
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('organization_user', 'user_id')
                    ->where('organization_id', $organizationId)
                    ->where('status', 'active'),
            ],
            'due_date' => ['nullable', 'date'],
            'evidence_document_id' => [
                'nullable',
                'integer',
                Rule::exists('kyc_customer_documents', 'id')
                    ->where('organization_id', $organizationId)
                    ->where('kyc_customer_id', $assessment->customer_id),
            ],
        ]);

        if (!empty($validated['evidence_document_id'])
            && (int) $validated['evidence_document_id'] !== (int) $task->evidence_document_id
            && KycCustomerDocument::onlyTrashed()
                ->where('organization_id', $organizationId)
                ->where('kyc_customer_id', $assessment->customer_id)
                ->whereKey($validated['evidence_document_id'])
                ->exists()) {
            throw ValidationException::withMessages([
                'evidence_document_id' => 'Archived documents cannot be linked to a new or different EDD task.',
            ]);
        }

        if ($validated['status'] === 'waived'
            && !$this->permissions->allows(
                (string) $request->attributes->get('organizationRole'),
                'edd.waive'
            )) {
            abort(403, 'Only the MLRO may waive an EDD task.');
        }

        DB::transaction(function () use ($request, $organizationId, $task, $validated): void {
            $lockedTask = KycEddTask::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($task->id);
            $role = (string) $request->attributes->get('organizationRole');
            if (($lockedTask->status === 'waived' || $validated['status'] === 'waived')
                && !$this->permissions->allows($role, 'edd.waive')) {
                abort(403, 'Only the MLRO may waive or change a waived EDD task.');
            }
            $assessment = KycRiskAssessment::where('organization_id', $organizationId)
                ->findOrFail($lockedTask->assessment_id);
            $oldValues = [
                'status' => $lockedTask->status,
                'assigned_to' => $lockedTask->assigned_to,
                'due_date' => $lockedTask->due_date?->format('Y-m-d'),
                'evidence_notes' => $lockedTask->evidence_notes,
                'evidence_document_id' => $lockedTask->evidence_document_id,
            ];
            $evidenceChanged = $oldValues['evidence_notes'] !== ($validated['evidence_notes'] ?? null)
                || (int) ($oldValues['evidence_document_id'] ?? 0) !== (int) ($validated['evidence_document_id'] ?? 0);
            $nextStatus = $validated['status'];
            if ($oldValues['status'] === 'completed'
                && $nextStatus === 'completed'
                && $evidenceChanged) {
                $nextStatus = 'in_progress';
            }
            $lockedTask->update([
                'status' => $nextStatus,
                'evidence_notes' => $validated['evidence_notes'] ?? null,
                'evidence_document_id' => $validated['evidence_document_id'] ?? null,
                'assigned_to' => $validated['assigned_to'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'updated_by' => $request->user()->id,
                'completed_at' => in_array($nextStatus, ['completed', 'waived'], true)
                    ? now() : null,
            ]);

            $changedFields = [];
            if ($oldValues['status'] !== $lockedTask->status) {
                $changedFields[] = 'status';
            }
            if ((int) ($oldValues['assigned_to'] ?? 0) !== (int) ($lockedTask->assigned_to ?? 0)) {
                $changedFields[] = 'assignee';
            }
            if ($oldValues['due_date'] !== $lockedTask->due_date?->format('Y-m-d')) {
                $changedFields[] = 'due_date';
            }
            if ($oldValues['evidence_notes'] !== $lockedTask->evidence_notes) {
                $changedFields[] = 'evidence_notes';
            }
            if ((int) ($oldValues['evidence_document_id'] ?? 0) !== (int) ($lockedTask->evidence_document_id ?? 0)) {
                $changedFields[] = 'evidence_document';
            }

            if ($changedFields !== []) {
                $this->recordAudit(
                    $request,
                    $organizationId,
                    $assessment,
                    $lockedTask,
                    'edd_task_updated',
                    [
                        'changed_fields' => $changedFields,
                        'status' => [
                            'from' => $oldValues['status'],
                            'to' => $lockedTask->status,
                        ],
                        'evidence_content_recorded' => false,
                    ]
                );
            }
        });

        return back()->with('success', 'EDD task updated.');
    }

    private function customer(int $id, int $organizationId): KycCustomer
    {
        return KycCustomer::where('organization_id', $organizationId)->findOrFail($id);
    }

    private function assessment(int $id, int $organizationId): KycRiskAssessment
    {
        return KycRiskAssessment::where('organization_id', $organizationId)->findOrFail($id);
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function recordAudit(
        Request $request,
        int $organizationId,
        KycRiskAssessment $assessment,
        ?KycEddTask $task,
        string $action,
        ?array $metadata = null
    ): void {
        KycRiskAuditLog::create([
            'organization_id' => $organizationId,
            'assessment_id' => $assessment->id,
            'edd_task_id' => $task?->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
