@extends('layouts.app')

@section('title', 'Workflow reminders | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">SCREENING AND INVESTIGATIONS</div><h1>Workflow reminders</h1><p class="text-muted mb-0">In-app reminders for assigned investigator stages that have passed their configured target.</p></div>
    @if($unreadCount > 0)<form method="POST" action="{{ route('cases.workflow-alerts.read-all') }}">@csrf<button class="btn btn-light border">Mark all {{ number_format($unreadCount) }} as read</button></form>@endif
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<section class="management-section p-0 overflow-hidden" aria-labelledby="workflow-alert-list">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center"><h2 class="h6 mb-0" id="workflow-alert-list">Your review-stage reminders</h2><span class="small text-muted">{{ number_format($alerts->total()) }} total</span></div>
    @forelse($alerts as $alert)
        <article class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3 {{ $alert->read_at ? '' : 'bg-light' }}">
            <div><div class="d-flex align-items-center gap-2"><x-icon name="warning" size="17"/><strong>{{ $alert->stage_title }} is overdue · Case {{ $alert->case_reference }}</strong>@if(!$alert->read_at)<span class="status-chip status-in_review">Unread</span>@endif</div><div class="small text-muted mt-1">Stage target {{ \Illuminate\Support\Carbon::parse($alert->stage_due_at)->format('d M Y H:i') }} · Reminder created {{ \Illuminate\Support\Carbon::parse($alert->created_at)->format('d M Y H:i') }} · Case status {{ ucfirst(str_replace('_',' ',$alert->case_status)) }}</div></div>
            <div class="d-flex align-items-center gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('cases.show', $alert->case_id) }}">Open case</a>@if(!$alert->read_at)<form method="POST" action="{{ route('cases.workflow-alerts.read',$alert->id) }}">@csrf<button class="btn btn-sm btn-light border">Mark read</button></form>@endif</div>
        </article>
    @empty
        <div class="empty-state"><x-illustration name="investigation" size="96"/><span>No assigned review-stage reminders have been generated for you.</span></div>
    @endforelse
    @if($alerts->hasPages())<div class="p-3">{{ $alerts->links() }}</div>@endif
</section>
@endsection
