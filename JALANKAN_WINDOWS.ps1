param([int]$Port=8000)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
$router=Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
if (!(Test-Path $router)) { throw 'Vendor Laravel belum tersedia.' }
if (!(Test-Path 'storage\app\private')) { New-Item -ItemType Directory -Force 'storage\app\private' | Out-Null }
if (!(Test-Path 'storage\logs')) { New-Item -ItemType Directory -Force 'storage\logs' | Out-Null }
php artisan optimize:clear
if ($LASTEXITCODE -ne 0) { throw 'Gagal membersihkan cache.' }
php artisan nesatech:cek-db
if ($LASTEXITCODE -ne 0) { throw 'Database aktif tidak sesuai.' }
php artisan nesatech:cek-admin
if ($LASTEXITCODE -ne 0) { throw 'Skema belum lengkap. Jalankan UPDATE_WINDOWS.ps1 dari ZIP hasil ekstrak agar migration dan backup berjalan.' }
Write-Host "NESATECH: http://127.0.0.1:$Port" -ForegroundColor Green
Push-Location (Join-Path $PSScriptRoot 'public')
try {
    php -d upload_max_filesize=20M -d post_max_size=24M -d memory_limit=256M -d max_file_uploads=20 -S "127.0.0.1:$Port" $router
} finally { Pop-Location }
