#!/usr/bin/env bash
# Starts the app for Playwright on port 8002 against a dedicated throwaway SQLite database.
# The developer database (database/database.sqlite) is never touched.
set -euo pipefail

cd "$(dirname "$0")/../.."

export DB_CONNECTION=sqlite
export DB_DATABASE="${DB_DATABASE:-database/e2e.sqlite}"
export MAIL_MAILER=array
export WHATSAPP_ACCESS_TOKEN=""

if [ ! -f "$DB_DATABASE" ]; then
  mkdir -p "$(dirname "$DB_DATABASE")"
  touch "$DB_DATABASE"
  php artisan migrate --seed --force
else
  php artisan migrate --force
fi

# Add one synthetic, published service to the isolated E2E database.
php artisan tinker --execute='$s = \App\Models\Service::query()->where("slug", "online-form-filling")->first(); $adminId = \App\Models\User::query()->where("role", "admin")->value("id"); if ($s) { $s->forceFill(["is_active" => true, "is_featured" => true, "verification_status" => "verified", "public_approved_at" => now(), "public_approved_by" => $adminId, "cafe_service_charge" => 49.00, "cafe_charge_approved_at" => now(), "cafe_charge_approved_by" => $adminId])->save(); }'

exec php artisan serve --host=127.0.0.1 --port="${E2E_SERVER_PORT:-8002}"
