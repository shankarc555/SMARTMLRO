@extends('layouts.app')

@section('title', 'Member activity | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
        <div class="eyebrow">ADMINISTRATION · ACCESS HISTORY</div>
        <h1>Member activity history</h1>
        <p class="text-muted mb-0">{{ $member->pivot->display_name ?: $member->name }} · {{ $member->email }} · {{ $organization->name }}</p>
    </div>
    <a class="btn btn-light border" href="{{ route('workspace.members') }}">Back to users and invitations</a>
</div>

<section class="management-section mb-3" aria-labelledby="activity-filter-title">
    <div class="section-heading"><div><div class="eyebrow">AUDIT HISTORY</div><h2 id="activity-filter-title">Recorded organization activity</h2></div><p>{{ number_format($activity->total()) }} event(s)</p></div>
    <p class="small text-muted">Events are limited to this member’s actions in the active organization. This view shows module, action, record type and internal reference only; event metadata and record contents are omitted.</p>
    <form method="GET" action="{{ route('workspace.members.activity', $member->id) }}" class="row g-2 align-items-end" role="search" aria-label="Filter member activity">
        <div class="col-sm-8 col-lg-5">
            <label class="form-label small" for="activity-module">Module</label>
            <select class="form-select form-select-sm" id="activity-module" name="module">
                <option value="">All recorded modules</option>
                @foreach($moduleLabels as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['module'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-primary btn-sm" type="submit">Apply filter</button></div>
        <div class="col-auto"><a class="btn btn-light border btn-sm" href="{{ route('workspace.members.activity', $member->id) }}">Clear</a></div>
    </form>
</section>

<section class="management-section" aria-label="Member activity events">
    @forelse($activity as $event)
        <div class="activity-row">
            <span class="activity-marker"><x-icon name="clock" size="15"/></span>
            <div class="activity-copy">
                <strong>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</strong>
                <div class="small text-muted">{{ $moduleLabels[$event->module] ?? 'Organization activity' }} · {{ $event->subject_type }} #{{ $event->subject_id }}</div>
            </div>
            <time class="small text-muted" datetime="{{ \Illuminate\Support\Carbon::parse($event->created_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}</time>
        </div>
    @empty
        <div class="empty-state"><x-illustration name="empty" size="88"/><span>No activity events match this member and filter.</span></div>
    @endforelse
    @if($activity->hasPages())<div class="pt-3">{{ $activity->links() }}</div>@endif
</section>
@endsection
