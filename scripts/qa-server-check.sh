#!/usr/bin/env bash
set -u
cd "$(dirname "$0")/.."

UUID="$(cat /proc/sys/kernel/random/uuid 2>/dev/null || python -c 'import uuid;print(uuid.uuid4())')"
DB="$(cygpath -w /tmp 2>/dev/null || echo /tmp)\\servicehub-e2e-${UUID}.sqlite"
KEY="base64:$(head -c 32 /dev/urandom | base64)"

export APP_ENV=qa
export APP_KEY="$KEY"
export APP_DEBUG=false
export APP_URL=http://127.0.0.1:8031
export DB_CONNECTION=sqlite
export DB_DATABASE="$DB"
export DB_URL=""
export DATABASE_URL=""
export QA_STORAGE_ROOT="storage/qa-e2e-${UUID}"
export QA_DEMO_PASSWORD="QaDemo-Password-123"
export QA_DEMO_CUSTOMER_EMAIL="qa.customer01@example.test"
export E2E_CLEANUP_DATABASE=1
export E2E_CLEANUP_STORAGE=1
export E2E_DATABASE_FOR_CLEANUP="$DB"
export E2E_STORAGE_FOR_CLEANUP="$QA_STORAGE_ROOT"
export CACHE_STORE=database
export CACHE_PREFIX=digital-cafe-qa-e2e-
export SESSION_DRIVER=database
export SESSION_COOKIE=digital-cafe-qa-e2e-session
export QUEUE_CONNECTION=database
export QUEUE_FAILED_DRIVER=database-uuids
export FILESYSTEM_DISK=local
export MAIL_MAILER=array
export MAIL_HOST=""
export MAIL_USERNAME=""
export MAIL_PASSWORD=""
export MAIL_FROM_ADDRESS=qa@example.test
export MAILTRAP_USERNAME=""
export MAILTRAP_PASSWORD=""
export MAILTRAP_FROM_ADDRESS=""
export ADMIN_NOTIFICATION_EMAIL=qa.admin@example.test
export BOOKING_NOTIFICATION_EMAIL=qa.admin@example.test
export ADMIN_EMAIL_NOTIFICATIONS_ENABLED=false
export ADMIN_WHATSAPP_NOTIFICATIONS_ENABLED=false
export WHATSAPP_ACCESS_TOKEN=""
export WHATSAPP_PHONE_NUMBER_ID=""
export WHATSAPP_BUSINESS_ACCOUNT_ID=""
export WHATSAPP_ADMIN_NUMBER=""
export CASHFREE_CLIENT_ID=""
export CASHFREE_CLIENT_SECRET=""
export CASHFREE_ENVIRONMENT=sandbox
export E2E_SERVER_PORT=8031

node e2e-tests/support/serve.mjs > /tmp/qa-server-check.log 2>&1 &
PID=$!
sleep 25
if kill -0 "$PID" 2>/dev/null; then
  echo "SERVER-UP"
  curl -s -o /dev/null -w "home %{http_code}\n" http://127.0.0.1:8031/
  curl -s http://127.0.0.1:8031/ | grep -c "QA TEST MODE"
  kill "$PID" 2>/dev/null
else
  echo "SERVER-EXITED"
fi
echo "---LOG---"
tail -40 /tmp/qa-server-check.log
