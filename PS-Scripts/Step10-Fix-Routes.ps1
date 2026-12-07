
$ErrorActionPreference = "Stop"

$Root = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
$RoutesFile = Join-Path $Root "routes\web.php"

Set-Location $Root

$routes = @'
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::redirect('/', '/dashboard');
'@

[System.IO.File]::WriteAllText(
    $RoutesFile,
    $routes,
    (New-Object System.Text.UTF8Encoding($false))
)

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== VERIFYING ROUTES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan route:list"
if ($LASTEXITCODE -ne 0) {
    throw "Route verification failed."
}

Write-Host "`nSTEP 10.1 COMPLETE" -ForegroundColor Green
