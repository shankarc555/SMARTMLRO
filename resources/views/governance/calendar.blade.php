@extends('layouts.app')

@section('title', 'Compliance calendar | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">GOVERNANCE · DEADLINES</div><h1>Compliance calendar</h1><p class="text-muted mb-0">Organization-recorded obligation dates, active policy reviews, and filing requirements.</p></div>
    <a class="btn btn-light border" href="{{ route('governance.index') }}">Manage governance records</a>
</div>

<section class="management-section mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <a class="btn btn-light border" aria-label="Previous month" href="{{ route('governance.calendar', ['month' => $previousMonth]) }}"><x-icon name="chevron" size="16" class="calendar-chevron-prev"/></a>
            <h2 class="h5 mb-0" aria-live="polite">{{ $month->format('F Y') }}</h2>
            <a class="btn btn-light border" aria-label="Next month" href="{{ route('governance.calendar', ['month' => $nextMonth]) }}"><x-icon name="chevron" size="16"/></a>
        </div>
        <form method="GET" action="{{ route('governance.calendar') }}" class="d-flex align-items-end gap-2">
            <div><label for="calendar-month" class="form-label small mb-1">Go to month</label><input class="form-control form-control-sm" type="month" id="calendar-month" name="month" value="{{ $month->format('Y-m') }}" required></div>
            <button class="btn btn-primary btn-sm">Go</button>
        </form>
    </div>
    <p class="small text-muted">{{ number_format($eventCount) }} dated item(s) recorded for this month. Dates and statuses reflect organization records; this calendar does not create regulatory deadlines.</p>
    @if($eventCount)
        <div class="table-responsive governance-calendar-scroll">
            <table class="table table-bordered governance-calendar mb-0">
                <thead><tr>@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $weekday)<th scope="col">{{ $weekday }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($weeks as $week)
                    <tr>@foreach($week as $day)
                        <td class="{{ $day['inMonth'] ? '' : 'governance-calendar-outside' }} {{ $day['isToday'] ? 'governance-calendar-today' : '' }}">
                            <div class="governance-calendar-day"><span>{{ $day['number'] }}</span>@if($day['isToday'])<small>Today</small>@endif</div>
                            @foreach($day['events']->take(3) as $event)
                                <a class="governance-calendar-event" href="{{ route('governance.index') }}#{{ $event['anchor'] }}" title="{{ $event['type'] }}: {{ $event['title'] }} · {{ $event['status'] }}">
                                    <span class="governance-calendar-event-type">{{ $event['type'] }}</span><span class="governance-calendar-event-title">{{ $event['title'] }}</span>
                                </a>
                            @endforeach
                            @if($day['events']->count() > 3)<a class="governance-calendar-more" href="#calendar-events-heading">+{{ $day['events']->count() - 3 }} more · full list</a>@endif
                        </td>
                    @endforeach</tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty-state"><x-illustration name="governance" size="96"/><span>No dated governance items are recorded for this month.</span><a href="{{ route('governance.index') }}">Review policies, obligations and filings</a></div>
    @endif
</section>

@if($eventCount)
    <section class="management-section p-0 overflow-hidden" aria-labelledby="calendar-events-heading">
        <div class="p-3 border-bottom"><div class="eyebrow">MONTHLY REGISTER</div><h2 id="calendar-events-heading" class="h5 mb-0">All dated items</h2></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th class="ps-3">Due date</th><th>Type and record</th><th>Status</th><th>Owner / preparer</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
        @foreach($events as $event)
            <tr><td class="ps-3 text-nowrap">{{ \Illuminate\Support\Carbon::parse($event['date'])->format('D, d M Y') }}</td><td><strong>{{ $event['title'] }}</strong><div class="small text-muted">{{ $event['type'] }}</div></td><td><span class="status-chip status-{{ str_replace(' ', '_', $event['status']) }}">{{ ucfirst($event['status']) }}</span></td><td>{{ $event['owner'] }}</td><td class="text-end pe-3"><a class="btn btn-sm btn-light border" href="{{ route('governance.index') }}#{{ $event['anchor'] }}">Open record</a></td></tr>
        @endforeach
        </tbody></table></div>
    </section>
@endif
@endsection
