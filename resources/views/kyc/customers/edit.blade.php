@extends('layouts.app')

@section('title', 'Edit KYC Customer | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">CUSTOMER DUE DILIGENCE · {{ strtoupper($customer->customer_reference) }}</div><h1>Edit customer profile</h1><p class="text-muted mb-0">Update the organization-scoped record for {{ $organization->name }}.</p></div><a class="btn btn-light border" href="{{ route('kyc.customers.show', $customer->id) }}">Back to customer</a></div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('kyc.customers.update', $customer->id) }}">@csrf @method('PATCH')
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="customer_type">Customer type</label><select class="form-select" id="customer_type" name="customer_type" required><option value="individual" @selected(old('customer_type', $customer->customer_type)==='individual')>Individual</option><option value="corporate" @selected(old('customer_type', $customer->customer_type)==='corporate')>Corporate</option></select></div>
            <div class="col-md-8"><label class="form-label" for="legal_name">Legal name</label><input class="form-control" id="legal_name" name="legal_name" value="{{ old('legal_name', $customer->legal_name) }}" maxlength="255" required></div>
            <div class="col-md-4"><label class="form-label" for="given_name">Given name (individual, optional)</label><input class="form-control" id="given_name" name="given_name" value="{{ old('given_name', $customer->given_name) }}" maxlength="255"></div>
            <div class="col-md-4"><label class="form-label" for="middle_name">Middle name (individual, optional)</label><input class="form-control" id="middle_name" name="middle_name" value="{{ old('middle_name', $customer->middle_name) }}" maxlength="255"></div>
            <div class="col-md-4"><label class="form-label" for="family_name">Family name (individual, optional)</label><input class="form-control" id="family_name" name="family_name" value="{{ old('family_name', $customer->family_name) }}" maxlength="255"></div>
            <div class="col-md-6"><label class="form-label" for="trading_name">Trading name</label><input class="form-control" id="trading_name" name="trading_name" value="{{ old('trading_name', $customer->trading_name) }}" maxlength="255"></div>
            <div class="col-md-3"><label class="form-label" for="date_of_birth">Date of birth (individual)</label><input class="form-control" type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d')) }}"></div>
            <div class="col-md-3"><label class="form-label" for="incorporation_date">Incorporation date (corporate)</label><input class="form-control" type="date" id="incorporation_date" name="incorporation_date" value="{{ old('incorporation_date', $customer->incorporation_date?->format('Y-m-d')) }}"></div>
            <div class="col-md-6"><label class="form-label" for="nationality">Nationality (individual)</label><input class="form-control" id="nationality" name="nationality" value="{{ old('nationality', $customer->nationality) }}" maxlength="100"></div>
            <div class="col-md-6"><label class="form-label" for="country_of_incorporation">Country of incorporation (corporate)</label><input class="form-control" id="country_of_incorporation" name="country_of_incorporation" value="{{ old('country_of_incorporation', $customer->country_of_incorporation) }}" maxlength="100"></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email', $customer->email) }}" maxlength="255"></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="40"></div>
            <div class="col-md-4"><label class="form-label" for="id_document_type">Identity document type</label><select class="form-select" id="id_document_type" name="id_document_type"><option value="">Select document type</option>@foreach(['emirates_id'=>'Emirates ID','passport'=>'Passport','trade_license'=>'Trade licence','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected(old('id_document_type', $customer->id_document_type)===$value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label" for="id_number">Identity / registration number</label><input class="form-control" id="id_number" name="id_number" value="{{ old('id_number', $customer->id_number) }}" maxlength="255" autocomplete="off"></div>
            <div class="col-md-3"><label class="form-label" for="id_expiry_date">Document expiry date</label><input class="form-control" type="date" id="id_expiry_date" name="id_expiry_date" value="{{ old('id_expiry_date', $customer->id_expiry_date?->format('Y-m-d')) }}"></div>
            <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $customer->notes) }}</textarea></div>
        </div>
        <p class="small text-muted mt-3">Changing customer profile details reopens a started or final KYC review as pending. Risk ratings, ownership reviews, screening decisions, and document review decisions are kept.</p>
        <div class="d-flex gap-2 mt-3"><button class="btn btn-primary">Save profile</button><a class="btn btn-outline-secondary" href="{{ route('kyc.customers.show', $customer->id) }}">Cancel</a></div>
    </form>
</div></div>
@endsection
