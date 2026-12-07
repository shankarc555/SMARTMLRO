@extends('layouts.app')

@section('title', 'Investigation Cases | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">SCREENING AND INVESTIGATIONS</div><h1>Investigation cases</h1><p class="text-muted mb-0">Organization-scoped investigation workload and response targets.</p></div>
    <a href="{{ route('kyc.customers.index') }}" class="btn btn-light border">Customers</a>
</div>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

<div class="card"><div class="card-body p-0">
    <form method="GET" action="{{ route('cases.index') }}" class="row g-2 p-3 border-bottom">
        <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option>@foreach(['open','investigating','pending_mlro','closed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '')===$status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="">All priorities</option>@foreach(['low','standard','high','urgent'] as $priority)<option value="{{ $priority }}" @selected(($filters['priority'] ?? '')===$priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="assignment">Assignment</label><select class="form-select" id="assignment" name="assignment"><option value="">Everyone</option><option value="mine" @selected(($filters['assignment'] ?? '')==='mine')>Assigned to me</option><option value="unassigned" @selected(($filters['assignment'] ?? '')==='unassigned')>Unassigned</option></select></div>
        <div class="col-md-3"><label class="form-label" for="case_type">Case type</label><select class="form-select" id="case_type" name="case_type"><option value="">All types</option>@foreach(\App\Services\CaseWorkflowDefaultsService::CASE_TYPES as $type=>$label)<option value="{{ $type }}" @selected(($filters['case_type'] ?? '')===$type)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="due">Response target</label><select class="form-select" id="due" name="due"><option value="">All targets</option><option value="overdue" @selected(($filters['due'] ?? '')==='overdue')>Overdue</option><option value="upcoming" @selected(($filters['due'] ?? '')==='upcoming')>Due in 7 days</option><option value="unscheduled" @selected(($filters['due'] ?? '')==='unscheduled')>No due time</option></select></div>
        <div class="col-md-3"><label class="form-label" for="escalation">Escalation</label><select class="form-select" id="escalation" name="escalation"><option value="">All cases</option><option value="overdue" @selected(($filters['escalation'] ?? '')==='overdue')>Overdue escalation</option><option value="scheduled" @selected(($filters['escalation'] ?? '')==='scheduled')>Upcoming escalation</option></select></div>
        <div class="col-md-9"><label class="form-label" for="search">Case reference, title, or customer</label><input class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" autocomplete="off"></div>
        <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Apply filters</button><a class="btn btn-outline-secondary" href="{{ route('cases.index') }}">Clear</a></div>
    </form>
    <div class="px-3 pt-2 d-flex justify-content-between align-items-center"><span class="role-pill">{{ $cases->total() }} matching case(s)</span><span class="small text-muted">Final case dispositions remain MLRO-controlled.</span></div>
    @if($cases->isEmpty())
        <div class="p-3"><div class="empty-state"><x-illustration name="investigation" size="104"/><span>No cases match the selected filters. Adjust filters or open an investigation from a customer or screening candidate.</span></div></div>
    @else
        <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Reference</th><th>Customer</th><th>Type</th><th>Priority</th><th>Status</th><th>Response target</th><th>Escalation target</th><th>Assigned to</th><th></th></tr></thead>
            <tbody>@foreach($cases as $case)
                <tr>
                    <td>{{ $case->case_reference }}</td>
                    <td>{{ $case->customer?->legal_name ?? 'Customer unavailable' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $case->case_type)) }}</td>
                    <td><span class="badge text-bg-light border">{{ ucfirst($case->priority) }}</span></td>
                    <td><span class="badge text-bg-light border">{{ ucfirst(str_replace('_', ' ', $case->status)) }}</span></td>
                    <td>@if($case->due_at)<span class="{{ $case->due_at->isPast() && $case->status !== 'closed' ? 'text-danger fw-semibold' : '' }}">{{ $case->due_at->format('d M Y H:i') }}</span>@if($case->due_at->isPast() && $case->status !== 'closed')<div class="small text-danger">Overdue</div>@endif @else <span class="text-muted">No target</span>@endif</td>
                    <td>@if($case->escalation_due_at)<span class="{{ $case->escalation_due_at->isPast() && $case->status !== 'closed' ? 'text-danger fw-semibold' : '' }}">{{ $case->escalation_due_at->format('d M Y H:i') }}</span>@if($case->escalation_due_at->isPast() && $case->status !== 'closed')<div class="small text-danger">Escalation due</div>@endif @else <span class="text-muted">—</span>@endif</td>
                    <td>{{ $case->assignee?->name ?? 'Unassigned' }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('cases.show', $case->id) }}">View</a></td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="p-3">{{ $cases->links() }}</div>
    @endif
</div></div>
@endsection
