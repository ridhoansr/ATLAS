# Pemasangan aset frontend ATLAS
# Versi: SweetAlert2 11.26.26 dan FullCalendar 6.1.22 Standard (MIT)
# Jalankan dari root proyek:
# powershell -ExecutionPolicy Bypass -File .\tools\pasang-aset-ui.ps1

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$projectRoot = Split-Path -Parent $PSScriptRoot
$assetRoot = Join-Path $projectRoot 'public\assets'

function Install-FrontendAsset {
    param(
        [string]$Name,
        [string]$Url,
        [string]$RelativePath,
        [string]$ExpectedText
    )

    $destination = Join-Path $assetRoot $RelativePath
    New-Item -ItemType Directory -Path (Split-Path -Parent $destination) -Force | Out-Null
    Write-Host "Mengunduh $Name..." -ForegroundColor Cyan
    Invoke-WebRequest -Uri $Url -OutFile $destination -UseBasicParsing

    if (!(Test-Path -LiteralPath $destination)) { throw "File $Name tidak ditemukan." }
    $file = Get-Item -LiteralPath $destination
    if ($file.Length -lt 1000) {
        Remove-Item -LiteralPath $destination -Force
        throw "Ukuran file $Name tidak wajar."
    }

    $content = Get-Content -LiteralPath $destination -Raw
    if ($content -notmatch [regex]::Escape($ExpectedText)) {
        Remove-Item -LiteralPath $destination -Force
        throw "Versi/identitas $Name tidak sesuai. File ditolak."
    }
    Write-Host ("  OK: {0} ({1:N0} KB)" -f $RelativePath, ($file.Length / 1KB)) -ForegroundColor Green
}

try {
    Install-FrontendAsset -Name 'SweetAlert2 CSS 11.26.26' -Url 'https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.min.css' -RelativePath 'sweetalert2\sweetalert2.min.css' -ExpectedText 'swal2-popup'
    Install-FrontendAsset -Name 'SweetAlert2 JavaScript 11.26.26' -Url 'https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js' -RelativePath 'sweetalert2\sweetalert2.all.min.js' -ExpectedText 'SweetAlert2'
    Install-FrontendAsset -Name 'FullCalendar 6.1.22' -Url 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.22/index.global.min.js' -RelativePath 'fullcalendar\index.global.min.js' -ExpectedText 'FullCalendar'
    Install-FrontendAsset -Name 'FullCalendar Bahasa (locale id)' -Url 'https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.22/locales-all.global.min.js' -RelativePath 'fullcalendar\locales-all.global.min.js' -ExpectedText 'globalLocales'
    Install-FrontendAsset -Name 'SortableJS 1.15.6' -Url 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js' -RelativePath 'sortablejs\Sortable.min.js' -ExpectedText 'Sortable'

    Write-Host ''
    Write-Host 'Semua aset frontend berhasil dipasang.' -ForegroundColor Green
    Write-Host 'Lokasi: public\assets\sweetalert2, public\assets\fullcalendar, dan public\assets\sortablejs' -ForegroundColor Green
    Write-Host 'Periksa perubahan file melalui Git sebelum commit dan push.' -ForegroundColor Yellow
}
catch {
    Write-Error $_
    exit 1
}