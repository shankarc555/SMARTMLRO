@extends('layouts.app')

@section('title', 'Open investigation | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3"><div><div class="eyebrow">SCREENING AND INVESTIGATIONS · {{ strtoupper($customer->customer_reference) }}</div><h1>Open investigation case</h1><p class="text-muted mb-0">{{ $customer->legal_name }} · A case will be scoped to the active organization.</p></div><a class="btn btn-light border" href="{{ route('kyc.customers.show', $customer->id) }}">Back to customer</a></div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('cases.store-for-customer', $customer->id) }}">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="case_type">Investigation type</label><select class="form-select" id="case_type" name="case_type" required>@foreach(['customer_due_diligence'=>'Customer due diligence','source_of_funds'=>'Source of funds / wealth','transaction_alert'=>'Transaction alert','adverse_media'=>'Adverse media','ownership_review'=>'Ownership review','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected(old('case_type')===$value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority" required>@foreach(['low','standard','high','urgent'] as $priority)<option value="{{ $priority }}" @selected(old('priority','standard')===$priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label" for="title">Case title</label><input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required></div>
            <div class="col-12"><label class="form-label" for="opening_note">Reason for opening and initial investigation note</label><textarea class="form-control" id="opening_note" name="opening_note" rows="5" maxlength="10000" required>{{ old('opening_note') }}</textarea><div class="form-text">Record the concern or referral and any secure evidence references. The MLRO will make the final decision.</div></div>
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Open case</button><a class="btn btn-outline-secondary" href="{{ route('kyc.customers.show', $customer->id) }}">Cancel</a></div>
    </form>
</div></div>
@endsection
