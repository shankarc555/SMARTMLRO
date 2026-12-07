<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\KycCustomerReviewLog;
use App\Models\KycOwnershipAuditLog;
use App\Models\KycOwnershipRelationship;
use App\Services\OrganizationPermissionService;
use App\Services\KycOwnershipTraceService;
use App\Services\KycOwnershipExplorerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KycOwnershipController extends Controller
{
    public function __construct(
        private OrganizationPermissionService $permissions,
        private KycOwnershipTraceService $ownershipTrace,
        private KycOwnershipExplorerService $ownershipExplorer
    ) {
    }

    public function index(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->corporateCustomer($customer, $organizationId);

        $relationships = KycOwnershipRelationship::with([
            'ownerCustomer',
            'evidenceDocument',
            'creator',
            'reviewer',
        ])->where('organization_id', $organizationId)
            ->where('owned_customer_id', $customer->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $auditLogs = KycOwnershipAuditLog::with('user')
            ->where('organization_id', $organizationId)
            ->whereIn('relationship_id', $relationships->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('relationship_id');

        $ownerOptions = KycCustomer::where('organization_id', $organizationId)
            ->whereKeyNot($customer->id)
            ->orderBy('legal_name')
            ->get(['id', 'legal_name', 'customer_reference', 'customer_type']);

        $evidenceOptions = \App\Models\KycCustomerDocument::withTrashed()
            ->where('organization_id', $organizationId)
            ->where('kyc_customer_id', $customer->id)
            ->where(function ($query) use ($organizationId, $customer): void {
                $query->whereNull('deleted_at')
                    ->orWhereIn('id', KycOwnershipRelationship::where('organization_id', $organizationId)
                        ->where('owned_customer_id', $customer->id)
                        ->whereNotNull('evidence_document_id')
                        ->select('evidence_document_id'));
            })
            ->orderBy('document_category')
            ->get(['id', 'document_category', 'verification_status', 'created_at']);

        $shareholdingTotal = $relationships
            ->where('status', 'active')
            ->where('relationship_type', 'shareholder')
            ->sum(fn (KycOwnershipRelationship $relationship) => (float) $relationship->ownership_percentage);

        $role = (string) $request->attributes->get('organizationRole');

        $tracedIndividuals = $this->ownershipTrace->verifiedNaturalPersonInterests(
            $customer->id,
            $organizationId
        );
        $ownershipGraph = $this->ownershipExplorer->build($customer, $organizationId, $tracedIndividuals);

        return view('kyc.ownership.index', [
            'customer' => $customer,
            'relationships' => $relationships,
            'auditLogs' => $auditLogs,
            'ownerOptions' => $ownerOptions,
            'evidenceOptions' => $evidenceOptions,
            'shareholdingTotal' => $shareholdingTotal,
            'tracedIndividuals' => $tracedIndividuals,
            'ownershipGraph' => $ownershipGraph,
            'canManage' => $this->permissions->allows($role, 'ownership.manage'),
            'canReview' => $this->permissions->allows($role, 'ownership.review'),
        ]);
    }

    public function reviewQueue(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $relationships = KycOwnershipRelationship::with(['ownedCustomer', 'ownerCustomer'])
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('verification_status', 'pending')
            ->latest('created_at')
            ->paginate(25);

        return view('kyc.ownership.review-queue', compact('relationships'));
    }

    public function store(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->corporateCustomer($customer, $organizationId);

        $validated = $request->validate([
            'owner_customer_id' => [
                'nullable',
                'integer',
                Rule::exists('kyc_customers', 'id')->where('organization_id', $organizationId),
                Rule::notIn([$customer->id]),
            ],
            'owner_customer_type' => ['required_without:owner_customer_id', Rule::in(['individual', 'corporate'])],
            'owner_legal_name' => ['required_without:owner_customer_id', 'nullable', 'string', 'max:255'],
            'owner_date_of_birth' => ['nullable', 'date', 'before:today'],
            'owner_incorporation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'owner_nationality' => ['nullable', 'string', 'max:100'],
            'owner_country_of_incorporation' => ['nullable', 'string', 'max:100'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'relationship_type' => ['required', Rule::in(['shareholder', 'control_person'])],
            'ownership_percentage' => [
                'required_if:relationship_type,shareholder',
                'nullable',
                'numeric',
                'gt:0',
                'lte:100',
            ],
            'control_description' => ['required_if:relationship_type,control_person', 'nullable', 'string', 'max:2000'],
            'evidence_document_id' => [
                'nullable',
                'integer',
                Rule::exists('kyc_customer_documents', 'id')
                    ->where('organization_id', $organizationId)
                    ->where('kyc_customer_id', $customer->id)
                    ->whereNull('deleted_at'),
            ],
        ]);

        $owner = isset($validated['owner_customer_id'])
            ? KycCustomer::where('organization_id', $organizationId)->findOrFail($validated['owner_customer_id'])
            : null;

        if (!$owner) {
            $owner = new KycCustomer([
                'organization_id' => $organizationId,
                'customer_reference' => 'KYC-' . strtoupper(Str::random(10)),
                'customer_type' => $validated['owner_customer_type'],
                'legal_name' => $validated['owner_legal_name'],
                'date_of_birth' => $validated['owner_customer_type'] === 'individual'
                    ? ($validated['owner_date_of_birth'] ?? null) : null,
                'incorporation_date' => $validated['owner_customer_type'] === 'corporate'
                    ? ($validated['owner_incorporation_date'] ?? null) : null,
                'nationality' => $validated['owner_customer_type'] === 'individual'
                    ? ($validated['owner_nationality'] ?? null) : null,
                'country_of_incorporation' => $validated['owner_customer_type'] === 'corporate'
                    ? ($validated['owner_country_of_incorporation'] ?? null) : null,
                'email' => $validated['owner_email'] ?? null,
                'kyc_status' => 'pending',
                'risk_rating' => 'pending',
                'created_by' => $request->user()->id,
            ]);
        }

        DB::transaction(function () use ($owner, $organizationId, $customer, $validated, $request): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            KycCustomer::where('organization_id', $organizationId)
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$owner->exists) {
                $owner->save();
                KycCustomerReviewLog::create([
                    'organization_id' => $organizationId,
                    'customer_id' => $owner->id,
                    'user_id' => $request->user()->id,
                    'action' => 'customer_record_created',
                    'to_status' => 'pending',
                ]);
            }

            if ($this->hasOwnershipPath($owner->id, $customer->id, $organizationId)) {
                throw ValidationException::withMessages([
                    'owner_customer_id' => 'This relationship would create a circular ownership structure.',
                ]);
            }

            $duplicate = KycOwnershipRelationship::where('organization_id', $organizationId)
                ->where('owned_customer_id', $customer->id)
                ->where('owner_customer_id', $owner->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'owner_customer_id' => 'This owner is already linked. Edit or reactivate the existing relationship.',
                ]);
            }

            if ($validated['relationship_type'] === 'shareholder') {
                $this->assertShareholdingTotal(
                    $customer->id,
                    $organizationId,
                    (float) $validated['ownership_percentage']
                );
            }

            $relationship = KycOwnershipRelationship::create([
                'organization_id' => $organizationId,
                'owned_customer_id' => $customer->id,
                'owner_customer_id' => $owner->id,
                'relationship_type' => $validated['relationship_type'],
                'ownership_percentage' => $validated['relationship_type'] === 'shareholder'
                    ? $validated['ownership_percentage'] : null,
                'control_description' => $validated['control_description'] ?? null,
                'evidence_document_id' => $validated['evidence_document_id'] ?? null,
                'verification_status' => 'pending',
                'status' => 'active',
                'created_by' => $request->user()->id,
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $relationship,
                'created',
                ['relationship_type' => $relationship->relationship_type]
            );
            $this->reopenKycAfterOwnershipChange($request, $organizationId, $customer->id);
        });

        return back()->with('success', 'Ownership relationship added for MLRO review.');
    }

    public function update(Request $request, int $relationship)
    {
        $organizationId = $this->organizationId($request);
        $relationship = $this->relationship($relationship, $organizationId);

        $validated = $request->validate([
            'relationship_type' => ['required', Rule::in(['shareholder', 'control_person'])],
            'ownership_percentage' => [
                'required_if:relationship_type,shareholder',
                'nullable',
                'numeric',
                'gt:0',
                'lte:100',
            ],
            'control_description' => ['required_if:relationship_type,control_person', 'nullable', 'string', 'max:2000'],
            'evidence_document_id' => [
                'nullable',
                'integer',
                Rule::exists('kyc_customer_documents', 'id')
                    ->where('organization_id', $organizationId)
                    ->where('kyc_customer_id', $relationship->owned_customer_id),
            ],
        ]);

        if (!empty($validated['evidence_document_id'])
            && (int) $validated['evidence_document_id'] !== (int) $relationship->evidence_document_id
            && \App\Models\KycCustomerDocument::onlyTrashed()
                ->where('organization_id', $organizationId)
                ->where('kyc_customer_id', $relationship->owned_customer_id)
                ->whereKey($validated['evidence_document_id'])
                ->exists()) {
            throw ValidationException::withMessages([
                'evidence_document_id' => 'Archived documents cannot be linked to a new or different ownership relationship.',
            ]);
        }

        DB::transaction(function () use ($request, $organizationId, $relationship, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            DB::table('kyc_customers')
                ->where('organization_id', $organizationId)
                ->where('id', $relationship->owned_customer_id)
                ->lockForUpdate()
                ->first();

            $lockedRelationship = KycOwnershipRelationship::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($relationship->id);

            $materialChange = $lockedRelationship->relationship_type !== $validated['relationship_type']
                || (float) ($lockedRelationship->ownership_percentage ?? 0) !== (float) ($validated['ownership_percentage'] ?? 0)
                || $lockedRelationship->control_description !== ($validated['control_description'] ?? null);
            $materialChange = $materialChange
                || (int) ($lockedRelationship->evidence_document_id ?? 0) !== (int) ($validated['evidence_document_id'] ?? 0);
            $reviewReset = $materialChange && $lockedRelationship->verification_status !== 'pending';

            if ($validated['relationship_type'] === 'shareholder') {
                $this->assertShareholdingTotal(
                    $lockedRelationship->owned_customer_id,
                    $organizationId,
                    (float) $validated['ownership_percentage'],
                    $lockedRelationship->id
                );
            }

            $lockedRelationship->update([
                'relationship_type' => $validated['relationship_type'],
                'ownership_percentage' => $validated['relationship_type'] === 'shareholder'
                    ? $validated['ownership_percentage'] : null,
                'control_description' => $validated['control_description'] ?? null,
                'evidence_document_id' => $validated['evidence_document_id'] ?? null,
                ...($reviewReset ? [
                    'verification_status' => 'pending',
                    'verification_notes' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ] : []),
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $lockedRelationship,
                $reviewReset ? 'updated_review_reset' : 'updated',
                ['fields' => ['relationship_type', 'ownership_percentage', 'control_description', 'evidence_document_id']]
            );
            if ($materialChange) {
                $this->reopenKycAfterOwnershipChange($request, $organizationId, $lockedRelationship->owned_customer_id);
            }
        });

        return back()->with('success', 'Ownership relationship updated.');
    }

    public function setStatus(Request $request, int $relationship)
    {
        $organizationId = $this->organizationId($request);
        $relationship = $this->relationship($relationship, $organizationId);
        $validated = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);

        if ($validated['status'] === $relationship->status) {
            return back();
        }

        DB::transaction(function () use ($request, $organizationId, $relationship, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            DB::table('kyc_customers')
                ->where('organization_id', $organizationId)
                ->where('id', $relationship->owned_customer_id)
                ->lockForUpdate()
                ->first();

            $lockedRelationship = KycOwnershipRelationship::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($relationship->id);

            if ($lockedRelationship->status === $validated['status']) {
                return;
            }

            if ($validated['status'] === 'active') {
                if ($lockedRelationship->relationship_type === 'shareholder') {
                    $this->assertShareholdingTotal(
                        $lockedRelationship->owned_customer_id,
                        $organizationId,
                        (float) $lockedRelationship->ownership_percentage
                    );
                }

                if ($this->hasOwnershipPath(
                    $lockedRelationship->owner_customer_id,
                    $lockedRelationship->owned_customer_id,
                    $organizationId,
                    $lockedRelationship->id
                )) {
                    throw ValidationException::withMessages([
                        'status' => 'This relationship cannot be reactivated because it would create a circular structure.',
                    ]);
                }
            }

            $reviewReset = $validated['status'] === 'active'
                && $lockedRelationship->verification_status !== 'pending';
            $lockedRelationship->update([
                'status' => $validated['status'],
                ...($reviewReset ? [
                    'verification_status' => 'pending',
                    'verification_notes' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ] : []),
            ]);
            $this->recordAudit(
                $request,
                $organizationId,
                $lockedRelationship,
                $validated['status'] === 'active' ? ($reviewReset ? 'reactivated_review_reset' : 'reactivated') : 'deactivated'
            );
            $this->reopenKycAfterOwnershipChange($request, $organizationId, $lockedRelationship->owned_customer_id);
        });

        return back()->with('success', 'Ownership relationship status updated.');
    }

    public function review(Request $request, int $relationship)
    {
        $organizationId = $this->organizationId($request);
        $relationship = $this->relationship($relationship, $organizationId);
        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(['verified', 'rejected'])],
            'verification_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $organizationId, $relationship, $validated): void {
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $lockedRelationship=KycOwnershipRelationship::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($relationship->id);
            if($lockedRelationship->verification_status!=='pending'){
                throw ValidationException::withMessages(['verification_status'=>'This ownership version has already been reviewed. Edit it to reset review before submitting another MLRO decision.']);
            }
            $lockedRelationship->update([
                'verification_status' => $validated['verification_status'],
                'verification_notes' => $validated['verification_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $this->recordAudit(
                $request,
                $organizationId,
                $lockedRelationship,
                $validated['verification_status']
            );
            $this->reopenKycAfterOwnershipChange($request, $organizationId, $lockedRelationship->owned_customer_id);
        });

        return back()->with('success', 'Ownership review recorded by the MLRO.');
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function corporateCustomer(int $id, int $organizationId): KycCustomer
    {
        $customer = KycCustomer::where('organization_id', $organizationId)->findOrFail($id);
        abort_unless($customer->customer_type === 'corporate', 404);

        return $customer;
    }

    private function relationship(int $id, int $organizationId): KycOwnershipRelationship
    {
        return KycOwnershipRelationship::where('organization_id', $organizationId)->findOrFail($id);
    }

    private function assertShareholdingTotal(
        int $customerId,
        int $organizationId,
        float $proposedPercentage,
        ?int $exceptRelationshipId = null
    ): void {
        $existingTotal = KycOwnershipRelationship::where('organization_id', $organizationId)
            ->where('owned_customer_id', $customerId)
            ->where('status', 'active')
            ->where('relationship_type', 'shareholder')
            ->when($exceptRelationshipId, fn ($query) => $query->whereKeyNot($exceptRelationshipId))
            ->sum('ownership_percentage');

        if (((float) $existingTotal + $proposedPercentage) > 100.0000) {
            throw ValidationException::withMessages([
                'ownership_percentage' => 'Active direct shareholdings cannot total more than 100%.',
            ]);
        }
    }

    private function hasOwnershipPath(
        int $startCustomerId,
        int $targetCustomerId,
        int $organizationId,
        ?int $exceptRelationshipId = null
    ): bool {
        $pending = [$startCustomerId];
        $visited = [];

        while ($pending !== []) {
            $currentId = array_pop($pending);
            if ($currentId === $targetCustomerId) {
                return true;
            }
            if (isset($visited[$currentId])) {
                continue;
            }
            $visited[$currentId] = true;

            $owners = KycOwnershipRelationship::where('organization_id', $organizationId)
                ->where('owned_customer_id', $currentId)
                ->where('status', 'active')
                ->when($exceptRelationshipId, fn ($query) => $query->whereKeyNot($exceptRelationshipId))
                ->pluck('owner_customer_id');

            foreach ($owners as $ownerId) {
                $pending[] = (int) $ownerId;
            }
        }

        return false;
    }

    private function recordAudit(
        Request $request,
        int $organizationId,
        KycOwnershipRelationship $relationship,
        string $action,
        ?array $metadata = null
    ): void {
        KycOwnershipAuditLog::create([
            'organization_id' => $organizationId,
            'relationship_id' => $relationship->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    private function reopenKycAfterOwnershipChange(Request $request, int $organizationId, int $customerId): void
    {
        $customer = KycCustomer::where('organization_id', $organizationId)
            ->lockForUpdate()->findOrFail($customerId);
        if ($customer->kyc_status === 'pending') return;
        $from = $customer->kyc_status;
        $customer->update(['kyc_status' => 'pending']);
        KycCustomerReviewLog::create([
            'organization_id' => $organizationId,
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'action' => 'reopened_after_ownership_change',
            'from_status' => $from,
            'to_status' => 'pending',
        ]);
    }
}
