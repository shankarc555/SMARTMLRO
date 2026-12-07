@extends('layouts.app')

@section('title', 'Onboard customer | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Onboard a customer</h1><p class="text-muted mb-0">Capture the customer profile in {{ $organization->name }}. You can add protected evidence after the record is created.</p></div>
    <a class="btn btn-light border" href="{{ route('kyc.customers.index') }}">Back to customers</a>
</div>
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Review the information below.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@php($draftData = $draft?->data ?? [])
@php($initialStep = $errors->hasAny(['email', 'phone', 'id_document_type', 'id_number', 'id_expiry_date']) ? 2 : ($errors->has('notes') ? 3 : 1))
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

@if($drafts->isNotEmpty())
<section class="card mb-3" aria-labelledby="saved-onboarding-drafts">
    <div class="card-header"><h2 id="saved-onboarding-drafts" class="h6 mb-0">Your saved onboarding drafts</h2></div>
    <div class="card-body">
        <p class="small text-muted">Drafts are encrypted and private to you in this organization. They expire 30 days after the last save.</p>
        <ul class="list-group list-group-flush">
            @foreach($drafts as $savedDraft)
                <li class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><strong>Customer draft</strong><span class="small text-muted d-block">Updated {{ $savedDraft->updated_at?->format('d M Y H:i') }} · Expires {{ $savedDraft->expires_at?->format('d M Y') }}</span></span>
                    <span class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('kyc.customers.create', ['draft' => $savedDraft->public_id]) }}">Resume</a>
                        <form method="POST" action="{{ route('kyc.customer-drafts.delete', $savedDraft->public_id) }}" onsubmit="return confirm('Delete this saved draft?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
@if($draft)<div class="alert alert-info py-2">Resuming your saved draft. It remains private to your account and expires {{ $draft->expires_at?->format('d M Y H:i') }}.</div>@endif

