
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

if (!(Test-Path (Join-Path $ProjectRoot "artisan"))) {
    throw "SmartMLRO Laravel project not found."
}

$MigrationDir = Join-Path $ProjectRoot "database\migrations"
$ModelDir = Join-Path $ProjectRoot "app\Models"
$UserPath = Join-Path $ModelDir "User.php"

Set-Location $ProjectRoot

Write-Host "`n=== VERIFYING PROJECT PATHS ===" -ForegroundColor Cyan

if (!(Test-Path $UserPath)) {
    throw "Laravel User model not found: $UserPath"
}

# Create organization migration
$orgMigration = @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('legal_name')->nullable();
            $table->char('country_code', 2)->default('AE');
            $table->string('regulatory_framework')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('status', 20)->default('active');
            $table->json('settings')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'country_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
'@

# Create organization membership migration
$membershipMigration = @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 50);
            $table->string('status', 20)->default('invited');
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->index(['organization_id', 'role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_user');
    }
};
'@

# Write migrations only if they do not already exist
if (!(Get-ChildItem $MigrationDir -Filter "*_create_organizations_table.php" -ErrorAction SilentlyContinue)) {
    $stamp = Get-Date -Format "yyyy_MM_dd_HHmmss"
    Set-Content -Path (Join-Path $MigrationDir "${stamp}_create_organizations_table.php") -Value $orgMigration -Encoding UTF8
}

if (!(Get-ChildItem $MigrationDir -Filter "*_create_organization_user_table.php" -ErrorAction SilentlyContinue)) {
    $stamp = (Get-Date).AddSeconds(1).ToString("yyyy_MM_dd_HHmmss")
    Set-Content -Path (Join-Path $MigrationDir "${stamp}_create_organization_user_table.php") -Value $membershipMigration -Encoding UTF8
}

Write-Host "`n=== CREATING ORGANIZATION MODEL ===" -ForegroundColor Cyan

$organizationModel = @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'legal_name', 'country_code',
        'regulatory_framework', 'entity_type', 'status',
        'settings', 'created_by',
    ];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role', 'status', 'invited_at', 'joined_at'])
            ->withTimestamps();
    }
}
'@

Set-Content -Path (Join-Path $ModelDir "Organization.php") -Value $organizationModel -Encoding UTF8

Write-Host "`n=== UPDATING USER MODEL ===" -ForegroundColor Cyan

$userModel = [System.IO.File]::ReadAllText($UserPath)

if ($userModel -notmatch 'use App\\Models\\Organization;') {
    $userModel = $userModel -replace '(namespace App\\Models;)', "`$1`r`n`r`nuse App\Models\Organization;"
}

if ($userModel -notmatch 'function organizations\(') {
    $method = @'

    public function organizations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot(['role', 'status', 'invited_at', 'joined_at'])
            ->withTimestamps();
    }

'@

    $lastBrace = $userModel.LastIndexOf("}")
    if ($lastBrace -lt 0) {
        throw "Could not locate User model closing brace."
    }

    $userModel = $userModel.Insert($lastBrace, $method)

    [System.IO.File]::WriteAllText(
        $UserPath,
        $userModel,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== RUNNING MIGRATIONS ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan migrate --force"

if ($LASTEXITCODE -ne 0) {
    throw "Organization migrations failed."
}

Write-Host "`n=== STEP 9 COMPLETE ===" -ForegroundColor Green
