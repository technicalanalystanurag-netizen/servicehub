param(
    [int] $Port = 8021
)

$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'qa-env.ps1')
Set-QaEnvironment
Set-Location $script:QaRepositoryRoot

$listener = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
if ($listener) {
    $owners = ($listener | Select-Object -ExpandProperty OwningProcess -Unique) -join ', '
    throw "Port $Port is already in use by PID(s) $owners. No process was stopped."
}

& php artisan migrate --force
if ($LASTEXITCODE -ne 0) {
    throw 'QA migrations failed.'
}

& php artisan qa:seed
if ($LASTEXITCODE -ne 0) {
    throw 'QA demo-data seeding failed.'
}

& php artisan serve --host=127.0.0.1 "--port=$Port"
