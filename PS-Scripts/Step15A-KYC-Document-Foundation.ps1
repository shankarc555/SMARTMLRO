
$ErrorActionPreference = "Stop"

$Project = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$MigrationDir = Join-Path $Project "database\migrations"
$ModelDir = Join-Path $Project "app\Models"

$MigrationFile = Join-Path $MigrationDir "2026_12_05_000001_create_kyc_customer_documents_table.php"
$ModelFile = Join-Path $ModelDir "KycCustomerDocument.php"

foreach ($Path in @($MigrationDir, $ModelDir)) {
    if (-not (Test-Path $Path)) {
        throw "Required directory not found: $Path"
    }
}

if ((Test-Path $MigrationFile) -or (Test-Path $ModelFile)) {
    throw "Step 15A files already exist. No files were overwritten."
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
        Schema::create('kyc_customer_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('kyc_customer_id')
                ->constrained('kyc_customers')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('document_category', 60);
            $table->string('original_filename');
            $table->string('stored_filename', 100)->unique();
            $table->string('storage_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256_checksum', 64);

            $table->string('verification_status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['organization_id', 'kyc_customer_id'],
                'kyc_docs_org_customer_idx'
            );

            $table->index(
                ['organization_id', 'verification_status'],
                'kyc_docs_org_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customer_documents');
    }
};
'@

$Model = @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomerDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'kyc_customer_id',
        'uploaded_by',
        'verified_by',
        'document_category',
        'original_filename',
        'stored_filename',
        'storage_path',
        'mime_type',
        'file_size',
        'sha256_checksum',
        'verification_status',
        'verified_at',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class, 'kyc_customer_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
'@

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

[System.IO.File]::WriteAllText($MigrationFile, $Migration, $Utf8NoBom)
[System.IO.File]::WriteAllText($ModelFile, $Model, $Utf8NoBom)

Push-Location $Project
try {
    cmd.exe /d /c "php artisan migrate --force 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Database migration failed. Share the error output."
    }

    Write-Host "Step 15A completed: KYC document foundation created." -ForegroundColor Green
}
finally {
    Pop-Location
}
