<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\KycCustomerAuditLog;
use App\Models\KycCustomerDraft;
use App\Models\KycCustomerDocument;
use App\Models\KycCustomerReviewLog;
use App\Models\ComplianceGovernanceAuditLog;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KycCustomerController extends Controller
{
    public function __construct(private OrganizationPermissionService $permissions)
    {
    }
    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $filters = $request->validate([
            'kyc_status' => ['nullable', Rule::in(['pending','in_review','approved','rejected','changes_requested'])],
            'review_required' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:120'],
            'customer_type' => ['nullable', Rule::in(['individual','corporate'])],
            'risk_rating' => ['nullable', Rule::in(['pending','low','medium','high','very_high','critical'])],
            'risk_review_due' => ['nullable', Rule::in(['overdue','upcoming','unscheduled'])],
            'sort' => ['nullable', Rule::in(['recent','name_asc','name_desc','reference'])],
        ]);
        $query = KycCustomer::where('organization_id', $organization->id);
        if (!empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(fn ($builder) => $builder->where('legal_name', 'like', '%' . addcslashes($term, '%_\\\\') . '%')
                ->orWhere('customer_reference', 'like', '%' . addcslashes($term, '%_\\\\') . '%'));
        }
        if (!empty($filters['customer_type'])) $query->where('customer_type', $filters['customer_type']);
        if (!empty($filters['risk_rating'])) $query->where('risk_rating', $filters['risk_rating']);
        if (($filters['risk_review_due'] ?? null) === 'overdue') $query->whereNotNull('next_review_due_at')->whereDate('next_review_due_at', '<', today());
        if (($filters['risk_review_due'] ?? null) === 'upcoming') $query->whereBetween('next_review_due_at', [today()->toDateString(), today()->addDays(30)->toDateString()]);
        if (($filters['risk_review_due'] ?? null) === 'unscheduled') $query->whereNull('next_review_due_at')->whereIn('risk_rating', ['low','medium','high','very_high','critical']);
        if (($filters['review_required'] ?? false) && $request->boolean('review_required')) {
            $query->whereIn('kyc_status', ['pending','changes_requested']);
        } elseif (!empty($filters['kyc_status'])) {
            $query->where('kyc_status', $filters['kyc_status']);
        }
        $query = match ($filters['sort'] ?? 'recent') {
            'name_asc' => $query->orderBy('legal_name'),
            'name_desc' => $query->orderByDesc('legal_name'),
            'reference' => $query->orderBy('customer_reference'),
            default => $query->latest(),
        };
        $customers = $query->paginate(15)->withQueryString();

        return view('kyc.customers.index', compact('organization', 'customers', 'filters'));
    }

    public function create(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $drafts = KycCustomerDraft::where('organization_id', $organizationId)
            ->where('user_id', $request->user()->id)
            ->where('expires_at', '>', now())
            ->latest('updated_at')
            ->limit(20)
            ->get(['public_id', 'updated_at', 'expires_at']);
        $draft = null;
        if ($request->filled('draft')) {
            $draftId = $request->validate(['draft' => ['required', 'uuid']])['draft'];
            $draft = KycCustomerDraft::where('organization_id', $organizationId)
                ->where('user_id', $request->user()->id)
                ->where('expires_at', '>', now())
                ->where('public_id', $draftId)
                ->firstOrFail();
        }

        return view('kyc.customers.create', compact('organization', 'drafts', 'draft'));
    }

    public function saveDraft(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $validated = $request->validate([
            'draft_id' => ['nullable', 'uuid'],
            'customer_type' => ['nullable', Rule::in(['individual', 'corporate'])],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'given_name' => ['nullable', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'family_name' => ['nullable', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'incorporation_date' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'country_of_incorporation' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'id_document_type' => ['nullable', 'string', 'max:50'],
            'id_number' => ['nullable', 'string', 'max:255'],
            'id_expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $draftFields = [
            'customer_type', 'legal_name', 'given_name', 'middle_name', 'family_name', 'trading_name', 'date_of_birth', 'incorporation_date',
            'nationality', 'country_of_incorporation', 'email', 'phone', 'id_document_type',
            'id_number', 'id_expiry_date', 'notes',
        ];
        $data = array_fill_keys($draftFields, null);
        foreach ($draftFields as $field) {
            $data[$field] = isset($validated[$field]) && $validated[$field] !== '' ? $validated[$field] : null;
        }
        if ($data['customer_type'] === 'individual') {
            $data['incorporation_date'] = $data['country_of_incorporation'] = null;
        } elseif ($data['customer_type'] === 'corporate') {
            $data['date_of_birth'] = $data['nationality'] = null;
            $data['given_name'] = $data['middle_name'] = $data['family_name'] = null;
        }

        $draft = DB::transaction(function () use ($request, $organizationId, $validated, $data): KycCustomerDraft {
            $membership = DB::table('organization_user')
                ->where('organization_id', $organizationId)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();
            abort_unless($membership, 404);
            $query = KycCustomerDraft::where('organization_id', $organizationId)
                ->where('user_id', $request->user()->id)
                ->where('expires_at', '>', now());
            if (empty($validated['draft_id']) && (clone $query)->lockForUpdate()->count() >= 20) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'draft_id' => 'You already have 20 active drafts in this organization. Delete an old draft before saving another.',
                ]);
            }
            $draft = !empty($validated['draft_id'])
                ? $query->lockForUpdate()->where('public_id', $validated['draft_id'])->firstOrFail()
                : new KycCustomerDraft([
                    'organization_id' => $organizationId,
                    'user_id' => $request->user()->id,
                    'public_id' => (string) Str::uuid(),
                ]);
            $draft->data = $data;
            $draft->expires_at = now()->addDays(30);
            $draft->save();

            ComplianceGovernanceAuditLog::create([
                'organization_id' => $organizationId,
                'subject_type' => 'customer_onboarding_draft',
                'subject_id' => $draft->id,
                'user_id' => $request->user()->id,
                'action' => 'customer_onboarding_draft_saved',
                'metadata' => ['field_count' => count(array_filter($data, fn ($value) => $value !== null && $value !== ''))],
                'created_at' => now(),
            ]);
            return $draft;
        });

        return redirect()->route('kyc.customers.create', ['draft' => $draft->public_id])
            ->with('success', 'Onboarding draft saved securely. It expires in 30 days.');
    }

    public function deleteDraft(Request $request, string $draft)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $draft = DB::transaction(function () use ($request, $organizationId, $draft): KycCustomerDraft {
            $record = KycCustomerDraft::where('organization_id', $organizationId)
                ->where('user_id', $request->user()->id)
                ->where('public_id', $draft)
                ->lockForUpdate()
                ->firstOrFail();
            $record->delete();
            ComplianceGovernanceAuditLog::create([
                'organization_id' => $organizationId,
                'subject_type' => 'customer_onboarding_draft',
                'subject_id' => $record->id,
                'user_id' => $request->user()->id,
                'action' => 'customer_onboarding_draft_deleted',
                'metadata' => [],
                'created_at' => now(),
            ]);
            return $record;
        });

        return redirect()->route('kyc.customers.create')
            ->with('success', 'Onboarding draft deleted.');
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $validated = $this->validatedCustomerData($request);
        $draftId = $request->validate(['draft_id' => ['nullable', 'uuid']])['draft_id'] ?? null;
        $customer = DB::transaction(function () use ($request, $organization, $validated, $draftId): KycCustomer {
            $draft = $draftId === null ? null : KycCustomerDraft::where('organization_id', $organization->id)
                ->where('user_id', $request->user()->id)
                ->where('expires_at', '>', now())
                ->where('public_id', $draftId)
                ->lockForUpdate()
                ->firstOrFail();
            $customer = KycCustomer::create(array_merge($validated, [
                'organization_id' => $organization->id,
                'customer_reference' => 'KYC-' . strtoupper(Str::random(10)),
                'kyc_status' => 'pending',
                'risk_rating' => 'pending',
                'created_by' => $request->user()->id,
            ]));
            $this->recordCustomerAudit($request, $customer, 'customer_record_created', array_keys($validated));
            KycCustomerReviewLog::create([
                'organization_id' => $organization->id,
                'customer_id' => $customer->id,
                'user_id' => $request->user()->id,
                'action' => 'customer_record_created',
                'to_status' => 'pending',
            ]);
            if ($draft) {
                $draftIdForAudit = $draft->id;
                $draft->delete();
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $organization->id,
                    'subject_type' => 'customer_onboarding_draft',
                    'subject_id' => $draftIdForAudit,
                    'user_id' => $request->user()->id,
                    'action' => 'customer_onboarding_draft_completed',
                    'metadata' => [],
                    'created_at' => now(),
                ]);
            }
            return $customer;
        });

        return redirect()->route('kyc.customers.show', $customer)
            ->with('success', 'Customer record created successfully.');
    }

    public function edit(Request $request, int $customer)
    {
        $organization = $request->attributes->get('currentOrganization');
        $customer = KycCustomer::where('organization_id', $organization->id)->findOrFail($customer);
        return view('kyc.customers.edit', compact('organization', 'customer'));
    }

    public function update(Request $request, int $customer)
    {
        $organization = $request->attributes->get('currentOrganization');
        $validated = $this->validatedCustomerData($request);
        DB::transaction(function () use ($request, $organization, $customer, $validated): void {
            $record = KycCustomer::where('organization_id', $organization->id)->lockForUpdate()->findOrFail($customer);
            $changedFields = [];
            foreach ($validated as $field => $value) {
                $oldValue = $record->getAttribute($field);
                if ($oldValue instanceof \DateTimeInterface) {
                    $oldValue = $oldValue->format('Y-m-d');
                }
                if ($value === '') $value = null;
                if ((string) ($oldValue ?? '') !== (string) ($value ?? '')) $changedFields[] = $field;
            }
            $record->update($validated);
            if ($changedFields !== []) {
                $this->recordCustomerAudit($request, $record, 'customer_profile_updated', $changedFields);
                if ($record->kyc_status !== 'pending') {
                    $previousStatus = $record->kyc_status;
                    $record->update(['kyc_status' => 'pending']);
                    KycCustomerReviewLog::create([
                        'organization_id' => $organization->id,
                        'customer_id' => $record->id,
                        'user_id' => $request->user()->id,
                        'action' => 'reopened_after_profile_update',
                        'from_status' => $previousStatus,
                        'to_status' => 'pending',
                    ]);
                }
            }
        });

        return redirect()->route('kyc.customers.show', $customer)
            ->with('success', 'Customer profile updated. KYC was returned to pending where a review had already started or concluded; risk ratings and ownership or screening decisions were not changed.');
    }

    public function startKycReview(Request $request, int $customer)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        DB::transaction(function () use ($request, $organizationId, $customer): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $record = KycCustomer::where('organization_id', $organizationId)->lockForUpdate()->findOrFail($customer);
            if (!in_array($record->kyc_status, ['pending', 'changes_requested'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['kyc_status' => 'Only a pending or returned KYC record can enter review.']);
            }
            $from = $record->kyc_status;
            $record->update(['kyc_status' => 'in_review']);
            KycCustomerReviewLog::create([
                'organization_id' => $organizationId,
                'customer_id' => $record->id,
                'user_id' => $request->user()->id,
                'action' => 'review_started',
                'from_status' => $from,
                'to_status' => 'in_review',
            ]);
        });
        return back()->with('success', 'Customer KYC record moved into review. Only the MLRO can record its final decision.');
    }

    public function decideKyc(Request $request, int $customer)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved','rejected','changes_requested'])],
            'rationale' => ['required', 'string', 'max:10000'],
        ]);
        DB::transaction(function () use ($request, $organizationId, $customer, $validated): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $record = KycCustomer::where('organization_id', $organizationId)->lockForUpdate()->findOrFail($customer);
            if (!in_array($record->kyc_status, ['pending','in_review','changes_requested'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['decision' => 'A final KYC decision is already recorded. Update the customer profile or add new evidence to reopen review.']);
            }
            $from = $record->kyc_status;
            $record->update(['kyc_status' => $validated['decision']]);
            KycCustomerReviewLog::create([
                'organization_id' => $organizationId,
                'customer_id' => $record->id,
                'user_id' => $request->user()->id,
                'action' => 'mlro_' . $validated['decision'],
                'from_status' => $from,
                'to_status' => $validated['decision'],
                'rationale' => $validated['rationale'],
            ]);
        });
        return back()->with('success', 'MLRO KYC decision recorded with encrypted rationale.');
    }

    public function show(Request $request, int $customer)
    {
        $organization = $request->attributes->get('currentOrganization');

        $customer = KycCustomer::where('organization_id', $organization->id)
            ->findOrFail($customer);

        $canViewIdentity = $this->permissions->allows(
            (string) $request->attributes->get('organizationRole'),
            'customers.identity.view'
        );
        $canManageCustomer = $this->permissions->allows(
            (string) $request->attributes->get('organizationRole'),
            'customers.manage'
        );
        $canOpenCase = $this->permissions->allows(
            (string) $request->attributes->get('organizationRole'),
            'cases.investigate'
        );
        $auditLogs = KycCustomerAuditLog::with('user')
            ->where('organization_id', $organization->id)
            ->where('customer_id', $customer->id)
            ->latest('created_at')->limit(30)->get();
        $kycReviews = KycCustomerReviewLog::with('user')
            ->where('organization_id', $organization->id)
            ->where('customer_id', $customer->id)
            ->latest('created_at')->limit(30)->get();
        $role = (string) $request->attributes->get('organizationRole');
        $canStartKycReview = $this->permissions->allows($role, 'kyc.review');
        $canDecideKyc = $this->permissions->allows($role, 'kyc.approve');
        $canManageDocuments = $this->permissions->allows($role, 'customers.documents.manage');
        $canViewDocuments = $this->permissions->allows($role, 'customers.documents.view');
        $canViewOwnership = $this->permissions->allows($role, 'ownership.view');
        $canViewRisk = $this->permissions->allows($role, 'risk.view');
        $canViewScreening = $this->permissions->allows($role, 'screening.view');
        $documentCount = $canViewDocuments
            ? KycCustomerDocument::where('organization_id', $organization->id)
                ->where('kyc_customer_id', $customer->id)
                ->count()
            : null;

        return view('kyc.customers.show', compact('organization', 'customer', 'canViewIdentity', 'canManageCustomer', 'canOpenCase', 'auditLogs', 'kycReviews', 'canStartKycReview', 'canDecideKyc', 'canManageDocuments', 'canViewDocuments', 'canViewOwnership', 'canViewRisk', 'canViewScreening', 'documentCount'));
    }

    private function validatedCustomerData(Request $request): array
    {
        $validated = $request->validate([
            'customer_type' => ['required', Rule::in(['individual', 'corporate'])],
            'legal_name' => ['required', 'string', 'max:255'],
            'given_name' => ['nullable', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'family_name' => ['nullable', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'incorporation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'country_of_incorporation' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'id_document_type' => ['nullable', 'string', 'max:50'],
            'id_number' => ['nullable', 'string', 'max:255'],
            'id_expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($validated['customer_type'] === 'individual') {
            $validated['incorporation_date'] = null;
            $validated['country_of_incorporation'] = null;
        } else {
            $validated['date_of_birth'] = null;
            $validated['nationality'] = null;
            $validated['given_name'] = $validated['middle_name'] = $validated['family_name'] = null;
        }
        return $validated;
    }

    private function recordCustomerAudit(Request $request, KycCustomer $customer, string $action, array $fields): void
    {
        KycCustomerAuditLog::create([
            'organization_id' => $customer->organization_id,
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'metadata' => ['changed_fields' => array_values($fields)],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
