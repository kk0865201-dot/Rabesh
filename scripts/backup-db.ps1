<#
    Writes the database to backups\rabesh-YYYYMMDD-HHmm.sql and keeps the newest 30 (SRS 3.5.1).

    To run it every day at 20:00 (once, from the repository folder):
    schtasks /Create /TN "Rabesh backup" /SC DAILY /ST 20:00 /TR "powershell -NoProfile -File \"$PWD\scripts\backup-db.ps1\""
#>
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent

$dump = (Get-Command mysqldump -ErrorAction SilentlyContinue).Source
if (-not $dump) { $dump = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqldump.exe' }
if (-not (Test-Path $dump)) { throw 'mysqldump was not found.' }

# The database settings are the application's own, read from backend\.env.
$settings = @{}
foreach ($line in Get-Content (Join-Path $root 'backend\.env') -Encoding UTF8) {
    if ($line -match '^(DB_[A-Z]+)=(.*)$') { $settings[$Matches[1]] = $Matches[2].Trim().Trim('"') }
}

$folder = Join-Path $root 'backups'
New-Item -ItemType Directory -Force $folder | Out-Null
$file = Join-Path $folder ('rabesh-{0:yyyyMMdd-HHmm}.sql' -f (Get-Date))

# The password goes through the environment, not the command line.
$env:MYSQL_PWD = $settings.DB_PASSWORD
try {
    # --result-file writes the bytes as they are; a PowerShell '>' would change the Arabic text.
    & $dump --host=$($settings.DB_HOST) --port=$($settings.DB_PORT) --user=$($settings.DB_USERNAME) `
        --single-transaction --routines --no-tablespaces --default-character-set=utf8mb4 `
        --result-file=$file $settings.DB_DATABASE
    if ($LASTEXITCODE -ne 0) { Remove-Item $file -ErrorAction SilentlyContinue; throw "mysqldump failed ($LASTEXITCODE)." }
} finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}

Get-ChildItem $folder -Filter 'rabesh-*.sql' | Sort-Object Name -Descending | Select-Object -Skip 30 | Remove-Item
Write-Host "Saved $file"
