
# SMARTMLRO - STEP 1
$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"

Write-Host "`n=== SMARTMLRO WORKSPACE CHECK ===" -ForegroundColor Cyan

# Verify tools
$Tools = @("php", "composer", "git", "code", "ssh", "sftp")

foreach ($Tool in $Tools) {
    if (Get-Command $Tool -ErrorAction SilentlyContinue) {
        Write-Host "[OK] $Tool" -ForegroundColor Green
    } else {
        Write-Host "[MISSING] $Tool" -ForegroundColor Yellow
    }
}

# Verify project folder
if (!(Test-Path $ProjectRoot)) {
    New-Item -ItemType Directory -Path $ProjectRoot -Force | Out-Null
    Write-Host "[CREATED] Project folder" -ForegroundColor Green
} else {
    Write-Host "[EXISTS] Project folder" -ForegroundColor Green
}

Write-Host "`n=== EXISTING CONTENTS ===" -ForegroundColor Cyan
Get-ChildItem $ProjectRoot -Force |
    Select-Object Mode, Name

Write-Host "`n=== VERSIONS ===" -ForegroundColor Cyan
php -v | Select-Object -First 1
composer --version
git --version

Write-Host "`nSTEP 1 COMPLETE" -ForegroundColor Green
