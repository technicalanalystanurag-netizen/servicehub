$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'qa-env.ps1')
Set-QaEnvironment
Set-Location $script:QaRepositoryRoot

& php artisan migrate --force
if ($LASTEXITCODE -ne 0) {
    throw 'QA migrations failed. The primary local database was not selected.'
}

& php artisan qa:seed
if ($LASTEXITCODE -ne 0) {
    throw 'QA demo-data seeding failed.'
}

$accountsPath = Join-Path $script:QaStoragePath 'demo-accounts.txt'
@"
QA TEST ACCOUNTS — isolated local environment only
Shared password: $(Get-Content -Path (Join-Path $script:QaStoragePath 'demo-password.txt') -Raw)
Administrator: qa.admin@example.test
Customers: qa.customer01@example.test through qa.customer08@example.test
Operators: qa.operator01@example.test and qa.operator02@example.test

No email, WhatsApp, payment, or government-portal integrations are enabled.
"@ | Set-Content -Path $accountsPath

Write-Host 'Isolated QA database and demo accounts are ready.'
Write-Host 'Credentials are stored only under ignored storage\qa\demo-accounts.txt.'
