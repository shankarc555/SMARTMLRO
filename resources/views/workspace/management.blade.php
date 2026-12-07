@extends('layouts.app')

@section('title', 'Administration | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">ORGANIZATION CONTROL CENTRE</div><h1>Administration</h1><p class="text-muted mb-0">Manage organization resources, access and compliance configuration.</p></div>
    <span class="role-pill">{{ ucfirst(str_replace('_', ' ', $role)) }}</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="metric-card"><span>Active members</span><strong>{{ number_format($activeMembers) }}</strong><small>Organization users</small></div></div>
    <div class="col-sm-4"><div class="metric-card"><span>Pending invitations</span><strong>{{ number_format($pendingInvitations) }}</strong><small>Awaiting acceptance</small></div></div>
    <div class="col-sm-4"><div class="metric-card"><span>Enabled modules</span><strong>{{ number_format($enabledModules) }}</strong><small>{{ ucfirst(str_replace('_', ' ', $subscriptionStatus)) }} subscription</small></div></div>
</div>

<section class="management-section mb-4" aria-labelledby="admin-settings-title">
    <div class="section-heading"><div><div class="eyebrow">CONFIGURATION</div><h2 id="admin-settings-title">Organization settings</h2></div><p>Changes follow role permissions and are recorded in workspace history.</p></div>
    @if($settingsBySection->isNotEmpty())
        @foreach($settingsBySection as $section => $sectionSettings)
            <div class="{{ !$loop->first ? 'mt-4 pt-3 border-top' : '' }}">
                @if($settingsBySection->count() > 1)<h3 class="h6 text-secondary mb-2">{{ $section }}</h3>@endif
                <div class="row g-2">
                    @foreach($sectionSettings as $setting)
                        @php $icon = match($setting['route']) { 'workspace.profile' => 'building', 'workspace.members' => 'users', 'workspace.permissions' => 'key', 'workspace.integrations' => 'plug', 'workspace.risk-methodology' => 'clipboard', 'workspace.case-workflows' => 'briefcase', 'workspace.subscription' => 'layers', 'platform.organizations.index' => 'building', default => 'settings' }; @endphp
                        <div class="col-md-6 col-xl-4"><a class="management-card admin-link-card" href="{{ route($setting['route']) }}"><span class="admin-link-icon"><x-icon :name="$icon" size="18"/></span><span class="management-card-arrow" aria-hidden="true"><x-icon name="chevron" size="16"/></span><strong>{{ $setting['title'] }}</strong><span>{{ $setting['description'] }}</span></a></div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @else
        <div class="empty-state">No configuration areas are available for your role.</div>
    @endif
</section>
@endsection
