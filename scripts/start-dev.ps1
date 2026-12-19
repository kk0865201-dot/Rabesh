<#
    Starts Rabesh on this laptop: checks MySQL, serves the backend, and opens the health page.

    .\scripts\start-dev.ps1            backend only
    .\scripts\start-dev.ps1 -Emulator  also starts the Android emulator
#>
param([switch]$Emulator)

$ErrorActionPreference = 'Stop'
$backend = Join-Path (Split-Path $PSScriptRoot -Parent) 'backend'

$mysql = Get-Service -Name 'MySQL84' -ErrorAction SilentlyContinue
if (-not $mysql) { throw 'The MySQL84 service was not found. Install MySQL 8.4 first (see the README).' }
if ($mysql.Status -ne 'Running') {
    $answer = Read-Host 'MySQL is stopped. Start it now? Windows will ask for administrator rights (y/n)'
    if ($answer -ne 'y') { throw 'Rabesh needs MySQL.' }
    Start-Process powershell -Verb RunAs -Wait -ArgumentList '-NoProfile', '-Command', 'Start-Service MySQL84'
    (Get-Service MySQL84).WaitForStatus('Running', '00:00:30')
}

foreach ($needed in 'vendor\autoload.php', '.env', 'public\build\manifest.json') {
    if (-not (Test-Path (Join-Path $backend $needed))) { throw "Missing backend\$needed. Follow the setup steps in the README." }
}

# Photos of up to 5 MB, 8 per listing, need higher upload limits than PHP's default (backend\php\rabesh.ini).
# The leading ';' keeps PHP's own settings. --no-reload passes the variable on to the server.
$ini = Join-Path $backend 'php'
$serve = "`$env:PHP_INI_SCAN_DIR = ';$ini'; Set-Location '$backend'; php artisan serve --no-reload --host=0.0.0.0 --port=8000"
Start-Process powershell -ArgumentList '-NoExit', '-NoProfile', '-Command', $serve

# Reverb (live chat) arrives in Phase 5 and is skipped until then.
if (Test-Path (Join-Path $backend 'config\reverb.php')) {
    Start-Process powershell -ArgumentList '-NoExit', '-NoProfile', '-Command', "Set-Location '$backend'; php artisan reverb:start --host=0.0.0.0 --port=8080"
}

if ($Emulator) { flutter emulators --launch Rabesh_Light }

$ready = $false
foreach ($try in 1..20) {
    try { $ready = (Invoke-RestMethod 'http://127.0.0.1:8000/health' -TimeoutSec 5).status -eq 'ok' } catch { Start-Sleep -Milliseconds 500 }
    if ($ready) { break }
}
if (-not $ready) { Write-Warning 'The server did not answer yet. Look at its window for the reason.' }
Start-Process 'msedge' 'http://localhost:8000/health'
Write-Host 'Control panel: http://localhost:8000'
