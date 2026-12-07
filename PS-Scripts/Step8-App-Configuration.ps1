
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$EnvFile = Join-Path $ProjectRoot ".env"

Set-Location $ProjectRoot

Write-Host "`n=== CONFIGURING SMARTMLRO APPLICATION ===" -ForegroundColor Cyan

$content = [System.IO.File]::ReadAllText($EnvFile)

$settings = @{
    "APP_NAME"  = '"SmartMLRO"'
    "APP_ENV"   = "local"
    "APP_DEBUG" = "true"
    "APP_URL"   = "http://127.0.0.1:8000"
}

foreach ($key in $settings.Keys) {
    $pattern = "(?m)^" + [regex]::Escape($key) + "=.*$"
    $replacement = "$key=$($settings[$key])"

    if ([regex]::IsMatch($content, $pattern)) {
        $content = [regex]::Replace(
            $content,
            $pattern,
            [System.Text.RegularExpressions.MatchEvaluator]{
                param($match)
                $replacement
            }
        )
    }
    else {
        $content += "`r`n$replacement"
    }
}

$encoding = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($EnvFile, $content, $encoding)

cmd.exe /d /c "php artisan config:clear"

if ($LASTEXITCODE -ne 0) {
    throw "Laravel configuration refresh failed."
}

Write-Host "`nSMARTMLRO CONFIGURATION COMPLETE" -ForegroundColor Green
