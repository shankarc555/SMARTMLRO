@extends('layouts.app')

@section('title', 'Role permissions | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ADMINISTRATION</div><h1>Role permissions</h1><p class="text-muted mb-0">Review the effective permission profiles available to this organization.</p></div>
    <span class="role-pill">Your role: {{ ucfirst(str_replace('_',' ',$role)) }}</span>
</div>
<div class="alert alert-info border-0 small">Permissions are currently defined by SmartMLRO's standard roles. Administrators assign a role to each member; custom role creation and per-permission overrides are not enabled. Final compliance decision permissions remain reserved for the MLRO.</div>

<section class="row g-2" aria-label="Standard role permission profiles">
    @foreach($roles as $availableRole)
        <div class="col-md-6 col-xl-4"><article class="role-permission-card {{ $availableRole===$role?'current':'' }}"><div class="d-flex align-items-start justify-content-between gap-2"><div><span class="eyebrow">{{ str_starts_with($availableRole, 'custom:') ? 'ORGANIZATION ROLE' : 'STANDARD ROLE' }}</span><h2>{{ $roleNames[$availableRole] ?? ucfirst(str_replace('_',' ',$availableRole)) }}</h2></div>@if($availableRole===$role)<span class="workspace-current">Your role</span>@endif</div><p class="small text-muted">{{ count($matrix[$availableRole] ?? []) }} effective permissions</p><div class="permission-chip-list">@forelse($matrix[$availableRole] ?? [] as $permission)<span class="permission-chip">{{ \Illuminate\Support\Str::headline(str_replace('.',' / ',$permission)) }}</span>@empty<span class="small text-muted">No permissions assigned.</span>@endforelse</div></article></div>
    @endforeach
</section>
<p class="small text-muted mt-3 mb-0">Organization-specific roles can be managed by an authorized administrator. Final compliance decision permissions remain reserved for the standard MLRO role.</p>
@endsection
