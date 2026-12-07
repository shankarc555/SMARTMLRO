
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

Set-Location $ProjectRoot

Write-Host "`n=== CLEARING LARAVEL CONFIGURATION CACHE ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan config:clear"

if ($LASTEXITCODE -ne 0) {
    throw "Could not clear Laravel configuration."
}

Write-Host "`n=== TESTING MYSQL CONNECTION ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan db:show"

if ($LASTEXITCODE -ne 0) {
    throw "Database connection test failed. Share the complete output."
}

Write-Host "`n=== DATABASE CONNECTION SUCCESSFUL ===" -ForegroundColor Green
Write-Host "STEP 6 COMPLETE" -ForegroundColor Green
