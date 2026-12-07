@extends('layouts.app')

@section('title', request()->query('section') === 'audit' ? 'Audit reports | SmartMLRO' : (request()->query('section') === 'risk' ? 'Risk analytics | SmartMLRO' : 'Management reports | SmartMLRO'))

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">REPORTS AND ANALYTICS</div><h1>{{ $reportSections[$filters['section']] ?? 'Management reports' }}</h1><p class="text-muted mb-0">Organization-scoped reports for {{ $organization->name }}.</p></div>
    <div class="d-flex flex-wrap gap-2 report-actions"><button type="button" class="btn btn-light border d-inline-flex align-items-center gap-2" onclick="window.print()"><x-icon name="file" size="16"/>Print or save PDF</button><a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('reports.management-export', request()->only(['from','to','section','q','sort'])) }}"><x-icon name="file" size="16"/>Download CSV</a></div>
</div>
<div class="report-context mb-4"><x-icon name="shield" size="17"/><span>Generated {{ $generatedAt->format('d M Y, H:i') }}. Contains aggregates only; it is not a regulator-prescribed report or filing.</span></div>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<form method="GET" action="{{ route('reports.management') }}" class="management-section report-filters mb-4">
    <div class="section-heading"><div><div class="eyebrow">REPORT FILTERS</div><h2>Search and refine</h2></div><p>Dates and family filter distributions; search and sort apply to distribution rows. Work queue totals remain live.</p></div>
    <div class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-3"><label for="report-section" class="form-label">Report family</label><select class="form-select" id="report-section" name="section">@foreach($reportSections as $key=>$label)<option value="{{ $key }}" @selected(($filters['section'] ?? 'all')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-md-3"><label for="report-from" class="form-label">Created from</label><input class="form-control" type="date" id="report-from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="col-sm-6 col-md-3"><label for="report-to" class="form-label">Created through</label><input class="form-control" type="date" id="report-to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="col-sm-6 col-md-3"><label for="report-search" class="form-label">Search distributions</label><input class="form-control" type="search" id="report-search" name="q" value="{{ $filters['q'] }}" maxlength="120" placeholder="Measure or value"></div>
        <div class="col-sm-6 col-md-3"><label for="report-sort" class="form-label">Sort rows</label><select class="form-select" id="report-sort" name="sort"><option value="section" @selected($filters['sort']==='section')>Report family</option><option value="value_asc" @selected($filters['sort']==='value_asc')>Value A to Z</option><option value="count_desc" @selected($filters['sort']==='count_desc')>Record count, highest first</option></select></div>
        <div class="col-sm-6 col-md-3 d-flex gap-2"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-light border" href="{{ route('reports.management') }}">Clear</a></div>
    </div>
</form>

<section class="mb-4" aria-labelledby="work-queue-report-title">
    <div class="section-heading mb-3"><div><div class="eyebrow">CURRENT OPERATIONS</div><h2 id="work-queue-report-title">Work queue summary</h2></div><span class="small text-muted">Current counts, not a time-series trend</span></div>
    @if($metrics)
        <div class="row g-2">
            @foreach($metrics as $key => $value)
                @php $label = ucwords(str_replace('_', ' ', $key)); @endphp
                <div class="col-6 col-md-4 col-xl-3"><article class="report-metric"><span>{{ $label }}</span><strong>{{ number_format((int)$value) }}</strong></article></div>
            @endforeach
        </div>
    @else
        <div class="empty-state">No report measures are available to your role.</div>
    @endif
</section>

<section class="management-section" aria-labelledby="distribution-title">
    <div class="section-heading"><div><div class="eyebrow">RECORD STATUS</div><h2 id="distribution-title">Record distributions</h2></div><span class="role-pill">{{ number_format($distributions->total()) }} matching row(s)</span></div>
    @forelse($distributions->getCollection()->groupBy('section') as $section => $rows)
        <div class="report-group">
            <h3>{{ $section }}</h3>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Measure</th><th>Value</th><th class="text-end">Records</th></tr></thead>
                <tbody>@foreach($rows as $row)<tr><td>{{ $row['measure'] }}</td><td>{{ ucfirst(str_replace('_', ' ', (string)$row['value'])) }}</td><td class="text-end fw-semibold">{{ number_format((int)$row['count']) }}</td></tr>@endforeach</tbody>
            </table></div>
        </div>
    @empty
        <div class="empty-state"><x-illustration name="empty" size="96"/><span>No report rows match these filters.</span></div>
    @endforelse
    @if($distributions->hasPages())<div class="mt-3">{{ $distributions->links() }}</div>@endif
</section>

@if($jurisdictionProfiles)
<section class="management-section mt-4" aria-labelledby="jurisdiction-profile-title">
    <div class="section-heading"><div><div class="eyebrow">RECORDED CUSTOMER FIELDS</div><h2 id="jurisdiction-profile-title">Jurisdiction profile</h2></div><p>Counts of trimmed customer field values, limited to this organization and selected creation period. Search applies to distribution rows only.</p></div>
    <div class="alert alert-info py-2 small">Nationality and country of incorporation are not evidence of residence, exposure, country risk, sanctions status, or screening coverage. “Not recorded” shows missing source values.</div>
    <div class="row g-3">
        @foreach($jurisdictionProfiles as $profile)
            @php($maximum = max(1, max(array_column($profile['values'], 'count'))))
            <div class="col-12 col-xl-6">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6">{{ $profile['title'] }}</h3>
                    <p class="small text-muted">{{ number_format($profile['total']) }} customer records</p>
                    <ul class="jurisdiction-chart list-unstyled mb-0" aria-label="{{ $profile['title'] }} counts">
                        @foreach($profile['values'] as $value)
                            @php($barWidth = $value['count'] > 0 ? round(($value['count'] / $maximum) * 100, 2) : 0)
                            <li class="jurisdiction-row">
                                <span class="jurisdiction-label">{{ $value['label'] }}</span>
                                <span class="jurisdiction-track" aria-hidden="true"><span style="width:{{ $barWidth }}%"></span></span>
                                <strong>{{ number_format($value['count']) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
<p class="small text-muted mt-3">This management view excludes customer identities, private document contents, case notes, and filing response contents. Generic management exports are not official regulatory submissions.</p>
@endsection
