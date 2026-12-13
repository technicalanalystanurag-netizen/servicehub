$ErrorActionPreference = 'Stop'

function Set-QaEnvironment {
    $script:QaRepositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
    $script:QaStoragePath = Join-Path $script:QaRepositoryRoot 'storage\qa'
    $script:QaDatabasePath = Join-Path $script:QaStoragePath 'servicehub-qa.sqlite'

    New-Item -ItemType Directory -Path $script:QaStoragePath -Force | Out-Null

    $keyPath = Join-Path $script:QaStoragePath 'app.key'
    if (-not (Test-Path $keyPath)) {
        $key = & php -r "echo 'base64:'.base64_encode(random_bytes(32));"
        if ($LASTEXITCODE -ne 0 -or -not $key) {
            throw 'Could not create an isolated QA application key.'
        }
        Set-Content -Path $keyPath -Value $key -NoNewline
    }

    $passwordPath = Join-Path $script:QaStoragePath 'demo-password.txt'
    if (-not (Test-Path $passwordPath)) {
        $password = & php -r "echo rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');"
        if ($LASTEXITCODE -ne 0 -or -not $password) {
            throw 'Could not create a QA-only demo password.'
        }
        Set-Content -Path $passwordPath -Value $password -NoNewline
    }

    if (-not (Test-Path $script:QaDatabasePath)) {
        New-Item -ItemType File -Path $script:QaDatabasePath | Out-Null
    }

    $env:APP_ENV = 'qa'
    $env:APP_DEBUG = 'false'
    $env:APP_URL = 'http://127.0.0.1:8021'
    $env:APP_KEY = (Get-Content -Path $keyPath -Raw).Trim()
    $env:QA_DEMO_PASSWORD = (Get-Content -Path $passwordPath -Raw).Trim()
    $env:QA_STORAGE_ROOT = 'storage/qa'
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $script:QaDatabasePath
    $env:DB_URL = ''
    $env:DATABASE_URL = ''
    $env:CACHE_STORE = 'database'
    $env:CACHE_PREFIX = 'digital-cafe-qa-'
    $env:SESSION_DRIVER = 'database'
    $env:SESSION_COOKIE = 'digital-cafe-qa-session'
    $env:QUEUE_CONNECTION = 'database'
    $env:QUEUE_FAILED_DRIVER = 'database-uuids'
    $env:FILESYSTEM_DISK = 'local'
    $env:MAIL_MAILER = 'array'
    $env:MAIL_HOST = ''
    $env:MAIL_USERNAME = ''
    $env:MAIL_PASSWORD = ''
    $env:MAIL_FROM_ADDRESS = 'qa@example.test'
    $env:MAILTRAP_USERNAME = ''
    $env:MAILTRAP_PASSWORD = ''
    $env:MAILTRAP_FROM_ADDRESS = ''
    $env:ADMIN_NOTIFICATION_EMAIL = 'qa.admin@example.test'
    $env:BOOKING_NOTIFICATION_EMAIL = 'qa.admin@example.test'
    $env:ADMIN_EMAIL_NOTIFICATIONS_ENABLED = 'false'
    $env:ADMIN_WHATSAPP_NOTIFICATIONS_ENABLED = 'false'
    $env:WHATSAPP_ACCESS_TOKEN = ''
    $env:WHATSAPP_PHONE_NUMBER_ID = ''
    $env:WHATSAPP_BUSINESS_ACCOUNT_ID = ''
    $env:WHATSAPP_ADMIN_NUMBER = ''
    $env:WHATSAPP_NOTIFICATION_TEMPLATE = ''
    $env:CASHFREE_CLIENT_ID = ''
    $env:CASHFREE_CLIENT_SECRET = ''
    $env:CASHFREE_ENVIRONMENT = 'sandbox'
    $env:AWS_ACCESS_KEY_ID = ''
    $env:AWS_SECRET_ACCESS_KEY = ''
    $env:AWS_BUCKET = ''
    $env:LOG_CHANNEL = 'single'
    $env:LOG_LEVEL = 'warning'
}
