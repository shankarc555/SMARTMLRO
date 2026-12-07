
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

Set-Location $ProjectRoot

Write-Host "`n=== RUNNING LARAVEL MIGRATIONS ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan migrate --force"

if ($LASTEXITCODE -ne 0) {
    throw "Laravel migrations failed."
}

Write-Host "`n=== VERIFYING DATABASE TABLES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan db:show"

if ($LASTEXITCODE -ne 0) {
    throw "Database verification failed."
}

Write-Host "`n=== STEP 7 COMPLETE ===" -ForegroundColor Green
