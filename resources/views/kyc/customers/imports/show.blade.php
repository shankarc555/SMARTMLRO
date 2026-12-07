@extends('layouts.app')

@section('title', 'Review customer import | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER IMPORT · REVIEW</div><h1>{{ $record->status === 'completed' ? 'Import results' : (in_array($record->status, ['queued','processing'], true) ? 'Import processing' : ($record->status === 'failed' ? 'Import needs attention' : 'Review import')) }}</h1><p class="text-muted mb-0">Import #{{ $record->id }} · {{ strtoupper($record->file_type) }} · Uploaded {{ $record->created_at->format('d M Y, H:i') }}</p></div>
    <a class="btn btn-light border" href="{{ route('kyc.customers.imports.index') }}">Import history</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

@if(in_array($record->status, ['queued','processing'], true))
    @php($progressTotal = (int) ($progress['total'] ?? $record->total_rows))
    @php($progressDone = min($progressTotal, (int) ($progress['processed'] ?? 0)))
    @php($progressPercent = $progressTotal > 0 ? (int) floor($progressDone * 100 / $progressTotal) : 0)
    <meta http-equiv="refresh" content="5">
    <section class="management-section mb-3" role="status"><div class="section-heading"><div><div class="eyebrow">{{ $record->status === 'queued' ? 'WAITING FOR A WORKER' : 'BACKGROUND PROCESSING' }}</div><h2>{{ $record->status === 'queued' ? 'Import queued' : 'Import in progress' }}</h2></div><span class="status-chip status-in_review">{{ ucfirst($record->status) }}</span></div><p class="small text-muted">@if($record->status === 'queued')The validated import is waiting in the application queue. It will be processed when a worker is available.@elseCustomer records are being created in one database transaction. Progress counts show rows handled, but no customer rows become visible until the transaction commits.@endif</p>
    @if($record->status === 'processing' && $progressTotal > 0)<div class="d-flex justify-content-between small mb-1"><span>Rows processed</span><span>{{ number_format($progressDone) }} of {{ number_format($progressTotal) }}</span></div><div class="progress" role="progressbar" aria-label="Import progress" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $progressPercent }}%"></div></div>@else<div class="small text-muted mb-0">{{ number_format($record->total_rows) }} rows queued</div>@endif</section>
@elseif($record->status === 'failed')
    <section class="management-section mb-3"><div class="section-heading"><div><div class="eyebrow">PROCESSING STOPPED</div><h2>Import was not completed</h2></div><span class="status-chip status-rejected">Failed</span></div><p class="small text-muted">{{ $record->processing_error ?: 'The import did not complete. No partial customer rows were committed.' }}</p><p class="small text-muted mb-3">You can retry the background job or review the mapping again. The encrypted source is retained for up to seven days.</p><div class="d-flex flex-wrap gap-2"><form method="POST" action="{{ route('kyc.customers.imports.retry', $record->id) }}">@csrf<button class="btn btn-primary">Retry import</button></form><a class="btn btn-light border" href="{{ route('kyc.customers.imports.map', $record->id) }}">Review mapping</a></div></section>
@endif

@if(!in_array($record->status, ['queued','processing'], true))
<div class="row g-2 mb-3">
    <div class="col-sm-4"><div class="metric-card"><span>Total rows</span><strong>{{ number_format($record->total_rows) }}</strong><small>Non-empty rows in the source</small></div></div>
    <div class="col-sm-4"><div class="metric-card"><span>{{ in_array($record->status, ['completed','failed'], true) ? 'Created' : 'Ready to create' }}</span><strong>{{ $record->status === 'completed' ? number_format($record->imported_rows) : ($record->status === 'failed' ? '0' : number_format(max(0,$record->total_rows-$record->failed_rows))) }}</strong><small>{{ $record->status === 'failed' ? 'No rows were committed' : 'Rows passing validation' }}</small></div></div>
    <div class="col-sm-4"><div class="metric-card"><span>{{ $record->status === 'completed' ? 'Skipped' : 'Invalid rows' }}</span><strong>{{ number_format($record->failed_rows) }}</strong><small>Never overwrite existing records</small></div></div>
</div>
@endif

