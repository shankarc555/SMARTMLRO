@props([
    'eyebrow' => 'SMARTMLRO WORKSPACE',
    'headline' => 'Compliance work, clearly organized.',
    'description' => 'Keep customer due diligence, evidence, reviews, and investigations in one organization-scoped workspace.',
])

<div class="auth-layout">
    <aside class="auth-intro" aria-label="SmartMLRO workspace">
        <a class="auth-intro-brand" href="{{ route('home') }}"><x-brand-mark size="46"/><span><strong>SmartMLRO</strong><small>COMPLIANCE WORKSPACE</small></span></a>
        <div class="auth-intro-copy">
            <span class="auth-intro-eyebrow">{{ $eyebrow }}</span>
            <h2>{{ $headline }}</h2>
            <p>{{ $description }}</p>
            <x-illustration name="auth" size="142" class="auth-illustration" />
            <ul class="auth-principles">
                <li><x-icon name="building" size="18"/><span>Organization-scoped customer records</span></li>
                <li><x-icon name="file" size="18"/><span>Private KYC evidence workflows</span></li>
                <li><x-icon name="shield" size="18"/><span>Human MLRO decisions</span></li>
            </ul>
        </div>
        <p class="auth-intro-footer">SmartMLRO · Secure access for your organization</p>
    </aside>

    <section class="auth-main">
        <a class="auth-mobile-brand" href="{{ route('home') }}"><x-brand-mark size="38"/><span><strong>SmartMLRO</strong><small>COMPLIANCE WORKSPACE</small></span></a>
        <div class="auth-form-card">{{ $slot }}</div>
        <p class="auth-main-footer">Access is governed by your organization membership and role.</p>
    </section>
</div>
