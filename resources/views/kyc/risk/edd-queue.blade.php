@extends('layouts.app')

@section('title', 'EDD work queue | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Enhanced due diligence queue</h1><p class="text-muted mb-0">Organization-scoped EDD tasks, ownership, and due dates.</p></div>
    <a class="btn btn-light border" href="{{ route('dashboard') }}">Dashboard</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('kyc.edd.queue') }}" class="row g-2 p-3 border-bottom">
        <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Open and in progress</option>@foreach(['open','in_progress','completed','waived'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '')===$status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="due">Due date</label><select class="form-select" id="due" name="due"><option value="">Any date</option>@foreach(['overdue'=>'Overdue','upcoming'=>'Due within 14 days','unscheduled'=>'No due date'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['due'] ?? '')===$value)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="assignment">Assignment</label><select class="form-select" id="assignment" name="assignment"><option value="">Everyone</option><option value="mine" @selected(($filters['assignment'] ?? '')==='mine')>Assigned to me</option><option value="unassigned" @selected(($filters['assignment'] ?? '')==='unassigned')>Unassigned</option></select></div>
        <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Apply filters</button><a class="btn btn-outline-secondary" href="{{ route('kyc.edd.queue') }}">Clear</a></div>
    </form>
    <div class="px-3 pt-2"><span class="role-pill">{{ $tasks->total() }} matching task(s)</span></div>
    <div class="list-group list-group-flush">
        @forelse($tasks as $task)
            @php($customer = $task->assessment?->customer)
            <article class="list-group-item p-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div><strong>{{ $task->title }}</strong>
                        @if($task->due_date && $task->due_date->isBefore(today()) && !in_array($task->status,['completed','waived'],true))<span class="badge text-bg-danger">Overdue</span>@endif
                        <div class="small text-muted">{{ ucfirst(str_replace('_',' ',$task->category)) }} · {{ ucfirst(str_replace('_',' ',$task->status)) }} · Due {{ $task->due_date?->format('d M Y') ?? 'not set' }} · Assigned to {{ $task->assignee?->name ?? 'Unassigned' }}</div>
                        <div class="small text-muted">Customer: {{ $customer?->legal_name ?? 'Customer unavailable' }} · Assessment v{{ $task->assessment?->version ?? '—' }}</div>
                    </div>
                    @if($customer)<a class="btn btn-sm btn-outline-primary" href="{{ route('kyc.customers.risk.index',$customer->id) }}">Open risk assessment and update task</a>@endif
                </div>
                @if($task->description)<p class="small mb-1 mt-2">{{ $task->description }}</p>@endif
                @if($task->evidenceDocument)
                    <p class="small mb-0 mt-2">
                        Linked KYC evidence: {{ ucfirst(str_replace('_', ' ', $task->evidenceDocument->document_category)) }} · {{ ucfirst($task->evidenceDocument->verification_status) }}
                        @if(!$task->evidenceDocument->trashed())
                            · <a href="{{ route('kyc.documents.download', $task->evidenceDocument->id) }}">Open private document</a>
                        @else
                            · Archived
                        @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="list-group-item"><div class="empty-state"><x-illustration name="edd" size="96"/><span>No EDD tasks match the selected filters.</span></div></div>
        @endforelse
    </div>
    @if($tasks->hasPages())<div class="card-body">{{ $tasks->links() }}</div>@endif
</div>
@endsection
