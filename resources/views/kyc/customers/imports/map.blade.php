@extends('layouts.app')

@section('title', 'Map import columns | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER IMPORT · STEP 2</div><h1>Map your columns</h1><p class="text-muted mb-0">{{ number_format($import->total_rows) }} rows detected. Confirm which file columns contain customer fields.</p></div>
    <a class="btn btn-light border" href="{{ route('kyc.customers.imports.index') }}">Import history</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="management-section mb-3">
    <div class="section-heading"><div><div class="eyebrow">COLUMN MAPPING</div><h2>Match file columns to customer fields</h2></div></div>
    <p class="small text-muted">Legal name and customer type are required. Fields left unmapped remain blank. Customer references are preserved when supplied; blank references are generated.</p>
    <form method="POST" action="{{ route('kyc.customers.imports.map.save', $import->id) }}">
        @csrf
        <div class="row g-2">
            @foreach($fields as $field => $label)
                <div class="col-sm-6 col-lg-4"><label class="form-label small fw-semibold" for="map-{{ $field }}">{{ $label }} @if(in_array($field,['customer_type','legal_name'],true))<span class="text-danger">*</span>@endif</label><select class="form-select" id="map-{{ $field }}" name="column_mapping[{{ $field }}]"><option value="">Do not import</option>@foreach($headers as $header)<option value="{{ $header }}" @selected(($mapping[$field] ?? '')===$header)>{{ $header }}</option>@endforeach</select></div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3"><button class="btn btn-primary">Validate rows</button><a class="btn btn-light border" href="{{ route('kyc.customers.imports.create') }}">Start over</a></div>
    </form>
</section>

<section class="management-section p-0 overflow-hidden">
    <div class="p-3 border-bottom"><h2 class="h6 mb-1">Safe preview</h2><p class="small text-muted mb-0">Names and references only. Identity numbers and contact details are not shown in this preview.</p></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th class="ps-3">Source row</th><th>Legal name</th><th>Type</th><th>Customer reference</th></tr></thead><tbody>
        @foreach($sample as $row)<tr><td class="ps-3">{{ $row['line'] }}</td><td>{{ $row['values'][$mapping['legal_name'] ?? ''] ?? '—' }}</td><td>{{ $row['values'][$mapping['customer_type'] ?? ''] ?? '—' }}</td><td>{{ $row['values'][$mapping['customer_reference'] ?? ''] ?? 'Generated on import' }}</td></tr>@endforeach
    </tbody></table></div>
</section>
@endsection
