
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

Set-Location $ProjectRoot

Write-Host "`n=== CONFIGURING PHP 8.3.37 PLATFORM ===" -ForegroundColor Cyan

cmd.exe /d /c "composer config platform.php 8.3.37"
if ($LASTEXITCODE -ne 0) {
    throw "Platform configuration failed."
}

Write-Host "`n=== UPDATING DEPENDENCIES ===" -ForegroundColor Cyan

$Output = cmd.exe /d /c "composer update -W 2>&1"
$ExitCode = $LASTEXITCODE

$Output | ForEach-Object { Write-Host $_ }

if ($ExitCode -ne 0) {
    throw "Composer update failed. Share the complete output."
}

Write-Host "`n=== VERIFYING LARAVEL ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan --version"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel verification failed."
}

Write-Host "`n=== STEP 3 COMPLETE ===" -ForegroundColor Green
