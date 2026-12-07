<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\ComplianceCase;
use App\Models\ScreeningAuditLog;
use App\Models\ScreeningMatch;
use App\Models\ScreeningRun;
use App\Services\OrganizationPermissionService;
use App\Services\OrganizationProviderConsentService;
use App\Services\Screening\ScreeningProvider;
use App\Services\Screening\ScreeningResponse;
use App\Services\Screening\ScreeningProviderProfile;
use App\Services\Screening\ScreeningSubject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;
use Throwable;

class ScreeningController extends Controller
{
    private const CATEGORIES = ['sanctions', 'pep', 'adverse_media'];

    public function __construct(
        private ScreeningProvider $provider,
        private OrganizationPermissionService $permissions,
        private OrganizationProviderConsentService $providerConsents
    ) {
    }

    public function index(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = KycCustomer::where('organization_id', $organizationId)->findOrFail($customer);
        $runs = ScreeningRun::with(['initiator', 'matches.reviewer', 'matches.complianceCase', 'auditLogs.user'])
            ->where('organization_id', $organizationId)
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();
        $role = (string) $request->attributes->get('organizationRole');
        $providerInfo = $this->providerInfo();
        $currentSubject = $this->subjectForCustomer($customer);
        foreach ($runs as $run) {
            if (!$run->subject_fingerprint || !is_array($run->subject_fields)) {
                $run->freshness_status = 'unknown';
                continue;
            }

            $runSubject = $currentSubject->only($run->subject_fields);
            $sameProfile = hash_equals(
                (string) $run->subject_fingerprint,
                $this->subjectFingerprint($run->subject_fields, $runSubject)
            );
            $sameProviderScope = $run->provider_key === $this->provider->key()
                && $run->provider_version === $this->provider->version()
                && hash_equals((string) $run->scope_statement, (string) $providerInfo['scope']);
            $run->freshness_status = $sameProfile && $sameProviderScope ? 'current' : 'changed';
        }
        $consentGranted = $this->providerConsents->allows($organizationId, $providerInfo);

        return view('screening.index', [
            'customer' => $customer,
            'runs' => $runs,
            'categories' => $providerInfo['categories'],
            'providerLabel' => $this->provider->label(),
            'providerScope' => $providerInfo['scope'],
            'providerExternal' => $providerInfo['external'],
            'providerReady' => $this->provider->isReady(),
            'providerReadinessNote' => $this->provider->readinessStatement(),
            'externalTransferEnabled' => (bool) config('screening.external_data_approved'),
            'canRun' => $this->permissions->allows($role, 'screening.run')
                && $this->provider->isReady()
                && (!$providerInfo['external'] || (config('screening.external_data_approved') && $consentGranted)),
            'needsProviderConsent' => $providerInfo['external'] && !$consentGranted,
            'canTriage' => $this->permissions->allows($role, 'screening.triage'),
            'canDecide' => $this->permissions->allows($role, 'screening.decide'),
            'canInvestigate' => $this->permissions->allows($role, 'cases.investigate'),
        ]);
    }

