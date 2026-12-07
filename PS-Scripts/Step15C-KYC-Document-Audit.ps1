
$ErrorActionPreference = "Stop"

$Project = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

$ControllerFile = Join-Path $Project "app\Http\Controllers\KycCustomerDocumentController.php"
$CustomerView = Join-Path $Project "resources\views\kyc\customers\show.blade.php"
$ModelDir = Join-Path $Project "app\Models"
$MigrationDir = Join-Path $Project "database\migrations"

$MigrationFile = Join-Path $MigrationDir "2026_12_05_000002_create_kyc_document_audit_logs_table.php"
$AuditModelFile = Join-Path $ModelDir "KycDocumentAuditLog.php"

foreach ($File in @($ControllerFile, $CustomerView)) {
    if (-not (Test-Path $File)) {
        throw "Required file not found: $File"
    }
}

if ((Test-Path $MigrationFile) -or (Test-Path $AuditModelFile)) {
    throw "Step 15C files already exist. No changes made."
}

$Controller = [System.IO.File]::ReadAllText($ControllerFile)
$View = [System.IO.File]::ReadAllText($CustomerView)

# Validate all expected insertion points before modifying files.
$Anchors = @(
    "use App\Models\KycCustomerDocument;",
    "'verification_status' => 'pending',",
    "return Storage::disk('local')->download(",
    "$document->update(["
)

foreach ($Anchor in $Anchors) {
    if (-not $Controller.Contains($Anchor)) {
        throw "Controller insertion point not found: $Anchor"
    }
}

if (-not $View.Contains("@endsection")) {
    throw "Customer view does not contain @endsection."
}

if ($Controller.Contains("KycDocumentAuditLog")) {
    throw "Audit logging already appears in the controller. No changes made."
}

$Migration = @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_document_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('document_id')
                ->constrained('kyc_customer_documents')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action', 40);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'document_id', 'created_at'],
                'kyc_doc_audit_org_doc_idx'
            );

            $table->index(
                ['organization_id', 'action'],
                'kyc_doc_audit_org_action_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_document_audit_logs');
    }
};
'@

$AuditModel = @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycDocumentAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'document_id',
        'user_id',
        'action',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(KycCustomerDocument::class, 'document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
'@

# Add audit model import.
$Controller = $Controller.Replace(
    "use App\Models\KycCustomerDocument;",
    "use App\Models\KycCustomerDocument;`r`nuse App\Models\KycDocumentAuditLog;"
)

# Capture the newly created document.
$Controller = $Controller.Replace(
    "KycCustomerDocument::create([",
    "`$document = KycCustomerDocument::create(["
)

# Record upload.
$UploadAnchor = @"
                'verification_status' => 'pending',
            ]);
"@

$UploadReplacement = @"
                'verification_status' => 'pending',
            ]);

            KycDocumentAuditLog::create([
                'organization_id' => `$organizationId,
                'document_id' => `$document->id,
                'user_id' => `$request->user()->id,
                'action' => 'uploaded',
                'metadata' => [
                    'category' => `$document->document_category,
                    'filename' => `$document->original_filename,
                    'sha256' => `$document->sha256_checksum,
                ],
                'ip_address' => `$request->ip(),
                'user_agent' => `$request->userAgent(),
            ]);
"@

if (-not $Controller.Contains($UploadAnchor)) {
    throw "Upload audit insertion point not found."
}
$Controller = $Controller.Replace($UploadAnchor, $UploadReplacement)

# Record download.
$DownloadAnchor = @"
        return Storage::disk('local')->download(
"@

$DownloadReplacement = @"
        KycDocumentAuditLog::create([
            'organization_id' => `$organizationId,
            'document_id' => `$document->id,
            'user_id' => `$request->user()->id,
            'action' => 'downloaded',
            'metadata' => [
                'filename' => `$document->original_filename,
            ],
            'ip_address' => `$request->ip(),
            'user_agent' => `$request->userAgent(),
        ]);

        return Storage::disk('local')->download(
"@

$Controller = $Controller.Replace($DownloadAnchor, $DownloadReplacement)

# Record verification or rejection.
$VerifyAnchor = @"
        ]);

        return back()->with('success', 'Document verification status updated.');
"@

$VerifyReplacement = @"
        ]);

        KycDocumentAuditLog::create([
            'organization_id' => `$organizationId,
            'document_id' => `$document->id,
            'user_id' => `$request->user()->id,
            'action' => `$validated['verification_status'],
            'metadata' => [
                'notes' => `$validated['verification_notes'] ?? null,
            ],
            'ip_address' => `$request->ip(),
            'user_agent' => `$request->userAgent(),
        ]);

        return back()->with('success', 'Document verification status updated.');
"@

if (-not $Controller.Contains($VerifyAnchor)) {
    throw "Verification audit insertion point not found."
}
$Controller = $Controller.Replace($VerifyAnchor, $VerifyReplacement)

# Add a Documents navigation link to the customer profile.
$Navigation = @'
    <div class="mb-3">
        <a href="{{ route('kyc.customers.documents.index', $customer->id) }}"
           class="btn btn-outline-primary">
            Manage KYC Documents
        </a>
    </div>

'@

$View = $View.Replace("@endsection", $Navigation + "@endsection")

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

# Write files only after all expected anchors have been validated.
[System.IO.File]::WriteAllText($MigrationFile, $Migration, $Utf8NoBom)
[System.IO.File]::WriteAllText($AuditModelFile, $AuditModel, $Utf8NoBom)
[System.IO.File]::WriteAllText($ControllerFile, $Controller, $Utf8NoBom)
[System.IO.File]::WriteAllText($CustomerView, $View, $Utf8NoBom)

Push-Location $Project
try {
    cmd.exe /d /c "php artisan migrate --force 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Audit migration failed."
    }

    cmd.exe /d /c "php artisan optimize:clear 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Laravel cache clear failed."
    }

    cmd.exe /d /c "php artisan route:list --name=kyc 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "KYC route validation failed."
    }

    Write-Host "Step 15C completed successfully." -ForegroundColor Green
}
finally {
    Pop-Location
}
