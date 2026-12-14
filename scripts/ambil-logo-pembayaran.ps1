param([string]$Tujuan = (Join-Path (Split-Path $PSScriptRoot -Parent) 'public\img\pembayaran'))
$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force -Path $Tujuan | Out-Null
foreach ($nama in @('qris','bca','bni','bri','mandiri','permata','gopay')) {
    $file = Join-Path $Tujuan ($nama + '.svg')
    if (Test-Path $file) { continue }
    $tmp = "$file.tmp"
    try {
        $url = "https://cdn.jsdelivr.net/npm/idn-finlogos@2.5.0/dist/icons/$nama.svg"
        Invoke-WebRequest -UseBasicParsing -Uri $url -OutFile $tmp -TimeoutSec 5
        $data = [IO.File]::ReadAllText($tmp)
        if ($data -notmatch '<svg\b' -or $data -match '<script\b|<foreignObject\b|<!DOCTYPE|<!ENTITY|\son\w+\s*=' -or (Get-Item $tmp).Length -gt 500000) { throw 'File logo tidak valid.' }
        Move-Item $tmp $file -Force
    } catch {
        Write-Warning "Logo $nama belum dapat diunduh; nama metode tetap tampil."
        Remove-Item $tmp -ErrorAction SilentlyContinue
    }
}
