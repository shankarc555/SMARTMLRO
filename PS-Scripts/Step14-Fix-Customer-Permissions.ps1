
$Project = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$File = Join-Path $Project "app\Services\OrganizationPermissionService.php"

$Content = [System.IO.File]::ReadAllText($File)

if ($Content.Contains("'customers.view'") -or $Content.Contains("'customers.create'")) {
    throw "Customer permissions already exist. No changes made."
}

$Anchor = @"
        'members.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
        ],
"@

$Replacement = @"
        'members.manage' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
        ],
        'customers.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.create' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
        ],
"@

if (-not $Content.Contains($Anchor)) {
    throw "Expected insertion point not found. No changes made."
}

$Content = $Content.Replace($Anchor, $Replacement)

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($File, $Content, $Utf8NoBom)

Push-Location $Project
try {
    cmd.exe /d /c "php artisan optimize:clear 2>&1"
    if ($LASTEXITCODE -ne 0) {
        throw "Laravel cache clear failed."
    }
    Write-Host "Customer permissions updated successfully." -ForegroundColor Green
}
finally {
    Pop-Location
}
