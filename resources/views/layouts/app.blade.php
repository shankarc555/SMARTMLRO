<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SmartMLRO')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
    @php
        $currentOrganization = request()->attributes->get('currentOrganization') ?? ($activeOrganization ?? null);
        $currentRole = (string) (request()->attributes->get('organizationRole') ?? ($currentOrganization?->pivot?->role ?? ''));
        $permissionService = app(\App\Services\OrganizationPermissionService::class);
        $entitlementService = app(\App\Services\OrganizationEntitlementService::class);
        $hasNav = fn (string $permission, ?string $feature = null): bool => $currentOrganization
            && $permissionService->allows($currentRole, $permission)
            && ($feature === null || $entitlementService->allows((int) $currentOrganization->id, $feature));
        $navSections = [];
        $navSections[] = ['label' => 'Workspace', 'items' => [['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'dashboard']]];
        $items = [];
        if ($hasNav('customers.view', 'kyc')) $items[] = ['label' => 'Customers', 'route' => 'kyc.customers.index', 'active' => 'kyc.customers.*', 'icon' => 'users'];
        if ($hasNav('customers.create', 'kyc')) $items[] = ['label' => 'Customer imports', 'route' => 'kyc.customers.imports.index', 'active' => 'kyc.customers.imports.*', 'icon' => 'file'];
        if ($hasNav('customers.documents.manage', 'kyc_documents')) $items[] = ['label' => 'Document review', 'route' => 'kyc.documents.review-queue', 'active' => 'kyc.documents.*', 'icon' => 'file'];
        if ($hasNav('ownership.review', 'ownership')) $items[] = ['label' => 'Ownership and UBO', 'route' => 'kyc.ownership.review-queue', 'active' => 'kyc.ownership.*', 'icon' => 'network'];
        if ($hasNav('risk.approve', 'risk_edd')) $items[] = ['label' => 'Risk review', 'route' => 'kyc.risk.review-queue', 'active' => 'kyc.risk.*', 'icon' => 'shield'];
        if ($hasNav('risk.view', 'risk_edd')) $items[] = ['label' => 'EDD tasks', 'route' => 'kyc.edd.queue', 'active' => 'kyc.edd*', 'icon' => 'clipboard'];
        if ($items) $navSections[] = ['label' => 'Customer due diligence', 'items' => $items];
        $items = [];
        if ($hasNav('screening.view', 'screening')) $items[] = ['label' => 'Screening candidates', 'route' => 'screening.review-queue', 'active' => 'screening.*', 'icon' => 'search'];
        if ($hasNav('cases.view', 'case_management')) $items[] = ['label' => 'Investigation cases', 'route' => 'cases.index', 'active' => ['cases.index', 'cases.show', 'cases.create-for-customer'], 'icon' => 'briefcase'];
        if ($hasNav('cases.investigate', 'case_management') && $hasNav('cases.view', 'case_management')) $items[] = ['label' => 'Workflow reminders', 'route' => 'cases.workflow-alerts', 'active' => 'cases.workflow-alerts*', 'icon' => 'warning'];
        if ($currentRole === 'mlro' && $hasNav('cases.view', 'case_management')) $items[] = ['label' => 'Case escalation alerts', 'route' => 'cases.alerts', 'active' => 'cases.alerts', 'icon' => 'warning'];
        if ($items) $navSections[] = ['label' => 'Screening and investigations', 'items' => $items];
        $items = [];
        if ($hasNav('governance.view', 'governance')) {
            $items[] = ['label' => 'Compliance calendar', 'route' => 'governance.calendar', 'active' => 'governance.calendar', 'icon' => 'calendar'];
            $items[] = ['label' => 'Policies and obligations', 'route' => 'governance.index', 'active' => 'governance.index', 'icon' => 'book'];
        }
        if ($items) $navSections[] = ['label' => 'Governance', 'items' => $items];
        $items = [];
        if ($hasNav('reports.view', 'reports')) {
            $reportItem = fn (string $label, string $section, string $icon = 'chart'): array => [
                'label' => $label, 'route' => 'reports.management', 'params' => ['section' => $section],
                'active' => 'reports.management', 'activeQuery' => ['key' => 'section', 'value' => $section, 'default' => 'all'], 'icon' => $icon,
            ];
            $items[] = $reportItem('Management reports', 'all');
            if ($hasNav('customers.view', 'kyc')) $items[] = $reportItem('Customer reports', 'kyc', 'users');
            if ($hasNav('customers.documents.view', 'kyc_documents')) $items[] = $reportItem('KYC document reports', 'documents', 'file');
            if ($hasNav('ownership.view', 'ownership')) $items[] = $reportItem('Ownership reports', 'ownership', 'network');
            if ($hasNav('risk.view', 'risk_edd')) {
                $items[] = $reportItem('Risk analytics', 'risk', 'shield');
                $items[] = $reportItem('EDD reports', 'edd', 'clipboard');
            }
            if ($hasNav('screening.view', 'screening')) $items[] = $reportItem('Screening reports', 'screening', 'search');
            if ($hasNav('cases.view', 'case_management')) $items[] = $reportItem('Investigation reports', 'cases', 'briefcase');
            if ($hasNav('governance.view', 'governance')) {
                $items[] = $reportItem('Compliance reports', 'obligations', 'book');
                $items[] = $reportItem('Policy reports', 'policies', 'book');
                $items[] = $reportItem('Filing reports', 'filings', 'file');
            }
            if ($hasNav('audit.view')) $items[] = $reportItem('Audit reports', 'audit', 'key');
        }
        if ($items) $navSections[] = ['label' => 'Reports', 'items' => $items];
        $items = [];
        if ($hasNav('organization.manage')) $items[] = ['label' => 'Organization profile', 'route' => 'workspace.profile', 'active' => 'workspace.profile*', 'icon' => 'building'];
        if ($hasNav('workspace.manage')) $items[] = ['label' => 'Administration', 'route' => 'workspace.management', 'active' => 'workspace.management', 'icon' => 'settings'];
        if ($hasNav('members.manage')) $items[] = ['label' => 'Users and invitations', 'route' => 'workspace.members', 'active' => 'workspace.members*', 'icon' => 'users'];
        if ($hasNav('members.manage')) $items[] = ['label' => 'Custom roles', 'route' => 'workspace.roles', 'active' => 'workspace.roles*', 'icon' => 'key'];
        if ($hasNav('integrations.view')) $items[] = ['label' => 'Provider integrations', 'route' => 'workspace.integrations', 'active' => 'workspace.integrations*', 'icon' => 'plug'];
        if ($hasNav('risk.methodology.manage', 'risk_edd')) $items[] = ['label' => 'Risk methodology', 'route' => 'workspace.risk-methodology', 'active' => 'workspace.risk-methodology*', 'icon' => 'clipboard'];
        if ($hasNav('workspace.manage', 'case_management')) $items[] = ['label' => 'Workflow configuration', 'route' => 'workspace.case-workflows', 'active' => ['workspace.case-workflows', 'workspace.case-workflows.update'], 'icon' => 'briefcase'];
        if ($hasNav('workspace.manage')) $items[] = ['label' => 'Subscription and modules', 'route' => 'workspace.subscription', 'active' => 'workspace.subscription', 'icon' => 'layers'];
        if ($hasNav('integrations.view')) $items[] = ['label' => 'Role permissions', 'route' => 'workspace.permissions', 'active' => 'workspace.permissions', 'icon' => 'key'];
        if (auth()->user()->is_platform_admin) {
            $items[] = ['label' => 'Platform organizations', 'route' => 'platform.organizations.index', 'active' => 'platform.organizations.*', 'icon' => 'building'];
            $items[] = ['label' => 'Platform integrations', 'route' => 'platform.integrations.index', 'active' => 'platform.integrations.*', 'icon' => 'plug'];
        }
        if ($items) $navSections[] = ['label' => 'Administration', 'items' => $items];
        $breadcrumbParents = [
            'kyc.customers.index' => ['label' => 'Customer due diligence'],
            'kyc.customers.create' => ['label' => 'Customers', 'route' => 'kyc.customers.index', 'permission' => 'customers.view', 'feature' => 'kyc'],
            'kyc.customers.show' => ['label' => 'Customers', 'route' => 'kyc.customers.index', 'permission' => 'customers.view', 'feature' => 'kyc'],
            'kyc.customers.edit' => ['label' => 'Customers', 'route' => 'kyc.customers.index', 'permission' => 'customers.view', 'feature' => 'kyc'],
            'kyc.customers.documents.index' => ['label' => 'Customer due diligence'],
            'kyc.documents.review-queue' => ['label' => 'Customer due diligence'],
            'kyc.customers.imports.index' => ['label' => 'Customers', 'route' => 'kyc.customers.index', 'permission' => 'customers.view', 'feature' => 'kyc'],
            'kyc.customers.imports.create' => ['label' => 'Customer imports', 'route' => 'kyc.customers.imports.index', 'permission' => 'customers.create', 'feature' => 'kyc'],
            'kyc.customers.imports.map' => ['label' => 'Customer imports', 'route' => 'kyc.customers.imports.index', 'permission' => 'customers.create', 'feature' => 'kyc'],
            'kyc.customers.imports.show' => ['label' => 'Customer imports', 'route' => 'kyc.customers.imports.index', 'permission' => 'customers.create', 'feature' => 'kyc'],
            'kyc.customers.ownership.index' => ['label' => 'Customer due diligence'],
            'kyc.ownership.review-queue' => ['label' => 'Customer due diligence'],
            'kyc.customers.risk.index' => ['label' => 'Customer due diligence'],
            'kyc.risk.review-queue' => ['label' => 'Customer due diligence'],
            'kyc.edd.queue' => ['label' => 'Customer due diligence'],
            'kyc.customers.screening.index' => ['label' => 'Screening and investigations'],
            'screening.review-queue' => ['label' => 'Screening and investigations'],
            'cases.index' => ['label' => 'Screening and investigations'],
            'cases.workflow-alerts' => ['label' => 'Workflow reminders', 'route' => 'cases.index', 'permission' => 'cases.view', 'feature' => 'case_management'],
            'cases.show' => ['label' => 'Investigation cases', 'route' => 'cases.index', 'permission' => 'cases.view', 'feature' => 'case_management'],
            'cases.alerts' => ['label' => 'Investigation cases', 'route' => 'cases.index', 'permission' => 'cases.view', 'feature' => 'case_management'],
            'cases.create-for-customer' => ['label' => 'Investigation cases', 'route' => 'cases.index', 'permission' => 'cases.view', 'feature' => 'case_management'],
            'governance.index' => ['label' => 'Governance'],
            'governance.calendar' => ['label' => 'Policies and obligations', 'route' => 'governance.index', 'permission' => 'governance.view', 'feature' => 'governance'],
            'reports.management' => ['label' => 'Reports'],
            'workspace.profile' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.members' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.members.activity' => ['label' => 'Users and invitations', 'route' => 'workspace.members', 'permission' => 'members.manage'],
            'workspace.permissions' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.roles' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.integrations' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.risk-methodology' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.case-workflows' => ['label' => 'Administration', 'route' => 'workspace.management', 'permission' => 'workspace.manage'],
            'workspace.subscription' => ['label' => 'Administration'],
            'platform.organizations.index' => ['label' => 'Platform administration'],
            'platform.integrations.index' => ['label' => 'Platform administration'],
        ];
        $breadcrumbLabels = [
            'workspace' => 'Select organization', 'kyc.customers.index' => 'Customer registry',
            'kyc.customers.create' => 'Onboard customer', 'kyc.customers.show' => 'Customer profile',
            'kyc.customers.edit' => 'Edit customer profile', 'kyc.customers.documents.index' => 'KYC documents',
            'kyc.documents.review-queue' => 'Document review queue', 'kyc.customers.imports.index' => 'Customer imports',
            'kyc.customers.imports.create' => 'Upload customer file', 'kyc.customers.imports.map' => 'Map import columns',
            'kyc.customers.imports.show' => 'Import record', 'kyc.customers.ownership.index' => 'Ownership and UBO',
            'kyc.ownership.review-queue' => 'Ownership review queue', 'kyc.customers.risk.index' => 'Risk and EDD',
            'kyc.risk.review-queue' => 'Risk review queue', 'kyc.edd.queue' => 'EDD task queue',
            'kyc.customers.screening.index' => 'Customer screening', 'screening.review-queue' => 'Screening review queue',
            'cases.index' => 'Investigation cases', 'cases.alerts' => 'Case escalation alerts', 'cases.workflow-alerts' => 'Workflow reminders', 'cases.show' => 'Investigation case',
            'cases.create-for-customer' => 'Open investigation', 'governance.calendar' => 'Compliance calendar', 'governance.index' => 'Policies and obligations',
            'reports.management' => 'Management reports', 'workspace.management' => 'Administration',
            'workspace.profile' => 'Organization profile', 'workspace.members' => 'Users and invitations',
            'workspace.members.activity' => 'Member activity history',
            'workspace.permissions' => 'Role permissions', 'workspace.roles' => 'Custom roles',
            'workspace.integrations' => 'Provider integrations', 'workspace.risk-methodology' => 'Risk methodology',
            'workspace.case-workflows' => 'Case workflow defaults', 'workspace.subscription' => 'Subscription and modules',
            'platform.organizations.index' => 'Platform organizations',
            'platform.integrations.index' => 'Platform integrations',
        ];
    @endphp
    <div class="app-shell">
        <aside class="smartmlro-sidebar d-none d-lg-flex">@include('layouts.partials.workspace-nav')</aside>
        <div class="app-main">
            <header class="app-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-light border d-lg-none p-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#workspaceSidebarMobile" aria-controls="workspaceSidebarMobile" aria-label="Open navigation"><x-icon name="menu" size="19"/></button>
                    @if($currentOrganization)
                        <div class="topbar-organization"><span class="topbar-org-label">ACTIVE WORKSPACE</span><strong>{{ $currentOrganization->name }}</strong></div>
                    @else
                        <a class="topbar-brand" href="{{ route('dashboard') }}">SmartMLRO</a>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <a class="btn btn-sm btn-light border" href="{{ route('dashboard') }}">Workspaces</a>
                    <div class="topbar-user"><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="d-none d-md-inline">{{ auth()->user()->name }}</span></div>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" type="submit"><x-icon name="logout" size="15"/><span class="d-none d-sm-inline">Sign out</span></button></form>
                </div>
            </header>
            <main class="workspace-content">
                @unless(request()->routeIs('dashboard'))
                    @php
                        $currentRouteName = (string) request()->route()?->getName();
                        $breadcrumbLabel = $breadcrumbLabels[$currentRouteName] ?? \Illuminate\Support\Str::headline(str_replace('.', ' ', $currentRouteName));
                        if ($currentRouteName === 'reports.management') {
                            $breadcrumbLabel = match (request()->query('section', 'all')) {
                                'kyc' => 'Customer reports', 'ownership' => 'Ownership reports', 'risk' => 'Risk analytics',
                                'screening' => 'Screening reports', 'cases' => 'Investigation reports', 'edd' => 'EDD reports',
                                'obligations' => 'Compliance reports', 'filings' => 'Filing reports', 'audit' => 'Audit reports',
                                default => 'Management reports',
                            };
                        }
                        $breadcrumbParent = $breadcrumbParents[$currentRouteName] ?? null;
                        $breadcrumbParentLinked = $breadcrumbParent && isset($breadcrumbParent['route'])
                            && $hasNav($breadcrumbParent['permission'], $breadcrumbParent['feature'] ?? null);
                    @endphp
                    <nav class="page-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a>@if($breadcrumbParent)<span aria-hidden="true">/</span>@if($breadcrumbParentLinked)<a href="{{ route($breadcrumbParent['route']) }}">{{ $breadcrumbParent['label'] }}</a>@else<span>{{ $breadcrumbParent['label'] }}</span>@endif @endif<span aria-hidden="true">/</span><span aria-current="page">{{ $breadcrumbLabel }}</span></nav>
                @endunless
                @yield('content')
            </main>
        </div>
    </div>
    <div class="offcanvas offcanvas-start smartmlro-mobile-sidebar" tabindex="-1" id="workspaceSidebarMobile" aria-labelledby="workspaceSidebarMobileLabel">
        <div class="offcanvas-header"><h2 class="offcanvas-title" id="workspaceSidebarMobileLabel">SmartMLRO</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
        <div class="offcanvas-body p-0">@include('layouts.partials.workspace-nav')</div>
    </div>
@else
    <nav class="navbar navbar-dark navbar-smartmlro"><div class="container-fluid page-container"><a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}"><x-brand-mark size="34" class="brand-mark navbar-brand-mark"/><span>SmartMLRO</span></a><div class="d-flex ms-auto align-items-center gap-2"><a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Sign in</a>@if(Route::has('register'))<a class="btn btn-light btn-sm text-primary" href="{{ route('register') }}">Create workspace</a>@endif</div></div></nav>
    <main class="container page-container py-4 py-lg-5">@yield('content')</main>
@endauth
</body>
</html>
