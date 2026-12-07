@extends('layouts.app')

@section('title', 'Import customers | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE</div><h1>Import customers</h1><p class="text-muted mb-0">Upload a CSV or Excel workbook, map its columns, then review every row before creating records.</p></div>
    <a class="btn btn-light border" href="{{ route('kyc.customers.index') }}">Back to customers</a>
</div>
@if($errors->any())<div class="alert alert-danger d-flex align-items-start gap-2" role="alert"><x-icon name="error" size="18"/><span>{{ $errors->first() }}</span></div>@endif
<section class="management-section mb-3">
    <div class="section-heading"><div><div class="eyebrow">STEP 1</div><h2>Prepare your file</h2></div></div>
    <p class="small text-muted">Accepted: CSV or XLSX, up to 5 MB and 2,000 customer rows. The first worksheet is read from Excel files. Identity numbers are encrypted when saved. Existing records are never overwritten.</p>
    <p class="small text-muted">For individual screening, you may map separate Given name, Middle name, and Family name columns when those parts are known. They are optional; SmartMLRO will not guess name parts from the legal name.</p>
    @if(config('queue.default') !== 'sync')<p class="small text-muted">Imports with {{ number_format((int)config('customer_imports.async_threshold', 500)) }} or more rows are queued after confirmation. @if(config('queue.default') === 'database')The Laravel scheduler must run every minute to process the database queue.@elseA worker must be running for the configured {{ config('queue.default') }} queue connection.@endif</p>@endif
    <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-2" href="{{ route('kyc.customers.import-template') }}"><x-icon name="download" size="16"/>Download CSV template</a>
</section>
<section class="management-section">
    <div class="section-heading"><div><div class="eyebrow">STEP 2</div><h2>Upload a file</h2></div><a class="small" href="{{ route('kyc.customers.imports.index') }}">View import history</a></div>
    <form method="POST" action="{{ route('kyc.customers.imports.upload') }}" enctype="multipart/form-data">
        @csrf
        <label class="form-label fw-semibold" for="customer-file">Customer file</label>
        <input class="form-control" type="file" id="customer-file" name="customer_file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
        <div class="form-text">The source file is encrypted in private storage and removed after import, cancellation, or expiry.</div>
        <button class="btn btn-primary mt-3 d-inline-flex align-items-center gap-2"><x-icon name="upload" size="16"/>Upload and map columns</button>
    </form>
</section>
@endsection
