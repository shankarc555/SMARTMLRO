@extends('layouts.app')

@section('title', 'Dashboard | SmartMLRO')

@section('content')
@php
    $permissionService = app(\App\Services\OrganizationPermissionService::class);
    $role = $activeOrganization?->pivot?->role ?? '';
    $can = fn (string $permission): bool => $activeOrganization && $permissionService->allows($role, $permission);
    $queue = [];
    if ($featureAccess['kyc'] ?? false) {
        $queue[] = ['label'=>'Customers', 'value'=>$metrics['customers'] ?? 0, 'note'=>'Customer records in this workspace', 'icon'=>'users', 'route'=>$can('customers.view') ? 'kyc.customers.index' : null, 'tone'=>'blue'];
        $queue[] = ['label'=>'KYC reviews pending', 'value'=>$metrics['kyc_reviews_pending'] ?? 0, 'note'=>'Awaiting review or information', 'icon'=>'shield', 'route'=>$can('customers.view') ? 'kyc.customers.index' : null, 'tone'=>'amber'];
    }
    if ($featureAccess['kyc_documents'] ?? false) $queue[] = ['label'=>'Documents to review', 'value'=>$metrics['documents_pending'] ?? 0, 'note'=>'Private evidence awaiting review', 'icon'=>'file', 'route'=>$can('customers.documents.manage') ? 'kyc.documents.review-queue' : null, 'tone'=>'sky'];
    if ($featureAccess['ownership'] ?? false) $queue[] = ['label'=>'Ownership reviews', 'value'=>$metrics['ownership_reviews'] ?? 0, 'note'=>'Ownership links awaiting decision', 'icon'=>'network', 'route'=>$can('ownership.review') ? 'kyc.ownership.review-queue' : null, 'tone'=>'violet'];
    if ($featureAccess['risk_edd'] ?? false) {
        $queue[] = ['label'=>'Risk reviews', 'value'=>$metrics['risk_reviews'] ?? 0, 'note'=>'Assessments awaiting MLRO review', 'icon'=>'chart', 'route'=>$can('risk.approve') ? 'kyc.risk.review-queue' : null, 'tone'=>'amber'];
        $queue[] = ['label'=>'Overdue risk reviews', 'value'=>$metrics['risk_reviews_overdue'] ?? 0, 'note'=>'Customer reviews past configured date', 'icon'=>'calendar', 'route'=>$can('customers.view') ? 'kyc.customers.index' : null, 'params'=>['risk_review_due'=>'overdue'], 'tone'=>'red'];
        $queue[] = ['label'=>'Risk reviews due soon', 'value'=>$metrics['risk_reviews_due_30'] ?? 0, 'note'=>'Configured customer reviews due within 30 days', 'icon'=>'calendar', 'route'=>$can('customers.view') ? 'kyc.customers.index' : null, 'params'=>['risk_review_due'=>'upcoming'], 'tone'=>'amber'];
        $queue[] = ['label'=>'Open EDD tasks', 'value'=>$metrics['edd_open'] ?? 0, 'note'=>'Enhanced due diligence work', 'icon'=>'clipboard', 'route'=>$can('risk.view') ? 'kyc.edd.queue' : null, 'tone'=>'blue'];
    }
    if ($featureAccess['screening'] ?? false) $queue[] = ['label'=>'Screening candidates', 'value'=>$metrics['screening_pending'] ?? 0, 'note'=>'Potential matches awaiting review', 'icon'=>'search', 'route'=>$can('screening.view') ? 'screening.review-queue' : null, 'tone'=>'sky'];
    if ($featureAccess['case_management'] ?? false) $queue[] = ['label'=>'Open cases', 'value'=>$metrics['open_cases'] ?? 0, 'note'=>'Active investigation work', 'icon'=>'briefcase', 'route'=>$can('cases.view') ? 'cases.index' : null, 'tone'=>'violet'];
    if ($featureAccess['case_management'] ?? false) $queue[] = ['label'=>'Overdue escalations', 'value'=>$metrics['escalations_overdue'] ?? 0, 'note'=>'Open cases past their configured escalation time', 'icon'=>'warning', 'route'=>$can('cases.view') ? 'cases.index' : null, 'params'=>['escalation'=>'overdue'], 'tone'=>'red'];
    if ($featureAccess['case_management'] ?? false) {
        $queue[] = ['label'=>'Overdue investigations', 'value'=>$metrics['overdue_cases'] ?? 0, 'note'=>'Open cases past response target', 'icon'=>'calendar', 'route'=>$can('cases.view') ? 'cases.index' : null, 'params'=>['due'=>'overdue'], 'tone'=>'red'];
        $queue[] = ['label'=>'Cases due in 7 days', 'value'=>$metrics['cases_due_7_days'] ?? 0, 'note'=>'Open cases approaching response target', 'icon'=>'calendar', 'route'=>$can('cases.view') ? 'cases.index' : null, 'params'=>['due'=>'upcoming'], 'tone'=>'amber'];
    }
    if ($featureAccess['governance'] ?? false) $queue[] = ['label'=>'Overdue obligations', 'value'=>$metrics['overdue_obligations'] ?? 0, 'note'=>'Compliance actions past due', 'icon'=>'calendar', 'route'=>$can('governance.view') ? 'governance.index' : null, 'tone'=>'red'];
