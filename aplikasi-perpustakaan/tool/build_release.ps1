# Build APK release SiPustaka (ditandatangani keystore produksi).
#
# Pemakaian:
#   powershell -ExecutionPolicy Bypass -File tool\build_release.ps1
#   powershell -ExecutionPolicy Bypass -File tool\build_release.ps1 -Split
#
# - Tanpa -Split : satu APK universal (bisa dipasang di semua HP Android).
# - Dengan -Split: APK lebih kecil per arsitektur (arm64-v8a, armeabi-v7a, x86_64).
#
# Hasil build disalin ke folder ..\dist beserta file SHA256SUMS.txt.

param(
    [switch]$Split
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)

if (-not (Test-Path 'android\key.properties')) {
    throw 'android\key.properties tidak ditemukan. Release APK wajib memakai keystore produksi.'
}

$pubspec = Get-Content 'pubspec.yaml' -Raw
if ($pubspec -notmatch '(?m)^version:\s*(\S+)\s*$') {
    throw 'Baris version tidak ditemukan di pubspec.yaml.'
}
$versionFull = $Matches[1]
$parts = $versionFull.Split('+')
$versionName = $parts[0]
$buildNumber = if ($parts.Length -gt 1) { $parts[1] } else { '1' }

Write-Host "==> Build SiPustaka v$versionName (build $buildNumber)" -ForegroundColor Cyan

$flutterArgs = @('build', 'apk', '--release')
if ($Split) {
    $flutterArgs += '--split-per-abi'
}

& flutter @flutterArgs
if ($LASTEXITCODE -ne 0) {
    throw "flutter build gagal (exit code $LASTEXITCODE)."
}

$dist = Join-Path (Get-Location) 'dist'
New-Item -ItemType Directory -Force -Path $dist | Out-Null

$sources = Get-ChildItem 'build\app\outputs\flutter-apk\*.apk' |
    Where-Object { $_.Name -like '*release*.apk' }

$hashes = @()
foreach ($apk in $sources) {
    $abi = ''
    if ($apk.Name -match '-(arm64-v8a|armeabi-v7a|x86_64)-release\.apk$') {
        $abi = '-' + $Matches[1]
    }
    $targetName = "sipustaka-v$versionName+$buildNumber$abi.apk"
    $targetPath = Join-Path $dist $targetName
    Copy-Item $apk.FullName $targetPath -Force
    $hash = (Get-FileHash $targetPath -Algorithm SHA256).Hash.ToLower()
    $sizeMb = [math]::Round((Get-Item $targetPath).Length / 1MB, 1)
    $hashes += "$hash  $targetName"
    Write-Host ("   {0}  ({1} MB)" -f $targetName, $sizeMb) -ForegroundColor Green
}

$hashes | Set-Content (Join-Path $dist 'SHA256SUMS.txt') -Encoding ascii

$universal = Join-Path $dist "sipustaka-v$versionName+$buildNumber.apk"
Write-Host ''
Write-Host 'Selesai. File siap dibagikan ada di folder dist\.' -ForegroundColor Cyan
if (Test-Path $universal) {
    Write-Host ''
    Write-Host 'Langkah publikasi update in-app:' -ForegroundColor Yellow
    Write-Host "  1. Unggah dist\sipustaka-v$versionName+$buildNumber.apk ke GitHub Releases."
    Write-Host "  2. Jalankan (setelah 'railway login' + 'railway link'):"
    Write-Host "     railway ssh `"php artisan release:publish 'https://github.com/<user>/<repo>/releases/download/v$versionName/sipustaka-v$versionName+$buildNumber.apk' --app-version=$versionName --build=$buildNumber --notes='Catatan rilis'`""
}
