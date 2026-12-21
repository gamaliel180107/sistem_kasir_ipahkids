param(
    [string]$Address = '',
    [ValidateRange(1024,65535)][int]$Port = 8001
)
$ErrorActionPreference = 'Stop'
if ($Address -eq '') {
    $Address = [Net.NetworkInformation.NetworkInterface]::GetAllNetworkInterfaces() |
        Where-Object { $_.OperationalStatus -eq 'Up' } |
        ForEach-Object { $_.GetIPProperties() } |
        Where-Object { $_.GatewayAddresses.Count -gt 0 } |
        ForEach-Object { $_.UnicastAddresses } |
        Where-Object { $_.Address.AddressFamily -eq 'InterNetwork' -and $_.Address.IPAddressToString -notlike '169.254.*' } |
        Select-Object -First 1 -ExpandProperty Address |
        Select-Object -ExpandProperty IPAddressToString
}
if ($Address -notmatch '^(?:\d{1,3}\.){3}\d{1,3}$' -or $Address -like '127.*') {
    throw 'Alamat IPv4 jaringan belum ditemukan. Jalankan lagi dengan -Address dan IP Wi-Fi laptop.'
}

Push-Location -LiteralPath $PSScriptRoot
try {
    $env:DB_CONNECTION = 'mysql'
    $env:IPAH_QRIS_DEMO = '1'
    $env:IPAH_DEMO_ORIGIN = "http://$($Address):$Port"
    $env:PRINTER_DRIVER = 'file'
    Write-Output "Buka $env:IPAH_DEMO_ORIGIN di laptop. Hubungkan HP ke jaringan yang sama."
    New-Item -ItemType Directory -Force -Path 'storage/qris-demo-sessions' | Out-Null
    php -d session.name=IPAHDEMO -d session.save_path=storage/qris-demo-sessions -S "$($Address):$Port" -t public public/index.php
} finally {
    Pop-Location
}