@endphp

<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">WORKSPACE OVERVIEW</div><h1>Dashboard</h1><p class="text-muted mb-0">A live view of compliance work across your organization.</p></div>
    @if($activeOrganization)<span class="role-pill">{{ ucfirst(str_replace('_',' ',$activeOrganization->pivot->role)) }}</span>@endif
</div>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-warning" role="alert">{{ session('error') }}</div>@endif

<section class="management-section mb-4" aria-labelledby="workspace-title">
    <div class="section-heading"><div><div class="eyebrow">YOUR ORGANIZATIONS</div><h2 id="workspace-title">Choose a workspace</h2></div><p>Each workspace has separate records and permissions.</p></div>
    @if($organizations->isNotEmpty())
        <div class="row g-2">
            @foreach($organizations as $organization)
                <div class="col-md-6 col-xl-4">
                    <div class="workspace-choice {{ $activeOrganization?->id === $organization->id ? 'selected' : '' }}">
                        <div class="d-flex align-items-start justify-content-between gap-2"><div><strong>{{ $organization->name }}</strong><div class="small text-muted mt-1">{{ $organization->country_code }} · {{ ucfirst(str_replace('_',' ',$organization->pivot->role)) }}</div></div>@if($activeOrganization?->id === $organization->id)<span class="workspace-current">Active</span>@endif</div>
                        @if($activeOrganization?->id !== $organization->id)
                            <form method="POST" action="{{ route('organizations.switch') }}" class="mt-3">@csrf<input type="hidden" name="organization_id" value="{{ $organization->id }}"><button type="submit" class="btn btn-sm btn-outline-primary">Open workspace</button></form>
                        @elseif($metrics)
                            <a class="btn btn-sm btn-light border mt-3" href="{{ route('workspace') }}">Workspace settings</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="empty-state"><x-illustration name="empty" size="104"/><span>No active organization membership is available for this account.</span></div>
    @endif
</section>

@if($activeOrganization && $metrics)
    <section aria-labelledby="queue-title">
        <div class="section-heading mb-3"><div><div class="eyebrow">LIVE WORK QUEUE</div><h2 id="queue-title">Items needing attention</h2></div><span class="small text-muted">Counts reflect current workspace records</span></div>
        @if($queue)
            <div class="row g-3">
                @foreach($queue as $item)
                    <div class="col-sm-6 col-xl-4">
                        @if($item['route'])<a class="queue-card queue-tone-{{ $item['tone'] }}" href="{{ route($item['route'], $item['params'] ?? []) }}">@else<div class="queue-card queue-tone-{{ $item['tone'] }}">@endif
                            <div class="queue-card-top"><span class="queue-icon"><x-icon :name="$item['icon']" size="19"/></span><span class="queue-label">{{ $item['label'] }}</span></div>
                            <strong class="queue-value">{{ number_format((int)$item['value']) }}</strong><span class="queue-note">{{ $item['note'] }}</span>
                        @if($item['route'])</a>@else</div>@endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state">Your role or subscription does not currently include operational queues.</div>
        @endif
    </section>
