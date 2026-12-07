@extends('layouts.app')

@section('title', 'Custom roles | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ADMINISTRATION · ACCESS</div><h1>Custom roles</h1><p class="text-muted mb-0">Create organization roles from approved module permissions and assign them to members.</p></div>
    <a class="btn btn-light border" href="{{ route('workspace.members') }}">Users and invitations</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="alert alert-info small mb-3">Custom roles cannot receive organization administration, member administration, provider approval/revocation, risk methodology publication, or final compliance decision permissions. Those decision rights remain with the standard MLRO role.</div>

<section class="management-section mb-3" aria-labelledby="create-role-title">
    <div class="section-heading"><div><div class="eyebrow">NEW ACCESS PROFILE</div><h2 id="create-role-title">Create a custom role</h2></div><p>Role changes are tenant-scoped and recorded in audit history.</p></div>
    <form method="POST" action="{{ route('workspace.roles.store') }}">@csrf
        <div class="row g-2 mb-3">
            <div class="col-md-5"><label class="form-label fw-semibold" for="new-role-name">Role name</label><input class="form-control" id="new-role-name" name="name" value="{{ old('name') }}" maxlength="80" required></div>
            <div class="col-md-7"><label class="form-label fw-semibold" for="new-role-description">Description</label><input class="form-control" id="new-role-description" name="description" value="{{ old('description') }}" maxlength="255"></div>
        </div>
        <fieldset class="mb-3"><legend class="h6">Permissions</legend>
            <div class="row g-3">
                @foreach($permissionGroups as $group => $permissions)
                    <div class="col-md-6 col-xl-4"><div class="permission-group"><strong>{{ $group }}</strong>
                        @foreach($permissions as $permission)
                            <label class="form-check d-flex align-items-start gap-2 mt-2"><input class="form-check-input mt-1" type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $oldPermissions, true))><span class="form-check-label">{{ \Illuminate\Support\Str::headline(str_replace('.', ' / ', $permission)) }}</span></label>
                        @endforeach
                    </div></div>
                @endforeach
            </div>
        </fieldset>
        <button class="btn btn-primary">Create role</button>
    </form>
</section>

<section class="management-section" aria-labelledby="existing-roles-title">
    <div class="section-heading"><div><div class="eyebrow">ORGANIZATION ACCESS</div><h2 id="existing-roles-title">Existing custom roles <span class="section-count">{{ $roles->count() }}</span></h2></div><p>Changes apply to active members with the role.</p></div>
    @forelse($roles as $customRole)
        <details class="custom-role-editor" @if($errors->any() && (string) old('role_id') === (string) $customRole->id) open @endif>
            <summary><span><strong>{{ $customRole->name }}</strong><small>{{ $customRole->description ?: 'No description' }} · {{ $customRole->active_member_count }} active member(s), {{ max(0, $customRole->member_count - $customRole->active_member_count) }} inactive · {{ $customRole->pending_invitation_count }} pending invitation(s)</small></span><span class="status-chip">{{ count($customRole->permissions ?? []) }} permissions</span></summary>
            <form method="POST" action="{{ route('workspace.roles.update', $customRole->id) }}" class="pt-3">@csrf @method('PATCH')<input type="hidden" name="role_id" value="{{ $customRole->id }}">
                <div class="row g-2 mb-3"><div class="col-md-5"><label class="form-label fw-semibold" for="role-name-{{ $customRole->id }}">Role name</label><input class="form-control" id="role-name-{{ $customRole->id }}" name="name" value="{{ old('role_id') == $customRole->id ? old('name') : $customRole->name }}" maxlength="80" required></div><div class="col-md-7"><label class="form-label fw-semibold" for="role-description-{{ $customRole->id }}">Description</label><input class="form-control" id="role-description-{{ $customRole->id }}" name="description" value="{{ old('role_id') == $customRole->id ? old('description') : $customRole->description }}" maxlength="255"></div></div>
                <div class="row g-3 mb-3">@foreach($permissionGroups as $group => $permissions)<div class="col-md-6 col-xl-4"><div class="permission-group"><strong>{{ $group }}</strong>@foreach($permissions as $permission)<label class="form-check d-flex align-items-start gap-2 mt-2"><input class="form-check-input mt-1" type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, old('role_id') == $customRole->id ? $oldPermissions : ($customRole->permissions ?? []), true))><span class="form-check-label">{{ \Illuminate\Support\Str::headline(str_replace('.', ' / ', $permission)) }}</span></label>@endforeach</div></div>@endforeach</div>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary btn-sm">Save role</button></form>
                <form method="POST" action="{{ route('workspace.roles.destroy', $customRole->id) }}" onsubmit="return confirm('Delete this custom role? It can only be deleted when no member or active invitation uses it.');">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" @disabled($customRole->member_count > 0 || $customRole->pending_invitation_count > 0)>Delete role</button></form></div>
        </details>
    @empty
        <div class="empty-state">No custom roles have been created for this organization.</div>
    @endforelse
</section>

<section class="management-section mt-3" aria-labelledby="role-activity-title">
    <div class="section-heading"><div><div class="eyebrow">AUDIT HISTORY</div><h2 id="role-activity-title">Recent role changes</h2></div><p>Latest 100 role configuration events for this organization.</p></div>
    @forelse($roleActivity as $event)
        <div class="activity-row"><span class="activity-marker"><x-icon name="key" size="15"/></span><div class="activity-copy"><strong>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</strong><div class="small text-muted">{{ $event->metadata['name'] ?? 'Organization role' }} · By {{ $event->user?->name ?? 'Former user' }}</div>@if(isset($event->metadata['permissions']))<div class="small text-muted">{{ count($event->metadata['permissions']) }} permissions after change</div>@endif</div><time class="small text-muted" datetime="{{ $event->created_at?->toIso8601String() }}">{{ $event->created_at?->format('d M Y, H:i') }}</time></div>
    @empty<div class="empty-state">No custom-role changes have been recorded.</div>@endforelse
</section>
@endsection
