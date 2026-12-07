
$ErrorActionPreference = "Stop"

$Project = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$ControllerDir = Join-Path $Project "app\Http\Controllers"
$ViewDir = Join-Path $Project "resources\views\kyc\documents"
$RoutesFile = Join-Path $Project "routes\web.php"
$PermissionFile = Join-Path $Project "app\Services\OrganizationPermissionService.php"

foreach ($Path in @($ControllerDir, (Split-Path $ViewDir -Parent), (Split-Path $RoutesFile -Parent))) {
    if (-not (Test-Path $Path)) {
        throw "Required path not found: $Path"
    }
}

$ControllerFile = Join-Path $ControllerDir "KycCustomerDocumentController.php"
$ViewFile = Join-Path $ViewDir "index.blade.php"

if ((Test-Path $ControllerFile) -or (Test-Path $ViewFile)) {
    throw "Step 15B files already exist. No files overwritten."
}

$Controller = @'
<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\KycCustomerDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KycCustomerDocumentController extends Controller
{
    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function customer(int $id, int $organizationId): KycCustomer
    {
        return KycCustomer::where('organization_id', $organizationId)
            ->findOrFail($id);
    }

    public function index(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);

        $documents = KycCustomerDocument::where('organization_id', $organizationId)
            ->where('kyc_customer_id', $customer->id)
            ->latest()
            ->get();

        return view('kyc.documents.index', compact('customer', 'documents'));
    }

    public function store(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);

        $validated = $request->validate([
            'document_category' => [
                'required',
                'in:passport,national_id,trade_license,proof_of_address,ubo_document,source_of_funds,other',
            ],
            'document' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $file = $request->file('document');
        $storedFilename = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
        $directory = 'kyc/' . $organizationId . '/' . $customer->id;

        $path = Storage::disk('local')->putFileAs(
            $directory,
            $file,
            $storedFilename
        );

        if (!$path) {
            return back()->withErrors([
                'document' => 'The document could not be stored. Please try again.',
            ]);
        }

        try {
            KycCustomerDocument::create([
                'organization_id' => $organizationId,
                'kyc_customer_id' => $customer->id,
                'uploaded_by' => $request->user()->id,
                'document_category' => $validated['document_category'],
                'original_filename' => Str::limit(
                    basename($file->getClientOriginalName()),
                    250,
                    ''
                ),
                'stored_filename' => $storedFilename,
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'sha256_checksum' => hash_file('sha256', $file->getRealPath()),
                'verification_status' => 'pending',
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Document uploaded successfully.');
    }

    public function download(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);

        $document = KycCustomerDocument::where('organization_id', $organizationId)
            ->findOrFail($document);

        abort_unless(
            Storage::disk('local')->exists($document->storage_path),
            404
        );

        return Storage::disk('local')->download(
            $document->storage_path,
            $document->original_filename
        );
    }

    public function verify(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'verification_status' => 'required|in:verified,rejected',
            'verification_notes' => 'nullable|string|max:5000',
        ]);

        $document = KycCustomerDocument::where('organization_id', $organizationId)
            ->findOrFail($document);

        $document->update([
            'verification_status' => $validated['verification_status'],
            'verification_notes' => $validated['verification_notes'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Document verification status updated.');
    }
}
'@

$View = @'
@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>KYC Documents</h3>
            <p class="text-muted mb-0">{{ $customer->legal_name }} — {{ $customer->customer_reference }}</p>
        </div>
        <a href="{{ route('kyc.customers.show', $customer->id) }}" class="btn btn-outline-secondary">Back to Customer</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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

    <div class="card mb-4">
        <div class="card-header">Upload Document</div>
        <div class="card-body">
            <form method="POST"
                  action="{{ route('kyc.customers.documents.store', $customer->id) }}"
                  enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Document Category</label>
                    <select name="document_category" class="form-select" required>
                        <option value="">Select category</option>
                        <option value="passport">Passport</option>
                        <option value="national_id">National ID</option>
                        <option value="trade_license">Trade License</option>
                        <option value="proof_of_address">Proof of Address</option>
                        <option value="ubo_document">UBO Document</option>
                        <option value="source_of_funds">Source of Funds</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select File</label>
                    <input type="file" name="document" class="form-control"
                           accept=".pdf,.jpg,.jpeg,.png" required>
                    <small class="text-muted">PDF, JPG or PNG. Maximum 10 MB.</small>
                </div>

                <button type="submit" class="btn btn-primary">Upload Document</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Uploaded Documents</div>
        <div class="card-body">
            @if($documents->isEmpty())
                <p class="text-muted mb-0">No documents uploaded yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Uploaded</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($documents as $document)
                                <tr>
                                    <td>{{ $document->original_filename }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $document->document_category)) }}</td>
                                    <td>{{ ucfirst($document->verification_status) }}</td>
                                    <td>{{ $document->created_at->format('d M Y') }}</td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="{{ route('kyc.documents.download', $document->id) }}">
                                            Download
                                        </a>

                                        @if($document->verification_status === 'pending')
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
                                        @else
                                            <small class="d-block text-muted mt-1">
                                                {{ $document->verification_notes }}
                                            </small>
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
'@

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

[System.IO.File]::WriteAllText($ControllerFile, $Controller, $Utf8NoBom)

if (-not (Test-Path $ViewDir)) {
    New-Item -ItemType Directory -Path $ViewDir -Force | Out-Null
}
[System.IO.File]::WriteAllText($ViewFile, $View, $Utf8NoBom)

$Permissions = [System.IO.File]::ReadAllText($PermissionFile)

if (-not $Permissions.Contains("'customers.documents.view'")) {
    $Anchor = @"
        'customers.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
"@
    $Replacement = $Anchor + @"
        'customers.documents.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.documents.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
"@
    if (-not $Permissions.Contains($Anchor)) {
        throw "Customer view permission anchor not found. Controller and view were created; permissions/routes were not updated."
    }
    $Permissions = $Permissions.Replace($Anchor, $Replacement)
    [System.IO.File]::WriteAllText($PermissionFile, $Permissions, $Utf8NoBom)
}

$Routes = [System.IO.File]::ReadAllText($RoutesFile)

if ($Routes.Contains("kyc.customers.documents.index")) {
    throw "Document routes already exist. Inspect routes/web.php before continuing."
}

$RouteBlock = @'

// KYC customer document management
Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureOrganizationAccess::class,
])->group(function () {
    Route::get('/kyc/customers/{customer}/documents', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'index'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.view')
      ->name('kyc.customers.documents.index');

    Route::get('/kyc/documents/{document}/download', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'download'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.view')
      ->name('kyc.documents.download');

    Route::post('/kyc/customers/{customer}/documents', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'store'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.customers.documents.store');

    Route::patch('/kyc/documents/{document}/verify', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'verify'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.documents.verify');
});
'@

$Routes += $RouteBlock
[System.IO.File]::WriteAllText($RoutesFile, $Routes, $Utf8NoBom)

Push-Location $Project
try {
    cmd.exe /d /c "php artisan optimize:clear 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Laravel cache clear failed."
    }

    cmd.exe /d /c "php artisan route:list --name=kyc.documents 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Route validation failed. Share the error output."
    }

    Write-Host "Step 15B completed." -ForegroundColor Green
}
finally {
    Pop-Location
}
