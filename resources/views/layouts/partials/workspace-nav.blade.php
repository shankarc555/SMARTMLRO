<div class="sidebar-inner">
    <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="SmartMLRO dashboard">
        <x-brand-mark size="38"/>
        <span><strong>SmartMLRO</strong><small>COMPLIANCE WORKSPACE</small></span>
    </a>
    @if($currentOrganization)
        <div class="sidebar-workspace"><span>WORKSPACE</span><strong>{{ $currentOrganization->name }}</strong><small>{{ ucfirst(str_replace('_', ' ', $currentRole)) }}</small></div>
    @endif
    <nav class="sidebar-nav" aria-label="Workspace navigation">
        @foreach($navSections as $section)
            <div class="sidebar-nav-section">
                <div class="sidebar-section-label">{{ $section['label'] }}</div>
                @foreach($section['items'] as $item)
                    @php
                        $itemIsActive = is_array($item['active']) ? request()->routeIs(...$item['active']) : request()->routeIs($item['active']);
                        if (isset($item['activeQuery'])) $itemIsActive = $itemIsActive && request()->query($item['activeQuery']['key'], $item['activeQuery']['default'] ?? null) === $item['activeQuery']['value'];
                    @endphp
                    <a class="sidebar-nav-link {{ $itemIsActive ? 'active' : '' }}" href="{{ route($item['route'], $item['params'] ?? []) }}" @if($itemIsActive) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" size="18"/><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <div class="sidebar-footer"><span class="status-dot"></span><span>Organization data protected</span><small>SmartMLRO · Local workspace</small></div>
</div>
