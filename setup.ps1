param([switch]$Demo)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Invoke-Checked {
    param([string]$Executable, [string[]]$Arguments)
    & $Executable @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "Gagal: $Executable $($Arguments -join ' ') (exit $LASTEXITCODE)"
    }
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw 'PHP belum tersedia di PATH. Aktifkan XAMPP PHP terlebih dahulu.'
}

# Buat env lokal yang baru hanya jika belum ada; env lama tetap dipertahankan.
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}

if (-not (Test-Path vendor/autoload.php)) {
    if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
        throw 'Composer belum tersedia di PATH.'
    }
    Invoke-Checked 'composer' @('install','--no-interaction')
}

Invoke-Checked 'php' @('artisan','config:clear')
$envContent = Get-Content .env -Raw
if ($envContent -notmatch '(?m)^APP_KEY=[^\r\n]*\S') {
    Invoke-Checked 'php' @('artisan','key:generate','--no-interaction')
}

Write-Host 'Pastikan MySQL XAMPP sudah aktif.' -ForegroundColor Cyan
Invoke-Checked 'php' @('artisan','praktikum:database')
Invoke-Checked 'php' @('artisan','migrate','--no-interaction')

if ($Demo) {
    Invoke-Checked 'php' @('artisan','db:seed','--class=PraktikumDemoSeeder','--no-interaction')
}

Write-Host 'Database siap. Menjalankan server Laravel pada port 8000.' -ForegroundColor Green
Write-Host 'API: http://127.0.0.1:8000/api/posts dan http://127.0.0.1:8000/api/books'
& php artisan serve --host=127.0.0.1 --port=8000