<div x-data="{step:@js($initialStep),maxStep:@js($initialStep),name:@js(old('legal_name', $draftData['legal_name'] ?? '')),givenName:@js(old('given_name', $draftData['given_name'] ?? '')),middleName:@js(old('middle_name', $draftData['middle_name'] ?? '')),familyName:@js(old('family_name', $draftData['family_name'] ?? '')),type:@js(old('customer_type', $draftData['customer_type'] ?? 'individual')),email:@js(old('email', $draftData['email'] ?? '')),tradingName:@js(old('trading_name', $draftData['trading_name'] ?? '')),dob:@js(old('date_of_birth', $draftData['date_of_birth'] ?? '')),incorporationDate:@js(old('incorporation_date', $draftData['incorporation_date'] ?? '')),nationality:@js(old('nationality', $draftData['nationality'] ?? '')),country:@js(old('country_of_incorporation', $draftData['country_of_incorporation'] ?? '')),next(){const section=document.getElementById('onboarding-step-'+this.step);const invalid=section?.querySelector(':invalid');if(invalid){invalid.reportValidity();return}this.step=Math.min(3,this.step+1);this.maxStep=Math.max(this.maxStep,this.step);window.scrollTo({top:0,behavior:'smooth'})},goTo(target){if(target<=this.maxStep)this.step=target},back(){this.step=Math.max(1,this.step-1);window.scrollTo({top:0,behavior:'smooth'})}}" class="onboarding-layout">
    <nav class="onboarding-steps" aria-label="Customer onboarding steps">
        <button type="button" class="onboarding-step" :class="step===1?'current':(step>1?'complete':'')" :aria-current="step===1?'step':null" @click="goTo(1)"><span>1</span><span><strong>Identity</strong><small>Customer details</small></span></button>
        <span class="onboarding-connector"></span>
        <button type="button" class="onboarding-step" :class="step===2?'current':(step>2?'complete':'')" :aria-current="step===2?'step':null" :disabled="maxStep<2" @click="goTo(2)"><span>2</span><span><strong>Contact and ID</strong><small>Contact information</small></span></button>
        <span class="onboarding-connector"></span>
        <button type="button" class="onboarding-step" :class="step===3?'current':''" :aria-current="step===3?'step':null" :disabled="maxStep<3" @click="goTo(3)"><span>3</span><span><strong>Review</strong><small>Confirm before saving</small></span></button>
    </nav>
    <form method="POST" action="{{ route('kyc.customers.store') }}" class="card onboarding-card" x-on:submit="if($event.submitter?.name!=='save_draft' && step!==3){$event.preventDefault();next()}">
        @csrf
        <input type="hidden" name="draft_id" value="{{ old('draft_id', $draft?->public_id ?? '') }}">
        <section id="onboarding-step-1" x-show="step===1" x-cloak aria-labelledby="onboarding-identity-title">
            <div class="onboarding-section-head"><span class="eyebrow">STEP 1 OF 3</span><h2 id="onboarding-identity-title">Customer identity</h2><p>Start with the customer's legal identity and jurisdiction.</p></div>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label fw-semibold" for="customer_type">Customer type</label><select class="form-select" id="customer_type" name="customer_type" x-model="type" required><option value="individual" @selected(old('customer_type', $draftData['customer_type'] ?? 'individual')==='individual')>Individual</option><option value="corporate" @selected(old('customer_type', $draftData['customer_type'] ?? '')==='corporate')>Corporate</option></select></div>
                <div class="col-md-8"><label class="form-label fw-semibold" for="legal_name">Legal name</label><input class="form-control" id="legal_name" name="legal_name" value="{{ old('legal_name', $draftData['legal_name'] ?? '') }}" x-model="name" maxlength="255" required autocomplete="off"></div>
                <div class="col-md-4" x-show="type==='individual'"><label class="form-label" for="given_name">Given name <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" id="given_name" name="given_name" value="{{ old('given_name', $draftData['given_name'] ?? '') }}" x-model="givenName" maxlength="255" autocomplete="off"></div>
                <div class="col-md-4" x-show="type==='individual'"><label class="form-label" for="middle_name">Middle name <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" id="middle_name" name="middle_name" value="{{ old('middle_name', $draftData['middle_name'] ?? '') }}" x-model="middleName" maxlength="255" autocomplete="off"></div>
                <div class="col-md-4" x-show="type==='individual'"><label class="form-label" for="family_name">Family name <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" id="family_name" name="family_name" value="{{ old('family_name', $draftData['family_name'] ?? '') }}" x-model="familyName" maxlength="255" autocomplete="off"></div>
                <div class="col-12 small text-muted" x-show="type==='individual'">Enter name parts only when they are known from reliable customer records. SmartMLRO does not split the legal name automatically; recorded parts can improve person matching with configured providers.</div>
                <div class="col-md-6"><label class="form-label" for="trading_name">Trading name <span class="text-muted fw-normal">(if applicable)</span></label><input class="form-control" id="trading_name" name="trading_name" value="{{ old('trading_name', $draftData['trading_name'] ?? '') }}" x-model="tradingName" maxlength="255"></div>
                <div class="col-md-3" x-show="type==='individual'"><label class="form-label" for="date_of_birth">Date of birth</label><input class="form-control" type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $draftData['date_of_birth'] ?? '') }}" x-model="dob"></div>
                <div class="col-md-3" x-show="type==='corporate'"><label class="form-label" for="incorporation_date">Incorporation date</label><input class="form-control" type="date" id="incorporation_date" name="incorporation_date" value="{{ old('incorporation_date', $draftData['incorporation_date'] ?? '') }}" x-model="incorporationDate"></div>
                <div class="col-md-6" x-show="type==='individual'"><label class="form-label" for="nationality">Nationality</label><input class="form-control" id="nationality" name="nationality" value="{{ old('nationality', $draftData['nationality'] ?? '') }}" x-model="nationality" maxlength="100"></div>
                <div class="col-md-6" x-show="type==='corporate'"><label class="form-label" for="country_of_incorporation">Country of incorporation</label><input class="form-control" id="country_of_incorporation" name="country_of_incorporation" value="{{ old('country_of_incorporation', $draftData['country_of_incorporation'] ?? '') }}" x-model="country" maxlength="100"></div>
            </div>
        </section>
        <section id="onboarding-step-2" x-show="step===2" x-cloak aria-labelledby="onboarding-contact-title">
            <div class="onboarding-section-head"><span class="eyebrow">STEP 2 OF 3</span><h2 id="onboarding-contact-title">Contact and identity document</h2><p>Add available contact and document reference details. Store document files in the private document area after saving.</p></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label fw-semibold" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email', $draftData['email'] ?? '') }}" x-model="email" maxlength="255" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label fw-semibold" for="phone">Phone number</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $draftData['phone'] ?? '') }}" maxlength="40" autocomplete="off"></div>
                <div class="col-md-4"><label class="form-label" for="id_document_type">Identity document type</label><select class="form-select" id="id_document_type" name="id_document_type"><option value="">Select a type</option>@foreach(['emirates_id'=>'Emirates ID','passport'=>'Passport','trade_license'=>'Trade licence','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected(old('id_document_type', $draftData['id_document_type'] ?? '')===$value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="form-label" for="id_number">Identity or registration number</label><input class="form-control" id="id_number" name="id_number" value="{{ old('id_number', $draftData['id_number'] ?? '') }}" maxlength="255" autocomplete="off"><div class="form-text">Stored encrypted and shown only to authorized roles.</div></div>
                <div class="col-md-3"><label class="form-label" for="id_expiry_date">Expiry date</label><input class="form-control" type="date" id="id_expiry_date" name="id_expiry_date" value="{{ old('id_expiry_date', $draftData['id_expiry_date'] ?? '') }}"></div>
            </div>
        </section>
        <section id="onboarding-step-3" x-show="step===3" x-cloak aria-labelledby="onboarding-review-title">
            <div class="onboarding-section-head"><span class="eyebrow">STEP 3 OF 3</span><h2 id="onboarding-review-title">Review and save</h2><p>Confirm the profile before creating the organization-scoped customer record.</p></div>
            <div class="onboarding-review-grid"><div><span>Customer type</span><strong x-text="type==='individual'?'Individual':'Corporate'"></strong></div><div><span>Legal name</span><strong x-text="name || 'Add a legal name in step 1'"></strong></div><template x-if="type==='individual'"><div><span>Name parts</span><strong x-text="[givenName,middleName,familyName].filter(Boolean).join(' ') || 'Not provided separately'"></strong></div></template><div><span>Trading name</span><strong x-text="tradingName || 'Not provided'"></strong></div><div><span>Email</span><strong x-text="email || 'Not provided'"></strong></div><template x-if="type==='individual'"><div><span>Date of birth</span><strong x-text="dob || 'Not provided'"></strong></div></template><template x-if="type==='corporate'"><div><span>Incorporation date</span><strong x-text="incorporationDate || 'Not provided'"></strong></div></template><template x-if="type==='individual'"><div><span>Nationality</span><strong x-text="nationality || 'Not provided'"></strong></div></template><template x-if="type==='corporate'"><div><span>Country of incorporation</span><strong x-text="country || 'Not provided'"></strong></div></template><div><span>Reference</span><strong>Assigned automatically after save</strong></div><div><span>Identity number</span><strong>Hidden in review for privacy</strong></div></div>
            <div class="mt-3"><label class="form-label" for="notes">Internal onboarding notes <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $draftData['notes'] ?? '') }}</textarea><div class="form-text">Avoid copying sensitive document contents into notes.</div></div>
        </section>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-light border" x-show="step>1" x-cloak @click="back()">Back</button><span x-show="step===1"></span>
            <div class="d-flex flex-wrap gap-2"><button type="submit" name="save_draft" value="1" formaction="{{ route('kyc.customer-drafts.save') }}" formmethod="POST" formnovalidate class="btn btn-outline-primary">Save draft</button><a class="btn btn-light border" href="{{ route('kyc.customers.index') }}">Cancel</a><button type="button" class="btn btn-primary" x-show="step<3" @click="next()">Continue</button><button type="submit" class="btn btn-primary" x-show="step===3" x-cloak>Create customer record</button></div>
        </div>
    </form>
</div>
@endsection