@if($record->status === 'ready')
    <section class="management-section p-0 overflow-hidden mb-3">
        <div class="p-3 border-bottom"><h2 class="h6 mb-1">Mapped preview</h2><p class="small text-muted mb-0">First eight rows, with identity and contact details withheld from the preview.</p></div>
        <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th class="ps-3">Source row</th><th>Legal name</th><th>Type</th><th>Customer reference</th></tr></thead><tbody>@foreach($preview as $row)<tr><td class="ps-3">{{ $row['line'] }}</td><td>{{ $row['legal_name'] ?: '—' }}</td><td>{{ ucfirst($row['customer_type'] ?? '') ?: '—' }}</td><td>{{ $row['customer_reference'] ?: 'Generated on import' }}</td></tr>@endforeach</tbody></table></div>
    </section>
    <section class="management-section mb-3">
        <div class="section-heading"><div><div class="eyebrow">FINAL REVIEW</div><h2>Confirm customer creation</h2></div></div>
        <p class="small text-muted">Only valid rows will create new pending KYC records. Invalid rows will be skipped. Existing references are reported as duplicates; no existing record is updated. Identity numbers are encrypted by the customer model.</p>
        @if($record->total_rows >= max(1, (int)config('customer_imports.async_threshold', 500)) && config('queue.default') !== 'sync')<div class="alert alert-info small">After confirmation, this import will be queued for background processing. @if(config('queue.default') === 'database')A Laravel scheduler must run every minute for the database worker to process it.@elseA worker must be running for the configured {{ config('queue.default') }} queue connection.@endif</div>@endif
        @if($record->failed_rows > 0)<a class="btn btn-outline-primary btn-sm mb-3" href="{{ route('kyc.customers.imports.errors', $record->id) }}">Download row error report</a>@endif
        @if($record->total_rows > $record->failed_rows)
            <form method="POST" action="{{ route('kyc.customers.imports.confirm', $record->id) }}" class="import-confirm-form">@csrf<label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm" value="1" required><span class="form-check-label">I reviewed the mapping and row summary. Create the valid customer records and skip invalid rows.</span></label><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">Confirm and import</button><a class="btn btn-light border" href="{{ route('kyc.customers.imports.map', $record->id) }}">Change mapping</a></div></form>
        @else
            <div class="alert alert-warning">No rows are ready to import. Review the issues below or correct the source file and upload it again.</div>
            <a class="btn btn-light border btn-sm" href="{{ route('kyc.customers.imports.map', $record->id) }}">Change column mapping</a>
        @endif
    </section>
    <section class="management-section mb-3">
        <div class="section-heading"><div><div class="eyebrow">VALIDATION</div><h2>Rows requiring correction</h2></div></div>
        @if($record->row_errors)
            <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Row</th><th>Issue</th></tr></thead><tbody>@foreach(array_slice($record->row_errors,0,50) as $error)<tr><td>{{ $error['line'] }}</td><td>{{ implode(' ', $error['messages'] ?? []) }}</td></tr>@endforeach</tbody></table></div>
            @if(count($record->row_errors)>50)<p class="small text-muted mt-2 mb-0">Showing the first 50 errors. Download the complete error report.</p>@endif
        @else<div class="empty-state">All rows passed the current validation checks.</div>@endif
    </section>
    @if($record->failed_rows > 0)
        <section class="management-section mb-3">
            <div class="section-heading"><div><div class="eyebrow">CORRECT AND REIMPORT</div><h2>Fix only the skipped rows</h2></div></div>
            @if($canDownloadCorrection)
                <p class="small text-muted">Download a CSV containing only rows that failed validation. Correct those rows and upload this smaller file as a new import. Valid rows from this import are not included, so rows created without references will not be created a second time. The downloaded file contains original customer details; store and remove it as sensitive data.</p>
                <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('kyc.customers.imports.correction-file', $record->id) }}">Download failed rows only</a><a class="btn btn-light border btn-sm" href="{{ route('kyc.customers.imports.create') }}">Upload corrected rows</a></div>
            @else
                <p class="small text-muted mb-0">The encrypted source is available to its uploader or a role authorized to view customer identity details. Otherwise, use the row error report with the original file.</p>
            @endif
        </section>
    @endif
@elseif($record->status === 'completed')
    <section class="management-section mb-3"><div class="section-heading"><div><div class="eyebrow">COMPLETED</div><h2>Import finished</h2></div><span class="status-chip status-approved">Completed</span></div><p class="text-muted small mb-0">Created customer records begin with pending KYC and risk statuses.@if($record->failed_rows===0) The encrypted source file has been removed.@else The encrypted source is retained for up to seven days to prepare a failed-rows-only correction file.@endif</p>@if($record->failed_rows>0)<a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('kyc.customers.imports.errors',$record->id) }}">Download row error report</a>@endif</section>
    @if($record->failed_rows > 0)
        <section class="management-section mb-3">
            <div class="section-heading"><div><div class="eyebrow">CORRECT AND REIMPORT</div><h2>Fix only the skipped rows</h2></div></div>
            @if($canDownloadCorrection)
                <p class="small text-muted">Download a CSV containing only rows that failed validation. Correct those rows and upload this smaller file as a new import. Rows created in the completed import are excluded. The downloaded file contains original customer details; store and remove it as sensitive data.</p>
                <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('kyc.customers.imports.correction-file', $record->id) }}">Download failed rows only</a><a class="btn btn-light border btn-sm" href="{{ route('kyc.customers.imports.create') }}">Upload corrected rows</a></div>
            @elseif($record->storage_path)
                <p class="small text-muted mb-0">The correction file is available to its uploader or a role authorized to view customer identity details.</p>
            @else
                <p class="small text-muted mb-0">The encrypted source has expired. Use the row error report with the original workbook to prepare a new import.</p>
            @endif
        </section>
    @endif
@elseif(!in_array($record->status,['queued','processing','failed'],true))
    <div class="alert alert-secondary">This import is {{ ucfirst($record->status) }} and cannot be confirmed.</div>
@endif

@if(in_array($record->status,['staged','ready','queued'],true))
    <form method="POST" action="{{ route('kyc.customers.imports.cancel',$record->id) }}" class="mt-3" onsubmit="return confirm('Cancel this import and remove its encrypted source file?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary">Cancel and remove staged file</button></form>
@endif
@endsection
