param([string]$Tujuan = 'C:\xampp\htdocs\crud-mahasiswa')
$ErrorActionPreference = 'Stop'
if (Get-Variable PSNativeCommandUseErrorActionPreference -ErrorAction SilentlyContinue) { $PSNativeCommandUseErrorActionPreference = $false }
$Asal = $PSScriptRoot
$Tujuan = [IO.Path]::GetFullPath($Tujuan)
if (!(Test-Path (Join-Path $Tujuan 'artisan')) -or !(Test-Path (Join-Path $Tujuan '.env'))) { throw 'Project Laravel lama atau .env tidak ditemukan.' }
if ([IO.Path]::GetFullPath($Asal).TrimEnd('\') -eq $Tujuan.TrimEnd('\')) { throw 'Ekstrak ZIP ke folder terpisah, jangan langsung menimpa project lama.' }
if (!(Test-Path (Join-Path $Tujuan 'vendor\autoload.php'))) { throw 'Vendor belum tersedia di project lama. Jalankan composer install di project lama terlebih dahulu.' }
$dotenv = [IO.File]::ReadAllText((Join-Path $Tujuan '.env'))
function Read-EnvValue([string]$Name) {
    $matches = [regex]::Matches($dotenv, '(?m)^\s*'+[regex]::Escape($Name)+'\s*=([^\r\n]*)')
    if ($matches.Count -ne 1) { throw "Periksa $Name di .env: harus ada satu nilai." }
    return $matches[0].Groups[1].Value.Trim().Trim('"').Trim("'")
}
if ((Read-EnvValue 'DB_CONNECTION') -ne 'mysql' -or (Read-EnvValue 'DB_DATABASE') -ne 'nesatech_db' -or (Read-EnvValue 'DB_HOST') -ne '127.0.0.1' -or (Read-EnvValue 'DB_PORT') -ne '3306' -or (Read-EnvValue 'DB_USERNAME') -ne 'root' -or (Read-EnvValue 'DB_PASSWORD') -ne '') { throw 'Konfigurasi database berbeda dari setup lokal. Backup manual dan jalankan migration secara manual.' }
if (!(Read-EnvValue 'APP_KEY') -or !(Read-EnvValue 'NESATECH_KEY')) { throw 'Kunci lama tidak ditemukan. Pertahankan APP_KEY dan NESATECH_KEY asli sebelum update agar data terenkripsi bisa dibaca.' }
if ($dotenv -match '(?m)^\s*DB_URL\s*=\s*[^\r\n\s#]+') { throw 'DB_URL aktif; cek konfigurasi database manual.' }
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$dump = 'C:\xampp\mysql\bin\mysqldump.exe'
if (!(Test-Path $mysql) -or !(Test-Path $dump)) { throw 'MySQL/mysqldump XAMPP tidak ditemukan.' }
& $mysql -h 127.0.0.1 -P 3306 -u root -D nesatech_db -e 'SELECT COUNT(*) FROM migrations;' 
if ($LASTEXITCODE -ne 0) { throw 'MySQL belum siap. Pastikan XAMPP menyala.' }
$backup = Join-Path $env:LOCALAPPDATA ('NESATECH_Backup\' + (Get-Date -Format 'yyyyMMdd_HHmmss'))
New-Item -ItemType Directory -Path $backup -Force | Out-Null
Write-Host '[1/5] Backup database' -ForegroundColor Cyan
& $dump -h 127.0.0.1 -P 3306 -u root --single-transaction --quick --routines --triggers --databases nesatech_db "--result-file=$backup\nesatech_db.sql"
if ($LASTEXITCODE -ne 0 -or !(Test-Path "$backup\nesatech_db.sql") -or (Get-Item "$backup\nesatech_db.sql").Length -lt 100) { throw 'Backup database gagal. Update dihentikan.' }
Write-Host '[2/5] Backup project lama' -ForegroundColor Cyan
& robocopy $Tujuan "$backup\project" /E /XJ /XD vendor node_modules .git /R:1 /W:1 /NFL /NDL /NJH /NJS /NP
if ($LASTEXITCODE -ge 8) { throw 'Backup file gagal. Update dihentikan.' }
Write-Host '[3/5] Update kode, pertahankan .env dan storage' -ForegroundColor Cyan
foreach ($dir in @('app','config','database','public','resources','routes','tests','lang','scripts')) {
    & robocopy (Join-Path $Asal $dir) (Join-Path $Tujuan $dir) /E /XJ /R:1 /W:1 /NFL /NDL /NJH /NJS /NP /XF database.sqlite
    if ($LASTEXITCODE -ge 8) { throw "Gagal menyalin $dir. Backup tersedia di $backup" }
}
Copy-Item (Join-Path $Asal 'bootstrap\app.php') (Join-Path $Tujuan 'bootstrap\app.php') -Force
foreach ($file in @('README.md','MULAI_DI_SINI.txt','phpunit.xml','STRUKTUR.md','UPDATE_WINDOWS.ps1','CATATAN_REVISI.md','JALANKAN_WINDOWS.ps1')) { Copy-Item (Join-Path $Asal $file) (Join-Path $Tujuan $file) -Force }
Set-Location $Tujuan
Write-Host '[4/5] Migration tambahan' -ForegroundColor Cyan
php artisan config:clear
if ($LASTEXITCODE -ne 0) { throw 'Gagal clear config.' }
php artisan nesatech:cek-db
if ($LASTEXITCODE -ne 0) { throw 'Database aktif bukan nesatech_db. Migration dihentikan.' }
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw "Migration gagal. Jangan jalankan migrate:fresh. Backup: $backup" }
php artisan optimize:clear
if ($LASTEXITCODE -ne 0) { throw 'Gagal membersihkan cache.' }
php artisan view:cache
if ($LASTEXITCODE -ne 0) { throw 'Gagal compile Blade. Periksa pesan terminal.' }
php artisan migrate:status
if ($LASTEXITCODE -ne 0) { throw 'Gagal memeriksa migration.' }
php artisan nesatech:cek-admin
if ($LASTEXITCODE -ne 0) { throw 'Skema admin belum lengkap. Periksa output di atas dan backup.' }
try { & (Join-Path $Tujuan 'scripts\ambil-logo-pembayaran.ps1') } catch { Write-Warning 'Logo pembayaran belum dapat diunduh; nama metode tetap tampil.' }
Write-Host '[5/5] Selesai' -ForegroundColor Green
Write-Host "Backup lokal (berisi data rahasia, jangan dibagikan): $backup"
Write-Host 'Jalankan: powershell -NoProfile -ExecutionPolicy Bypass -File .\JALANKAN_WINDOWS.ps1'