@elseif($activeOrganization)
    <div class="alert alert-info border-0">This organization has no active product modules. Review subscription details or contact your SmartMLRO platform administrator.</div>
@endif

@if($activeOrganization && $riskDistribution)
    <section class="management-section mt-4" aria-labelledby="risk-distribution-title">
        <div class="section-heading"><div><div class="eyebrow">CUSTOMER RISK PROFILE</div><h2 id="risk-distribution-title">Current risk distribution</h2></div><p>Recorded customer ratings for this workspace · {{ number_format($riskDistribution['total']) }} customers</p></div>
        @if($riskDistribution['total'] > 0)
            <ul class="risk-distribution-list list-unstyled mb-0" aria-label="Customer counts by current recorded risk rating">
                @foreach($riskDistribution['ratings'] as $rating)
                    @php
                        $share = round(($rating['count'] / $riskDistribution['total']) * 100, 2);
                    @endphp
                    <li class="risk-distribution-row">
                        @if($rating['key'] !== null && $can('customers.view'))
                            <a class="risk-distribution-label" href="{{ route('kyc.customers.index', ['risk_rating' => $rating['key']]) }}">{{ $rating['label'] }}</a>
                        @else
                            <span class="risk-distribution-label">{{ $rating['label'] }}</span>
                        @endif
                        <span class="risk-distribution-track" aria-hidden="true"><span class="risk-distribution-bar risk-{{ $rating['key'] ?? 'other' }}" style="width:{{ $share }}%"></span></span>
                        <strong>{{ number_format($rating['count']) }}</strong>
                        <span class="risk-distribution-share">{{ number_format($share, 1) }}%</span>
                    </li>
                @endforeach
            </ul>
            <p class="small text-muted mt-3 mb-0">“Assessment pending” means no approved current rating is recorded. This summary does not determine or change customer risk.</p>
        @else
            <div class="empty-state"><x-illustration name="empty" size="88"/><span>No active customer risk ratings are recorded for this workspace.</span></div>
        @endif
    </section>
@endif

