
# SMARTMLRO - STEP 2
# Install Laravel 13 into the existing project root
# Preserves PS-Scripts and all existing files

$ErrorActionPreference = "Continue"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$TempRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO-Laravel-Setup"

Write-Host "`n=== SMARTMLRO LARAVEL INSTALLATION ===" -ForegroundColor Cyan

# Check existing Laravel installation
if (Test-Path "$ProjectRoot\artisan") {
    Write-Host "[EXISTS] Laravel is already installed." -ForegroundColor Yellow
    exit
}

# Ensure no unexpected files will be overwritten
$Existing = Get-ChildItem $ProjectRoot -Force |
    Where-Object { $_.Name -ne "PS-Scripts" }

if ($Existing) {
    Write-Host "[STOP] Unexpected files found:" -ForegroundColor Red
    $Existing | Select-Object Name
    exit
}

# Avoid overwriting a previous temporary installation
if (Test-Path $TempRoot) {
    Write-Host "[STOP] Temporary folder already exists: $TempRoot" -ForegroundColor Red
    exit
}

# Create Laravel in a temporary sibling directory
Write-Host "`nInstalling Laravel 13..." -ForegroundColor Cyan

composer create-project laravel/laravel "$TempRoot" "^13.0" 2>&1 |
    ForEach-Object { Write-Host "$_" }

if ($LASTEXITCODE -ne 0) {
    Write-Host "[FAILED] Composer installation failed." -ForegroundColor Red
    Write-Host "Temporary files retained at $TempRoot"
    exit
}

# Move Laravel files into the intended project root
Write-Host "`nMoving Laravel files into project root..." -ForegroundColor Cyan

Get-ChildItem $TempRoot -Force |
    Move-Item -Destination $ProjectRoot

# Remove empty temporary directory
Remove-Item $TempRoot -Force

# Verify installation
if (Test-Path "$ProjectRoot\artisan") {
    Write-Host "`n[SUCCESS] Laravel installed!" -ForegroundColor Green

    Push-Location $ProjectRoot
    php artisan --version
    Pop-Location
}
else {
    Write-Host "[ERROR] Laravel verification failed." -ForegroundColor Red
}

Write-Host "`nSTEP 2 COMPLETE" -ForegroundColor Green
