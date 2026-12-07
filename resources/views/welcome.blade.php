@extends('layouts.app')

@section('title', 'SmartMLRO | AML compliance operations')

@section('content')
<section class="landing-hero rounded-4 p-4 p-lg-5 mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge text-bg-light mb-3">AML operations workspace</span>
            <h1 class="display-4 fw-bold mb-3">A clearer way to manage compliance work</h1>
            <p class="lead mb-4">Bring customer due diligence, ownership reviews, risk assessments, investigations, and governance records into one organization-scoped workspace.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-light btn-lg" href="{{ route('register') }}">Create your workspace</a>
                <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Sign in</a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="landing-principle rounded-4 p-4">
                <div class="small text-uppercase fw-semibold mb-2">Decision authority</div>
                <p class="h5 mb-2">The MLRO makes final compliance decisions.</p>
                <p class="mb-0 small">Screening candidates and copilot text remain unverified until reviewed by people in your organization.</p>
            </div>
        </div>
    </div>
</section>

<section class="mb-5" aria-labelledby="workspace-capabilities">
    <div class="mb-4">
        <h2 id="workspace-capabilities" class="h3">Connected compliance workflows</h2>
        <p class="text-muted mb-0">Organize the evidence, reviews, and actions your team manages.</p>
    </div>
    <div class="row g-3">
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">KYC and private documents</h3>
                    <p class="text-muted mb-0">Maintain customer profiles and protected KYC documents with review history and organization-level access.</p>
                </div>
            </article>
        </div>
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">Ownership, risk, and EDD</h3>
                    <p class="text-muted mb-0">Record ownership structures, apply your organization’s risk methodology, and track enhanced due diligence work.</p>
                </div>
            </article>
        </div>
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">Screening and investigations</h3>
                    <p class="text-muted mb-0">Review provider-returned candidates, escalate investigations, and retain human MLRO decisions.</p>
                </div>
            </article>
        </div>
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">Policies and obligations</h3>
                    <p class="text-muted mb-0">Maintain organization-defined policies, operational obligations, and reviewed regulatory report records.</p>
                </div>
            </article>
        </div>
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">Tenant administration</h3>
                    <p class="text-muted mb-0">Manage organization members, permissions, module entitlements, and subscription records.</p>
                </div>
            </article>
        </div>
        <div class="col-md-6 col-xl-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="h5">Organization-scoped records</h3>
                    <p class="text-muted mb-0">Keep customer operations, reviews, and audit history separated by organization.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="landing-note rounded-3 p-4">
    <h2 class="h5">Provider coverage is shown transparently</h2>
    <p class="mb-0">Screening adapters must declare their scope and requested customer fields. SmartMLRO does not provide real sanctions, PEP, or adverse-media data by default; connect a licensed provider before using screening for customer decisions.</p>
</section>
@endsection