@if($activeOrganization && $jurisdictionProfiles)
    <section class="management-section mt-4" aria-labelledby="jurisdiction-profile-title">
        <div class="section-heading"><div><div class="eyebrow">RECORDED CUSTOMER FIELDS</div><h2 id="jurisdiction-profile-title">Customer jurisdiction profile</h2></div><a class="btn btn-sm btn-outline-primary" href="{{ route('kyc.customers.index') }}">View customer registry</a></div>
        <div class="row g-3">
            @foreach($jurisdictionProfiles as $profile)
                <div class="col-12 col-xl-6">
                    <div class="border rounded p-3 h-100">
                        <h3 class="h6">{{ $profile['title'] }}</h3>
                        <p class="small text-muted">{{ number_format($profile['total']) }} customer records</p>
                        @if($profile['total'] > 0)
                            @php
                                $maximum = max(1, max(array_column($profile['values'], 'count')));
                            @endphp
                            <ul class="jurisdiction-chart list-unstyled mb-0" aria-label="{{ $profile['title'] }} counts">
                                @foreach($profile['values'] as $value)
                                    @php
                                        $barWidth = $value['count'] > 0 ? round(($value['count'] / $maximum) * 100, 2) : 0;
                                    @endphp
                                    <li class="jurisdiction-row">
                                        <span class="jurisdiction-label">{{ $value['label'] }}</span>
                                        <span class="jurisdiction-track" aria-hidden="true"><span style="width:{{ $barWidth }}%"></span></span>
                                        <strong>{{ number_format($value['count']) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="empty-state py-3">No {{ strtolower($profile['title']) }} records are available.</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <p class="small text-muted mt-3 mb-0">Nationality and country of incorporation are shown as recorded. They do not establish residence, geographic exposure, country risk, sanctions status, or screening coverage. “Not recorded” identifies missing values.</p>
    </section>
@endif

@if($activeOrganization && $metrics)
    <section class="management-section mt-4" aria-labelledby="activity-trends-title">
        <div class="section-heading"><div><div class="eyebrow">RECORDED ACTIVITY</div><h2 id="activity-trends-title">Creation trends</h2></div><p>Monthly records created in this organization. Queue counts above remain live.</p></div>
        <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-end mb-3">
            <div class="col-sm-5 col-md-3"><label class="form-label" for="trend-from">Created from</label><input class="form-control" type="date" id="trend-from" name="from" value="{{ $trendFilters['from'] }}" max="{{ $trendFilters['to'] }}" required></div>
            <div class="col-sm-5 col-md-3"><label class="form-label" for="trend-to">Created through</label><input class="form-control" type="date" id="trend-to" name="to" value="{{ $trendFilters['to'] }}" min="{{ $trendFilters['from'] }}" required></div>
            <div class="col-sm-2"><button class="btn btn-primary" type="submit">Apply dates</button></div>
            <div class="col-12"><span class="form-text">The chart groups organization-scoped record creation dates by month. Ranges are limited to 36 months.</span></div>
        </form>

        @if($trends['series'])
            @php
                $trendValues = collect($trends['series'])->flatMap(fn ($series) => $series['values']);
                $trendMaximum = max(1, (int) $trendValues->max());
            @endphp
            <div class="d-flex flex-wrap gap-3 mb-2" aria-label="Chart legend">
                @foreach($trends['series'] as $series)<span class="trend-legend"><span class="trend-legend-swatch trend-{{ $series['tone'] }}"></span>{{ $series['label'] }}</span>@endforeach
            </div>
            <div class="trend-chart-scroll" role="region" aria-label="Scrollable monthly creation trend chart">
                <div class="trend-chart" style="--trend-month-count:{{ count($trends['labels']) }}" role="img" aria-label="Monthly creation counts from {{ $trendFilters['from'] }} through {{ $trendFilters['to'] }}">
                    @foreach($trends['labels'] as $monthIndex => $monthLabel)
                        <div class="trend-month">
                            <div class="trend-bars" aria-hidden="true">
                                @foreach($trends['series'] as $series)
                                    @php
                                        $value = $series['values'][$monthIndex];
                                        $height = $value > 0 ? max(5, round(($value / $trendMaximum) * 100)) : 0;
                                    @endphp
                                    <span class="trend-bar trend-{{ $series['tone'] }}" style="height:{{ $height }}%" title="{{ $series['label'] }}: {{ $value }} · {{ $monthLabel }}"></span>
                                @endforeach
                            </div>
                            <span class="trend-month-label">{{ $monthLabel }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <table class="visually-hidden"><caption>Monthly record creation counts by category</caption><thead><tr><th scope="col">Month</th>@foreach($trends['series'] as $series)<th scope="col">{{ $series['label'] }}</th>@endforeach</tr></thead><tbody>@foreach($trends['labels'] as $monthIndex => $monthLabel)<tr><th scope="row">{{ $monthLabel }}</th>@foreach($trends['series'] as $series)<td>{{ $series['values'][$monthIndex] }}</td>@endforeach</tr>@endforeach</tbody></table>
        @else
            <div class="empty-state"><x-illustration name="empty" size="96"/><span>No activity trend is available to your current role and enabled modules.</span></div>
        @endif
    </section>
@endif
@endsection
