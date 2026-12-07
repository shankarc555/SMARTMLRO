
$ErrorActionPreference = "Stop"

$Root = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
Set-Location $Root

Write-Host "`n=== FIXING PHP FILE ENCODING ===" -ForegroundColor Cyan

$folders = @(
    (Join-Path $Root "app"),
    (Join-Path $Root "database\migrations"),
    (Join-Path $Root "routes")
)

$fixed = 0

foreach ($folder in $folders) {
    Get-ChildItem -Path $folder -Filter "*.php" -Recurse -File |
        ForEach-Object {
            $path = $_.FullName
            [byte[]]$bytes = [System.IO.File]::ReadAllBytes($path)

            if ($bytes.Length -ge 3 -and
                $bytes[0] -eq 0xEF -and
                $bytes[1] -eq 0xBB -and
                $bytes[2] -eq 0xBF) {

                [byte[]]$cleanBytes = $bytes[3..($bytes.Length - 1)]
                [System.IO.File]::WriteAllBytes($path, $cleanBytes)
                $fixed++
                Write-Host "Fixed: $path"
            }
        }
}

Write-Host "`nFiles corrected: $fixed" -ForegroundColor Green

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"

if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== STEP 10.2 COMPLETE ===" -ForegroundColor Green
