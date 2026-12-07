<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use App\Services\OrganizationEntitlementService;
use App\Services\OrganizationPermissionService;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $user = $request->user();

        $organizations = $user->organizations()
            ->where('organizations.status', 'active')
            ->wherePivot('status', 'active')
            ->get();

        $activeOrganizationId = $request->session()
            ->get('active_organization_id');

        $activeOrganization = $organizations->firstWhere(
            'id',
            $activeOrganizationId
        );

        $featureAccess = $activeOrganization ? $this->featureAccess((int) $activeOrganization->id) : [];
        $metrics = $activeOrganization && in_array(true, $featureAccess, true)
            ? $this->visibleMetrics($this->metricsFor((int) $activeOrganization->id), $featureAccess, (string) $activeOrganization->pivot->role)
            : null;
        $activeRole = (string) ($activeOrganization?->pivot?->role ?? '');
        $riskDistribution = $activeOrganization
            && ($featureAccess['risk_edd'] ?? false)
            && app(OrganizationPermissionService::class)->allows($activeRole, 'risk.view')
                ? $this->riskDistribution((int) $activeOrganization->id)
                : null;
        $jurisdictionProfiles = $activeOrganization
            && ($featureAccess['kyc'] ?? false)
            && app(OrganizationPermissionService::class)->allows($activeRole, 'customers.view')
                ? $this->customerJurisdictionProfiles((int) $activeOrganization->id)
                : [];
        $trendFilters = [
            'from' => $filters['from'] ?? now()->startOfMonth()->subMonths(5)->toDateString(),
            'to' => $filters['to'] ?? today()->toDateString(),
        ];
        $trendFrom = Carbon::parse($trendFilters['from']);
        $trendTo = Carbon::parse($trendFilters['to']);
        if ($trendTo->lt($trendFrom)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }
        if ($trendFrom->diffInMonths($trendTo) > 36) {
            throw ValidationException::withMessages(['to' => 'Choose a date range of 36 months or less.']);
        }
        $trends = $activeOrganization && $metrics
            ? $this->activityTrends((int) $activeOrganization->id, (string) $activeOrganization->pivot->role, $featureAccess, $trendFilters)
            : ['labels' => [], 'series' => []];

        return view('dashboard', compact(
            'user',
            'organizations',
            'activeOrganization',
            'metrics',
            'featureAccess',
            'riskDistribution',
            'jurisdictionProfiles',
            'trendFilters',
            'trends'
        ));
    }

    private function riskDistribution(int $organizationId): array
    {
        $counts = DB::table('kyc_customers')
            ->select('risk_rating', DB::raw('COUNT(*) as aggregate_count'))
            ->where('organization_id', $organizationId)
            ->whereNull('deleted_at')
            ->groupBy('risk_rating')
            ->pluck('aggregate_count', 'risk_rating');

        $ratings = [
            'pending' => 'Assessment pending',
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'very_high' => 'Very high',
            'critical' => 'Critical',
        ];
        $distribution = [];
        foreach ($ratings as $key => $label) {
            $distribution[] = [
                'key' => $key,
                'label' => $label,
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        $otherCount = (int) $counts->except(array_keys($ratings))->sum();
        if ($otherCount > 0) {
            $distribution[] = ['key' => null, 'label' => 'Other recorded values', 'count' => $otherCount];
        }

        return [
            'total' => (int) $counts->sum(),
            'ratings' => $distribution,
        ];
    }

    private function customerJurisdictionProfiles(int $organizationId): array
    {
        return [
            $this->customerJurisdictionDistribution(
                $organizationId,
                'individual',
                'nationality',
                'Individuals by recorded nationality'
            ),
            $this->customerJurisdictionDistribution(
                $organizationId,
                'corporate',
                'country_of_incorporation',
                'Companies by country of incorporation'
            ),
        ];
    }

    private function customerJurisdictionDistribution(
        int $organizationId,
        string $customerType,
        string $column,
        string $title
    ): array {
        $expression = "COALESCE(NULLIF(TRIM(`{$column}`), ''), 'Not recorded')";
        $groups = DB::table('kyc_customers')
            ->selectRaw("{$expression} as jurisdiction, COUNT(*) as aggregate_count")
            ->where('organization_id', $organizationId)
            ->where('customer_type', $customerType)
            ->whereNull('deleted_at')
            ->groupByRaw($expression)
            ->orderByDesc('aggregate_count')
            ->orderBy('jurisdiction')
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) $row->jurisdiction,
                'count' => (int) $row->aggregate_count,
            ]);

        $missing = (int) ($groups->firstWhere('label', 'Not recorded')['count'] ?? 0);
        $recorded = $groups->reject(fn (array $row): bool => $row['label'] === 'Not recorded')->values();
        $values = $recorded->take(8)->all();
        $otherCount = (int) $recorded->slice(8)->sum('count');
        if ($otherCount > 0) $values[] = ['label' => 'Other recorded values', 'count' => $otherCount];
        $values[] = ['label' => 'Not recorded', 'count' => $missing];

        return [
            'title' => $title,
            'total' => (int) $groups->sum('count'),
            'values' => $values,
        ];
    }

    private function activityTrends(int $organizationId, string $role, array $features, array $filters): array
    {
        $permissionService = app(OrganizationPermissionService::class);
        $definitions = [
            ['feature' => 'kyc', 'permission' => 'customers.view', 'label' => 'Customer records created', 'table' => 'kyc_customers', 'soft_deletes' => true, 'tone' => 'blue'],
            ['feature' => 'kyc_documents', 'permission' => 'customers.documents.view', 'label' => 'KYC documents uploaded', 'table' => 'kyc_customer_documents', 'soft_deletes' => true, 'tone' => 'sky'],
            ['feature' => 'ownership', 'permission' => 'ownership.view', 'label' => 'Ownership relationships recorded', 'table' => 'kyc_ownership_relationships', 'soft_deletes' => false, 'tone' => 'azure'],
            ['feature' => 'risk_edd', 'permission' => 'risk.view', 'label' => 'Risk assessments created', 'table' => 'kyc_risk_assessments', 'soft_deletes' => false, 'tone' => 'amber'],
            ['feature' => 'risk_edd', 'permission' => 'risk.view', 'label' => 'EDD tasks opened', 'table' => 'kyc_edd_tasks', 'soft_deletes' => false, 'tone' => 'royal'],
            ['feature' => 'case_management', 'permission' => 'cases.view', 'label' => 'Investigation cases opened', 'table' => 'compliance_cases', 'soft_deletes' => false, 'tone' => 'royal'],
            ['feature' => 'screening', 'permission' => 'screening.view', 'label' => 'Screening runs started', 'table' => 'screening_runs', 'soft_deletes' => false, 'tone' => 'azure'],
            ['feature' => 'governance', 'permission' => 'governance.view', 'label' => 'Compliance obligations recorded', 'table' => 'compliance_obligations', 'soft_deletes' => false, 'tone' => 'violet'],
        ];
        $definitions = array_values(array_filter($definitions, fn (array $definition): bool =>
            ($features[$definition['feature']] ?? false)
            && $permissionService->allows($role, $definition['permission'])
        ));

        if ($definitions === []) {
            return ['labels' => [], 'series' => []];
        }

        $driver = DB::connection()->getDriverName();
        $monthExpression = match ($driver) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
        $from = Carbon::parse($filters['from'])->startOfDay();
        $toExclusive = Carbon::parse($filters['to'])->addDay()->startOfDay();
        $months = [];
        for ($month = $from->copy()->startOfMonth(); $month->lte($toExclusive->copy()->startOfMonth()); $month->addMonth()) {
            $months[] = $month->format('Y-m');
        }

        $series = [];
        foreach ($definitions as $definition) {
            $query = DB::table($definition['table'])
                ->selectRaw("{$monthExpression} as month_key, COUNT(*) as row_count")
                ->where('organization_id', $organizationId)
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $toExclusive)
                ->groupByRaw($monthExpression);
            if ($definition['soft_deletes']) {
                $query->whereNull('deleted_at');
            }
            $counts = $query->pluck('row_count', 'month_key')->all();
            $series[] = [
                'label' => $definition['label'],
                'tone' => $definition['tone'],
                'values' => array_map(fn (string $month): int => (int) ($counts[$month] ?? 0), $months),
            ];
        }

        return [
            'labels' => array_map(fn (string $month): string => Carbon::createFromFormat('Y-m', $month)->format('M Y'), $months),
            'series' => $series,
        ];
    }

    private function featureAccess(int $organizationId): array
    {
        $entitlements = app(OrganizationEntitlementService::class);
        return collect(['kyc','kyc_documents','ownership','risk_edd','screening','case_management','governance','reports'])
            ->mapWithKeys(fn (string $feature): array => [$feature => $entitlements->allows($organizationId, $feature)])
            ->all();
    }

    public function exportManagementReport(Request $request)
    {
        $organization=$request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $filters = $this->reportDateFilters($request);
        $featureAccess = $this->featureAccess($organizationId);
        $role = (string) $request->attributes->get('organizationRole');
        $metrics = $this->visibleMetrics($this->metricsFor($organizationId), $featureAccess, $role);
        $distributions = $this->visibleDistributionDefinitions($featureAccess, $role);
        $distributions = $this->filterDistributionDefinitions($distributions, $filters['section']);
        $jurisdictionProfiles = ($featureAccess['kyc'] ?? false) && app(OrganizationPermissionService::class)->allows($role, 'customers.view') && in_array($filters['section'], ['all', 'kyc'], true)
            ? $this->jurisdictionProfiles($organizationId, $filters)
            : [];
        $distributionRows = $this->distributionRows($organizationId, $distributions, $filters);
        $filename='smartmlro-management-report-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function()use($organization,$metrics,$distributionRows,$filters,$jurisdictionProfiles):void{
            $out=fopen('php://output','w');
            fputcsv($out,[
                $this->safeCsvCell('SmartMLRO management report'),
                $this->safeCsvCell($organization->name),
                $this->safeCsvCell(now()->toIso8601String()),
            ]);
            fputcsv($out,['Report family', $this->reportSectionLabels()[$filters['section']] ?? 'All enabled families']);
            fputcsv($out,['Distribution creation-date range', $filters['from'] ?? 'Any date', $filters['to'] ?? 'Any date']);
            fputcsv($out,['Distribution search', $filters['q'] ?? 'None']);
            fputcsv($out,['Distribution sort', $filters['sort']]);
            fputcsv($out,['Search scope', 'Search and sort apply to categorized distribution rows; live queue totals and the separately identified jurisdiction profile retain their own scopes']);
            fputcsv($out,['Section','Measure','Count']);
            foreach($metrics as $key=>$value){
                fputcsv($out,[
                    'Current work queue — live count',
                    $this->safeCsvCell(ucwords(str_replace('_',' ',$key))),
                    $value,
                ]);
            }

            foreach ($distributionRows as $row) {
                fputcsv($out,[
                    $this->safeCsvCell($row['section']),
                    $this->safeCsvCell($row['measure'] . ' — ' . $row['value']),
                    (int) $row['count'],
                ]);
            }

            foreach ($jurisdictionProfiles as $profile) {
                foreach ($profile['values'] as $value) {
                    fputcsv($out, [
                        'Customer jurisdiction profile',
                        $this->safeCsvCell($profile['title'] . ' — ' . $value['label']),
                        (int) $value['count'],
                    ]);
                }
            }

            fclose($out);
        },$filename,[
            'Content-Type'=>'text/csv; charset=UTF-8',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function managementReport(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $filters = $this->reportDateFilters($request);
        $featureAccess = $this->featureAccess($organizationId);
        $role = (string) $request->attributes->get('organizationRole');
        $metrics = $this->visibleMetrics($this->metricsFor($organizationId), $featureAccess, $role);
        $distributionDefinitions = $this->visibleDistributionDefinitions($featureAccess, $role);
        $distributionDefinitions = $this->filterDistributionDefinitions($distributionDefinitions, $filters['section']);
        $reportSections = $this->visibleReportSections($featureAccess, $role);
        $jurisdictionProfiles = ($featureAccess['kyc'] ?? false) && app(OrganizationPermissionService::class)->allows($role, 'customers.view') && in_array($filters['section'], ['all', 'kyc'], true)
            ? $this->jurisdictionProfiles($organizationId, $filters)
            : [];
        $rows = $this->distributionRows($organizationId, $distributionDefinitions, $filters);
        $perPage = 25;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $distributions = new LengthAwarePaginator(
            array_slice($rows, ($currentPage - 1) * $perPage, $perPage),
            count($rows),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.management', [
            'organization' => $organization,
            'metrics' => $metrics,
            'distributions' => $distributions,
            'generatedAt' => now(),
            'filters' => $filters,
            'reportSections' => $reportSections,
            'jurisdictionProfiles' => $jurisdictionProfiles,
        ]);
    }

    private function reportDateFilters(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'section' => ['nullable', Rule::in(array_keys($this->reportSectionLabels()))],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(['section', 'value_asc', 'count_desc'])],
        ]);
        $filters['section'] = $filters['section'] ?? 'all';
        $filters['sort'] = $filters['sort'] ?? 'section';
        $filters['q'] = trim($filters['q'] ?? '');
        return $filters;
    }

    private function distributionRows(int $organizationId, array $definitions, array $filters): array
    {
        $rows = [];
        foreach ($definitions as [$section, $measure, $table, $column, $excludeDeleted]) {
            $query = DB::table($table)
                ->select($column, DB::raw('COUNT(*) as aggregate_count'))
                ->where('organization_id', $organizationId)
                ->groupBy($column)
                ->orderBy($column);
            if ($excludeDeleted) $query->whereNull('deleted_at');
            $this->applyReportDateFilters($query, $filters);

            foreach ($query->get() as $row) {
                $value = (string) ($row->{$column} ?? 'Not specified');
                $searchable = mb_strtolower($section . ' ' . $measure . ' ' . $value);
                if ($filters['q'] !== '' && !str_contains($searchable, mb_strtolower($filters['q']))) continue;
                $rows[] = ['section' => $section, 'measure' => $measure, 'value' => $value, 'count' => (int) $row->aggregate_count];
            }
        }

        usort($rows, function (array $left, array $right) use ($filters): int {
            $textOrder = static fn (array $a, array $b): int => strnatcasecmp(
                $a['section'] . ' ' . $a['measure'] . ' ' . $a['value'],
                $b['section'] . ' ' . $b['measure'] . ' ' . $b['value']
            );
            if ($filters['sort'] === 'count_desc') {
                return ($right['count'] <=> $left['count']) ?: $textOrder($left, $right);
            }
            if ($filters['sort'] === 'value_asc') {
                return strnatcasecmp($left['value'], $right['value']) ?: $textOrder($left, $right);
            }
            return $textOrder($left, $right);
        });

        return $rows;
    }

    private function filterDistributionDefinitions(array $definitions, string $section): array
    {
        if ($section === 'all') return $definitions;
        $selectedLabel = $this->reportSectionLabels()[$section] ?? null;
        return array_values(array_filter($definitions, fn (array $definition): bool => $definition[0] === $selectedLabel));
    }

    private function reportSectionLabels(): array
    {
        return [
            'all' => 'All enabled families',
            'kyc' => 'KYC customers',
            'documents' => 'KYC documents',
            'ownership' => 'UBO and ownership',
            'screening' => 'Screening',
            'cases' => 'Investigation cases',
            'edd' => 'Enhanced due diligence',
            'risk' => 'Customer risk assessments',
            'audit' => 'Audit activity',
            'obligations' => 'Compliance obligations',
            'policies' => 'Compliance policies',
            'filings' => 'Regulatory filings',
        ];
    }

    private function visibleReportSections(array $features, string $role): array
    {
        $labels = $this->reportSectionLabels();
        $availableLabels = array_unique(array_column($this->visibleDistributionDefinitions($features, $role), 0));
        return array_filter($labels, fn (string $label, string $key): bool => $key === 'all' || in_array($label, $availableLabels, true), ARRAY_FILTER_USE_BOTH);
    }

    private function applyReportDateFilters($query, array $filters): void
    {
        if (!empty($filters['from'])) $query->whereDate('created_at', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate('created_at', '<=', $filters['to']);
    }

    private function jurisdictionProfiles(int $organizationId, array $filters): array
    {
        $profiles = [
            $this->jurisdictionDistribution(
                $organizationId,
                'individual',
                'nationality',
                'Individuals by recorded nationality',
                $filters
            ),
            $this->jurisdictionDistribution(
                $organizationId,
                'corporate',
                'country_of_incorporation',
                'Companies by country of incorporation',
                $filters
            ),
        ];
        return array_values(array_filter($profiles, fn (array $profile): bool => $profile['total'] > 0));
    }

    private function jurisdictionDistribution(
        int $organizationId,
        string $customerType,
        string $column,
        string $title,
        array $filters
    ): array {
        $expression = "COALESCE(NULLIF(TRIM(`{$column}`), ''), 'Not recorded')";
        $query = DB::table('kyc_customers')
            ->selectRaw("{$expression} as jurisdiction, COUNT(*) as aggregate_count")
            ->where('organization_id', $organizationId)
            ->where('customer_type', $customerType)
            ->whereNull('deleted_at')
            ->groupByRaw($expression)
            ->orderByDesc('aggregate_count')
            ->orderBy('jurisdiction');
        $this->applyReportDateFilters($query, $filters);
        $groups = $query->get()->map(fn ($row): array => [
            'label' => (string) $row->jurisdiction,
            'count' => (int) $row->aggregate_count,
        ]);

        $missing = (int) ($groups->firstWhere('label', 'Not recorded')['count'] ?? 0);
        $recorded = $groups->reject(fn (array $row): bool => $row['label'] === 'Not recorded')->values();
        $top = $recorded->take(9)->all();
        $otherCount = (int) $recorded->slice(9)->sum('count');
        if ($otherCount > 0) $top[] = ['label' => 'Other recorded values', 'count' => $otherCount];
        $top[] = ['label' => 'Not recorded', 'count' => $missing];

        return ['title' => $title, 'total' => (int) $groups->sum('count'), 'values' => $top];
    }

    private function visibleMetrics(array $metrics, array $features, string $role): array
    {
        $metricScopes = [
            'customers' => ['kyc', 'customers.view'],
            'kyc_reviews_pending' => ['kyc', 'customers.view'],
            'kyc_reviews_in_progress' => ['kyc', 'customers.view'],
            'documents_pending' => ['kyc_documents', 'customers.documents.view'],
            'risk_reviews' => ['risk_edd', 'risk.view'],
            'risk_reviews_overdue' => ['risk_edd', 'risk.view'],
            'risk_reviews_due_30' => ['risk_edd', 'risk.view'],
            'edd_open' => ['risk_edd', 'risk.view'],
            'ownership_reviews' => ['ownership', 'ownership.view'],
            'screening_pending' => ['screening', 'screening.view'],
            'open_cases' => ['case_management', 'cases.view'],
            'escalations_overdue' => ['case_management', 'cases.view'],
            'unassigned_open_cases' => ['case_management', 'cases.view'],
            'overdue_cases' => ['case_management', 'cases.view'],
            'cases_due_7_days' => ['case_management', 'cases.view'],
            'overdue_obligations' => ['governance', 'governance.view'],
            'obligations_due_14_days' => ['governance', 'governance.view'],
            'policies_overdue_review' => ['governance', 'governance.view'],
            'policies_due_30_days' => ['governance', 'governance.view'],
            'filings_review' => ['governance', 'governance.view'],
        ];
        $permissions = app(OrganizationPermissionService::class);
        return array_filter($metrics, fn ($value, $key): bool => isset($metricScopes[$key])
            && ($features[$metricScopes[$key][0]] ?? false)
            && $permissions->allows($role, $metricScopes[$key][1]), ARRAY_FILTER_USE_BOTH);
    }

    private function visibleDistributionDefinitions(array $features, string $role): array
    {
        $definitions = [
            ['KYC customers', 'Customer type', 'kyc_customers', 'customer_type', true],
            ['KYC customers', 'KYC status', 'kyc_customers', 'kyc_status', true],
            ['KYC customers', 'Current risk rating', 'kyc_customers', 'risk_rating', true],
            ['KYC documents', 'Verification status', 'kyc_customer_documents', 'verification_status', true],
            ['KYC documents', 'Document category', 'kyc_customer_documents', 'document_category', true],
            ['Customer risk assessments', 'Assessment status', 'kyc_risk_assessments', 'status', false],
            ['Customer risk assessments', 'Proposed risk rating', 'kyc_risk_assessments', 'proposed_rating', false],
            ['Customer risk assessments', 'Final risk rating', 'kyc_risk_assessments', 'final_rating', false],
            ['UBO and ownership', 'Review status', 'kyc_ownership_relationships', 'verification_status', false],
            ['UBO and ownership', 'Relationship type', 'kyc_ownership_relationships', 'relationship_type', false],
            ['Screening', 'Screening run status', 'screening_runs', 'status', false],
            ['Screening', 'Screening provider', 'screening_runs', 'provider_key', false],
            ['Screening', 'Candidate review status', 'screening_matches', 'review_status', false],
            ['Screening', 'Candidate category', 'screening_matches', 'category', false],
            ['Investigation cases', 'Case status', 'compliance_cases', 'status', false],
            ['Investigation cases', 'Priority', 'compliance_cases', 'priority', false],
            ['Investigation cases', 'Final decision', 'compliance_cases', 'final_decision', false],
            ['Enhanced due diligence', 'Task status', 'kyc_edd_tasks', 'status', false],
            ['Enhanced due diligence', 'Task category', 'kyc_edd_tasks', 'category', false],
            ['Compliance obligations', 'Obligation status', 'compliance_obligations', 'status', false],
            ['Compliance obligations', 'Framework', 'compliance_obligations', 'framework', false],
            ['Compliance policies', 'Policy status', 'compliance_policies', 'status', false],
            ['Regulatory filings', 'Filing status', 'regulatory_filings', 'status', false],
        ];
        $sectionScopes = [
            'KYC customers' => ['kyc', 'customers.view'],
            'KYC documents' => ['kyc_documents', 'customers.documents.view'],
            'Customer risk assessments' => ['risk_edd', 'risk.view'],
            'UBO and ownership' => ['ownership', 'ownership.view'],
            'Screening' => ['screening', 'screening.view'],
            'Investigation cases' => ['case_management', 'cases.view'],
            'Enhanced due diligence' => ['risk_edd', 'risk.view'],
            'Compliance obligations' => ['governance', 'governance.view'],
            'Compliance policies' => ['governance', 'governance.view'],
            'Regulatory filings' => ['governance', 'governance.view'],
        ];
        $permissions = app(OrganizationPermissionService::class);
        $definitions = array_values(array_filter($definitions, function (array $definition) use ($features, $permissions, $role, $sectionScopes): bool {
            [$feature, $permission] = $sectionScopes[$definition[0]];
            return ($features[$feature] ?? false) && $permissions->allows($role, $permission);
        }));

        if ($permissions->allows($role, 'audit.view')) {
            $auditSources = [
                ['KYC customer events', 'kyc_customer_audit_logs', 'kyc'],
                ['KYC document events', 'kyc_document_audit_logs', 'kyc_documents'],
                ['Ownership events', 'kyc_ownership_audit_logs', 'ownership'],
                ['Risk and EDD events', 'kyc_risk_audit_logs', 'risk_edd'],
                ['Risk methodology events', 'kyc_risk_methodology_audit_logs', 'risk_edd'],
                ['Screening events', 'screening_audit_logs', 'screening'],
                ['Investigation events', 'compliance_case_audit_logs', 'case_management'],
                ['Governance events', 'compliance_governance_audit_logs', 'governance'],
            ];
            foreach ($auditSources as [$measure, $table, $feature]) {
                if ($features[$feature] ?? false) $definitions[] = ['Audit activity', $measure, $table, 'action', false];
            }
        }

        return $definitions;
    }

    private function safeCsvCell(mixed $value): string
    {
        $cell = (string) $value;
        return preg_match('/^[\s=+@\-]/u', $cell) ? "'" . $cell : $cell;
    }

    private function metricsFor(int $orgId):array
    {
        return [
            'customers'=>DB::table('kyc_customers')->where('organization_id',$orgId)->whereNull('deleted_at')->count(),
            'kyc_reviews_pending'=>DB::table('kyc_customers')->where('organization_id',$orgId)->whereNull('deleted_at')->whereIn('kyc_status',['pending','changes_requested'])->count(),
            'kyc_reviews_in_progress'=>DB::table('kyc_customers')->where('organization_id',$orgId)->whereNull('deleted_at')->where('kyc_status','in_review')->count(),
            'documents_pending'=>DB::table('kyc_customer_documents')->where('organization_id',$orgId)->whereNull('deleted_at')->where('verification_status','pending')->count(),
            'risk_reviews'=>DB::table('kyc_risk_assessments')->where('organization_id',$orgId)->where('status','pending_mlro')->count(),
            'risk_reviews_overdue'=>DB::table('kyc_customers')->where('organization_id',$orgId)->whereNull('deleted_at')->whereNotNull('next_review_due_at')->whereDate('next_review_due_at','<',today())->count(),
            'risk_reviews_due_30'=>DB::table('kyc_customers')->where('organization_id',$orgId)->whereNull('deleted_at')->whereBetween('next_review_due_at',[today()->toDateString(),today()->addDays(30)->toDateString()])->count(),
            'ownership_reviews'=>DB::table('kyc_ownership_relationships')->where('organization_id',$orgId)->where('status','active')->where('verification_status','pending')->count(),
            'screening_pending'=>DB::table('screening_matches')->where('organization_id',$orgId)->whereIn('review_status',['pending','in_review','escalated'])->count(),
            'open_cases'=>DB::table('compliance_cases')->where('organization_id',$orgId)->whereNotIn('status',['closed'])->count(),
            'escalations_overdue'=>DB::table('compliance_cases')->where('organization_id',$orgId)->whereNotIn('status',['closed'])->whereNotNull('escalation_due_at')->where('escalation_due_at','<=',now())->count(),
            'unassigned_open_cases'=>DB::table('compliance_cases')->where('organization_id',$orgId)->whereIn('status',['open','investigating'])->whereNull('assigned_to')->count(),
            'overdue_cases'=>DB::table('compliance_cases')->where('organization_id',$orgId)->whereNotIn('status',['closed'])->whereNotNull('due_at')->where('due_at','<',now())->count(),
            'cases_due_7_days'=>DB::table('compliance_cases')->where('organization_id',$orgId)->whereNotIn('status',['closed'])->whereBetween('due_at',[now(),now()->addDays(7)])->count(),
            'edd_open'=>DB::table('kyc_edd_tasks')->where('organization_id',$orgId)->whereNotIn('status',['completed','waived'])->count(),
            'overdue_obligations'=>DB::table('compliance_obligations')->where('organization_id',$orgId)->whereNotIn('status',['completed'])->whereDate('due_date','<',today())->count(),
            'obligations_due_14_days'=>DB::table('compliance_obligations')->where('organization_id',$orgId)->whereNotIn('status',['completed'])->whereBetween('due_date',[today()->toDateString(),today()->addDays(14)->toDateString()])->count(),
            'policies_overdue_review'=>DB::table('compliance_policies')->where('organization_id',$orgId)->where('status','active')->whereNotNull('review_due_at')->whereDate('review_due_at','<',today())->count(),
            'policies_due_30_days'=>DB::table('compliance_policies')->where('organization_id',$orgId)->where('status','active')->whereBetween('review_due_at',[today()->toDateString(),today()->addDays(30)->toDateString()])->count(),
            'filings_review'=>DB::table('regulatory_filings')->where('organization_id',$orgId)->where('status','pending_mlro')->count(),
        ];
    }
}
