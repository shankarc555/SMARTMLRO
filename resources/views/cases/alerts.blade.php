@extends('layouts.app')

@section('title', 'Case escalation alerts | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">SCREENING AND INVESTIGATIONS</div><h1>Case escalation alerts</h1><p class="text-muted mb-0">Internal alerts for cases that have passed an organization-configured escalation time.</p></div>
    @if($unreadCount > 0)<form method="POST" action="{{ route('cases.alerts.read-all') }}">@csrf<button class="btn btn-light border">Mark all {{ number_format($unreadCount) }} as read</button></form>@endif
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<section class="management-section p-0 overflow-hidden" aria-labelledby="case-alert-list">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center"><h2 class="h6 mb-0" id="case-alert-list">Your organization alerts</h2><span class="small text-muted">{{ $alerts->total() }} total</span></div>
    @forelse($alerts as $alert)
        <article class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3 {{ $alert->read_at ? '' : 'bg-light' }}">
            <div><div class="d-flex align-items-center gap-2"><x-icon name="warning" size="17"/><strong>Case {{ $alert->case_reference }} passed its escalation time</strong>@if(!$alert->read_at)<span class="status-chip status-in_review">Unread</span>@endif</div><div class="small text-muted mt-1">Escalation target {{ \Illuminate\Support\Carbon::parse($alert->escalation_due_at)->format('d M Y H:i') }} · Alert created {{ \Illuminate\Support\Carbon::parse($alert->created_at)->format('d M Y H:i') }} · Case status {{ ucfirst(str_replace('_',' ',$alert->case_status)) }}</div></div>
            <div class="d-flex align-items-center gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('cases.show', $alert->case_id) }}">Open case</a>@if(!$alert->read_at)<form method="POST" action="{{ route('cases.alerts.read', $alert->id) }}">@csrf<button class="btn btn-sm btn-light border">Mark read</button></form>@endif</div>
        </article>
    @empty
        <div class="empty-state"><x-illustration name="investigation" size="96"/><span>No case escalation alerts have been generated for this organization.</span></div>
    @endforelse
    @if($alerts->hasPages())<div class="p-3">{{ $alerts->links() }}</div>@endif
</section>
@endsection
