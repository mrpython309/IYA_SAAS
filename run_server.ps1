$ErrorActionPreference = 'Stop'
$config = Join-Path $PSScriptRoot 'local-server\httpd.conf'
$project = Join-Path $PSScriptRoot 'ANPOR_SMS_V1'
$apache = 'C:\Users\bhuva\OneDrive\Desktop\Xampp\apache\bin\httpd.exe'
$listeners = @(Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue)
foreach ($listener in $listeners) {
    if ($listener.LocalAddress -in @('127.0.0.1', '::1')) {
        $serverProcess = Get-CimInstance Win32_Process -Filter "ProcessId = $($listener.OwningProcess)"
        if ($serverProcess.Name -eq 'php.exe' -and $serverProcess.CommandLine.Contains($project) -and $serverProcess.CommandLine.Contains('server.php')) {
            Stop-Process -Id $listener.OwningProcess
        } else {
            throw 'Port 8000 has a local-only listener from another application. Close that server before starting the TV server.'
        }
    }
}
$listeners = @(Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue)
if (-not ($listeners | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') })) {
    & $apache -t -f $config
    if ($LASTEXITCODE -ne 0) { throw 'Local Apache configuration is invalid.' }
    Start-Process -FilePath $apache -ArgumentList @('-f', ('"' + $config + '"')) -WindowStyle Hidden
}
$ready = $false
for ($attempt = 0; $attempt -lt 15; $attempt++) {
    try {
        $response = Invoke-WebRequest -UseBasicParsing -Uri 'http://127.0.0.1:8000/login' -TimeoutSec 3
        $networkListener = Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') }
        if ($response.StatusCode -eq 200 -and $networkListener) { $ready = $true; break }
    } catch {}
    Start-Sleep -Seconds 1
}
if (-not $ready) { throw 'TV server did not become ready. Check ANPOR_SMS_V1\storage\logs\local-apache-error.log.' }
Write-Host 'TV server is running on port 8000 and listening for network connections.'
Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' } | ForEach-Object {
    Write-Host ('Local server: http://' + $_.IPAddress + ':8000')
}