    public function reviewQueue(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'review_status' => ['nullable', Rule::in(['pending', 'in_review', 'escalated'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = ScreeningMatch::with(['run.initiator', 'run.customer', 'reviewer', 'complianceCase'])
            ->where('organization_id', $organizationId)
            ->whereIn('review_status', ['pending', 'in_review', 'escalated']);

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (!empty($filters['review_status'])) {
            $query->where('review_status', $filters['review_status']);
        }
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($query) use ($search): void {
                $query->where('candidate_name', 'like', '%' . $search . '%')
                    ->orWhere('source_name', 'like', '%' . $search . '%');
            });
        }

        $matches = $query
            ->orderByRaw("CASE review_status WHEN 'escalated' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->latest('created_at')
            ->paginate(25)->withQueryString();
        $role = (string) $request->attributes->get('organizationRole');

        return view('screening.review-queue', [
            'matches' => $matches,
            'filters' => $filters,
            'canTriage' => $this->permissions->allows($role, 'screening.triage'),
            'canDecide' => $this->permissions->allows($role, 'screening.decide'),
            'canInvestigate' => $this->permissions->allows($role, 'cases.investigate'),
        ]);
    }

    public function run(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = KycCustomer::where('organization_id', $organizationId)->findOrFail($customer);

        $providerInfo = $this->providerInfo();
        $supportedCategories = $providerInfo['categories'];
        if (!$this->provider->isReady()) {
            return back()->withErrors(['screening' => $this->provider->readinessStatement()]);
        }
        if ($providerInfo['external'] && !config('screening.external_data_approved')) {
            return back()->withErrors(['screening' => 'The application-wide external-data transfer gate is disabled.']);
        }
        $validated = $request->validate([
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required', 'distinct', Rule::in($supportedCategories)],
        ]);

        if (!$this->providerConsents->allows($organizationId, $providerInfo)) {
            return back()->withErrors(['screening'=>'The organization MLRO must approve the registered provider version and scope before customer data can be sent.']);
        }

        $startedAt = now();
        $subjectFields = $providerInfo['fields'];
        $subject = $this->subjectForCustomer($customer)->only($subjectFields);
        $subjectFingerprint = $this->subjectFingerprint($subjectFields, $subject);

        try {
            $providerResponse = $this->provider->screen($subject, $validated['categories']);
            if (!$providerResponse instanceof ScreeningResponse
                || ($providerResponse->providerRunReference !== null
                    && (mb_strlen($providerResponse->providerRunReference) > 255
                        || preg_match('/[\x00-\x1F\x7F]/', $providerResponse->providerRunReference)))) {
                throw new UnexpectedValueException('The screening provider returned an invalid response reference.');
            }
            $results = $this->normalizeResults($providerResponse->candidates, $validated['categories']);
        } catch (Throwable) {
            $this->storeRun(
                $request,
                $organizationId,
                $customer,
                $validated['categories'],
                [],
                null,
                'failed',
                'provider_error',
                $startedAt,
                $subjectFields,
                $subjectFingerprint
            );

            return back()->withErrors([
                'screening' => 'The configured screening adapter did not complete. No match or clearance decision was recorded.',
            ]);
        }

        $this->storeRun(
            $request,
            $organizationId,
            $customer,
            $validated['categories'],
            $results,
            $providerResponse->providerRunReference,
            'completed',
            null,
            $startedAt,
            $subjectFields,
            $subjectFingerprint
        );

        return back()->with('success', 'Screening run completed. Any returned candidates require human review.');
    }

    public function reviewMatch(Request $request, int $match)
    {
        $organizationId = $this->organizationId($request);
        $match = ScreeningMatch::where('organization_id', $organizationId)->findOrFail($match);
        $validated = $request->validate([
            'review_status' => ['required', Rule::in([
                'in_review',
                'escalated',
                'not_a_match',
                'confirmed_match',
            ])],
            'review_notes' => [
                'required_if:review_status,escalated,not_a_match,confirmed_match',
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        if (in_array($validated['review_status'], ['not_a_match', 'confirmed_match'], true)
            && !$this->permissions->allows(
                (string) $request->attributes->get('organizationRole'),
                'screening.decide'
            )) {
            abort(403, 'Only the MLRO may record a final screening decision.');
        }

        if (in_array($validated['review_status'], ['not_a_match', 'confirmed_match'], true)
            && ComplianceCase::where('organization_id',$organizationId)->where('screening_match_id',$match->id)->exists()) {
            throw ValidationException::withMessages([
                'review_status' => 'This candidate is linked to an investigation case. Record its final decision through the case workflow.',
            ]);
        }

        if (in_array($match->review_status, ['not_a_match', 'confirmed_match'], true)) {
            throw ValidationException::withMessages([
                'review_status' => 'A final MLRO decision is retained as history; run screening again for new information.',
            ]);
        }

        DB::transaction(function () use ($request, $organizationId, $match, $validated): void {
            $lockedMatch = ScreeningMatch::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($match->id);
            $run = ScreeningRun::where('organization_id', $organizationId)
                ->findOrFail($lockedMatch->screening_run_id);
            $oldStatus = $lockedMatch->review_status;
            $isFinal = in_array($validated['review_status'], ['not_a_match', 'confirmed_match'], true);

            if (in_array($oldStatus, ['not_a_match', 'confirmed_match'], true)) {
                throw ValidationException::withMessages([
                    'review_status' => 'A final MLRO decision has already been recorded.',
                ]);
            }

            $hasCase=ComplianceCase::where('organization_id',$organizationId)->where('screening_match_id',$lockedMatch->id)->exists();
            if($hasCase && ($isFinal || $validated['review_status']!=='escalated')){
                throw ValidationException::withMessages([
                    'review_status'=>'This candidate is managed by its linked investigation case; keep it escalated and record a final decision through that case.',
                ]);
            }

            $lockedMatch->update([
                'review_status' => $validated['review_status'],
                'review_notes' => $validated['review_notes'] ?? null,
                'reviewed_by' => $isFinal ? $request->user()->id : null,
                'reviewed_at' => $isFinal ? now() : null,
                'updated_by' => $request->user()->id,
            ]);

            ScreeningAuditLog::create([
                'organization_id' => $organizationId,
                'screening_run_id' => $run->id,
                'screening_match_id' => $lockedMatch->id,
                'user_id' => $request->user()->id,
                'action' => 'match_review_changed',
                'metadata' => ['from' => $oldStatus, 'to' => $lockedMatch->review_status],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Screening review status updated.');
    }

    private function storeRun(
        Request $request,
        int $organizationId,
        KycCustomer $customer,
        array $categories,
        array $results,
        ?string $providerRunReference,
        string $status,
        ?string $failureCode,
        \Illuminate\Support\Carbon $startedAt,
        array $subjectFields,
        string $subjectFingerprint
    ): void {
        DB::transaction(function () use (
            $request,
            $organizationId,
            $customer,
            $categories,
            $results,
            $providerRunReference,
            $status,
            $failureCode,
            $startedAt,
            $subjectFields,
            $subjectFingerprint
        ): void {
            $run = ScreeningRun::create([
                'organization_id' => $organizationId,
                'customer_id' => $customer->id,
                'provider_key' => $this->provider->key(),
                'provider_label' => $this->provider->label(),
                'provider_version' => $this->provider->version(),
                'scope_statement' => $this->providerInfo()['scope'],
                'categories' => $categories,
                'subject_fields' => $subjectFields,
                'subject_fingerprint' => $subjectFingerprint,
                'provider_run_reference' => $providerRunReference,
                'status' => $status,
                'failure_code' => $failureCode,
                'initiated_by' => $request->user()->id,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);

            foreach ($results as $result) {
                $match = ScreeningMatch::create([
                    'organization_id' => $organizationId,
                    'screening_run_id' => $run->id,
                    ...$result,
                    'review_status' => 'pending',
                ]);

                ScreeningAuditLog::create([
                    'organization_id' => $organizationId,
                    'screening_run_id' => $run->id,
                    'screening_match_id' => $match->id,
                    'user_id' => $request->user()->id,
                    'action' => 'candidate_returned',
                    'metadata' => ['category' => $match->category],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            ScreeningAuditLog::create([
                'organization_id' => $organizationId,
                'screening_run_id' => $run->id,
                'user_id' => $request->user()->id,
                'action' => $status === 'completed' ? 'screening_completed' : 'screening_failed',
                'metadata' => [
                    'categories' => $categories,
                    'candidate_count' => count($results),
                    'provider_key' => $this->provider->key(),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function subjectForCustomer(KycCustomer $customer): ScreeningSubject
    {
        return new ScreeningSubject(
            name: $customer->legal_name,
            customerType: $customer->customer_type,
            givenName: $customer->given_name,
            middleName: $customer->middle_name,
            familyName: $customer->family_name,
            nationality: $customer->nationality,
            countryOfIncorporation: $customer->country_of_incorporation,
            dateOfBirth: $customer->date_of_birth?->format('Y-m-d'),
            incorporationDate: $customer->incorporation_date?->format('Y-m-d'),
        );
    }

    private function subjectFingerprint(array $fields, ScreeningSubject $subject): string
    {
        sort($fields);
        $payload = json_encode(
            ['fields' => $fields, 'subject' => $subject->toArray()],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private function providerInfo(): array
    {
        $profile = ScreeningProviderProfile::describe($this->provider);
        return [
            'service'=>'screening','configured'=>true,
            'external'=>$this->provider->key() !== 'synthetic_demo',
            'key'=>$this->provider->key(),'version'=>$this->provider->version(),
            'scope'=>$profile['scope'],'categories'=>$profile['categories'],'fields'=>$profile['fields'],
            'ready'=>$this->provider->isReady(),'readiness_note'=>$this->provider->readinessStatement(),
        ];
    }

    private function normalizeResults(array $providerResults, array $requestedCategories): array
    {
        $normalized = [];

        foreach ($providerResults as $record) {
            if (!is_array($record)
                || !isset($record['category'], $record['candidate_name'], $record['source_name'])
                || !in_array($record['category'], $requestedCategories, true)
                || !in_array($record['category'], self::CATEGORIES, true)
                || !is_string($record['candidate_name'])
                || trim($record['candidate_name']) === ''
                || mb_strlen($record['candidate_name']) > 1000
                || !is_string($record['source_name'])
                || trim($record['source_name']) === ''
                || mb_strlen($record['source_name']) > 255) {
                throw new UnexpectedValueException('The screening provider returned an invalid candidate record.');
            }

            $reference = $record['source_record_reference'] ?? null;
            $matchType = $record['match_type'] ?? null;
            $summary = $record['evidence_summary'] ?? null;
            $score = $record['match_score'] ?? null;

            if (($reference !== null && (!is_string($reference) || mb_strlen($reference) > 255))
                || ($matchType !== null && (!is_string($matchType) || mb_strlen($matchType) > 80))
                || ($summary !== null && (!is_string($summary) || mb_strlen($summary) > 10000))
                || ($score !== null && (!is_numeric($score) || (float) $score < 0 || (float) $score > 100))) {
                throw new UnexpectedValueException('The screening provider returned invalid candidate metadata.');
            }

            $sourceAsOf = $record['source_as_of'] ?? null;
            if ($sourceAsOf !== null) {
                try {
                    $sourceAsOf = \Illuminate\Support\Carbon::parse($sourceAsOf)->toDateString();
                } catch (Throwable) {
                    throw new UnexpectedValueException('The screening provider returned an invalid source date.');
                }
            }

            $normalized[] = [
                'category' => $record['category'],
                'candidate_name' => trim($record['candidate_name']),
                'source_name' => trim($record['source_name']),
                'source_record_reference' => $reference,
                'match_type' => $matchType,
                'match_score' => $score === null ? null : (float) $score,
                'evidence_summary' => $summary,
                'source_as_of' => $sourceAsOf,
            ];
        }

        return $normalized;
    }
}
