
$ErrorActionPreference = "Stop"

$ProjectRoot = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$EnvFile = Join-Path $ProjectRoot ".env"

Write-Host "`n=== CONFIGURING SMARTMLRO ENVIRONMENT ===" -ForegroundColor Cyan

if (!(Test-Path $EnvFile)) {
    throw ".env file not found. Check Laravel installation."
}

$content = [System.IO.File]::ReadAllText($EnvFile)

$settings = @{
    "DB_CONNECTION" = "mysql"
    "DB_HOST"       = "localhost"
    "DB_PORT"       = "3306"
    "DB_DATABASE"   = "smartmlro_local"
    "DB_USERNAME"   = "smartmlro_app"
    "DB_PASSWORD"   = "admin123"
}

foreach ($key in $settings.Keys) {
    $value = $settings[$key]
    $pattern = "(?m)^" + [regex]::Escape($key) + "=.*$"
    $replacement = "$key=$value"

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

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($EnvFile, $content, $utf8NoBom)

Write-Host "`nDatabase configuration saved:" -ForegroundColor Green
Write-Host "DB_CONNECTION=mysql"
Write-Host "DB_HOST=localhost"
Write-Host "DB_PORT=3306"
Write-Host "DB_DATABASE=smartmlro_local"
Write-Host "DB_USERNAME=smartmlro_app"
Write-Host "DB_PASSWORD=[configured]"
Write-Host "`nSTEP 5 COMPLETE" -ForegroundColor Green
