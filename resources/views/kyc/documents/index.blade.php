@extends('layouts.app')

@section('title', 'KYC documents | SmartMLRO')

@section('content')
<div>
    <div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div><div class="eyebrow">CUSTOMER DUE DILIGENCE · {{ strtoupper($customer->customer_reference) }}</div>
            <h1>{{ $archived ? 'Archived KYC documents' : 'KYC documents' }}</h1>
            <p class="text-muted mb-0">{{ $customer->legal_name }} · Private organization evidence</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kyc.customers.documents.index', ['customer' => $customer->id, 'archived' => !$archived]) }}" class="btn btn-outline-primary">
                {{ $archived ? 'Active documents' : 'Archived documents' }}
            </a>
            <a href="{{ route('kyc.customers.show', $customer->id) }}" class="btn btn-light border">Back to customer</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($canManage && !$archived)
    @include('kyc.documents._upload-form', ['customer' => $customer])
    @endif

    <div class="card">
        <div class="card-header">{{ $archived ? 'Archived Documents' : 'Active Documents' }}</div>
        <div class="card-body">
            @if($documents->isEmpty())
                <div class="empty-state"><x-illustration name="document" size="96"/><span>{{ $archived ? 'There are no archived documents for this customer.' : 'No KYC evidence has been uploaded for this customer.' }}</span></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Storage protection</th>
                                <th>Uploaded</th>
                                <th>Review history</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($documents as $document)
                                <tr>
                                    <td>{{ $document->original_filename }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $document->document_category)) }}</td>
                                    <td>{{ ucfirst($document->verification_status) }}</td>
                                    <td>@if((int) $document->encryption_version === 1)<span class="badge bg-success">Encrypted at rest</span>@else<span class="badge bg-warning text-dark">Legacy private file</span><div class="small text-muted">Run the legacy encryption command after confirming the application key is backed up.</div>@endif</td>
                                    <td>{{ $document->created_at->format('d M Y') }}</td>
                                    <td>
                                        <details>
                                            <summary>{{ ($auditLogs->get($document->id) ?? collect())->count() }} events</summary>
                                            <ul class="small mb-0 mt-2">
                                                @foreach($auditLogs->get($document->id, collect()) as $event)
                                                    <li>
                                                        {{ ucfirst($event->action) }} by {{ $event->user?->name ?? 'Former user' }}
                                                        · {{ $event->created_at?->format('d M Y H:i') }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    </td>
                                    <td>
                                        @unless($archived)
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="{{ route('kyc.documents.download', $document->id) }}">
                                                Download
                                            </a>
                                        @endunless

                                        @if($canManage && !$archived && $document->verification_status === 'pending')
                                            <form method="POST"
                                                  action="{{ route('kyc.documents.verify', $document->id) }}"
                                                  class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="verification_status" value="verified">
                                                <input type="text" name="verification_notes"
                                                       class="form-control form-control-sm mb-1"
                                                       placeholder="Verification note (optional)">
                                                <button class="btn btn-sm btn-success" type="submit">
                                                    Mark Verified
                                                </button>
                                            </form>

                                            <form method="POST"
                                                  action="{{ route('kyc.documents.verify', $document->id) }}"
                                                  class="mt-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="verification_status" value="rejected">
                                                <input type="text" name="verification_notes"
                                                       class="form-control form-control-sm mb-1"
                                                       placeholder="Reason for rejection" required>
                                                <button class="btn btn-sm btn-outline-danger" type="submit">
                                                    Reject
                                                </button>
                                            </form>
                                        @elseif(!$archived)
                                            <small class="d-block text-muted mt-1">
                                                {{ $document->verification_notes }}
                                            </small>
                                        @endif

                                        @if($canManage && !$archived)
                                            <form method="POST" action="{{ route('kyc.documents.archive', $document->id) }}" class="mt-2" onsubmit="return confirm('Archive this document? Its file and audit history will be retained.');">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" type="submit">Archive</button>
                                            </form>
                                        @elseif($canManage && $archived)
                                            <form method="POST" action="{{ route('kyc.documents.restore', $document->id) }}" class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-outline-primary" type="submit">Restore</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
