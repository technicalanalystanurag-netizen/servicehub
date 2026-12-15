#!/bin/sh
# Container entrypoint for the servicehub app image.
# Waits for MySQL, optionally migrates, then hands off to the CMD.
set -e

cd /var/www/html

DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="${DB_DATABASE:-servicehub}"

echo "[entrypoint] Waiting for MySQL at ${DB_HOST}:${DB_PORT}..."
attempt=0
until php -r '
    [$host, $port, $db, $user, $pass] = [$argv[1], (int) $argv[2], $argv[3], $argv[4], $argv[5]];
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
        exit(0);
    } catch (Throwable $e) {
        exit(1);
    }
' "$DB_HOST" "$DB_PORT" "$DB_DATABASE" "${DB_USERNAME:-servicehub}" "${DB_PASSWORD:-}" >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "[entrypoint] MySQL did not become reachable in time." >&2
        exit 1
    fi
    sleep 2
done
echo "[entrypoint] MySQL is reachable."

if [ "${MIGRATE_ON_BOOT:-false}" = "true" ]; then
    echo "[entrypoint] Running migrations..."
    php artisan migrate --force
fi

# Public storage symlink (idempotent).
php artisan storage:link >/dev/null 2>&1 || true

# Cached config was baked at build time; storage mounts may carry a stale
# compiled view set from the host, so views are re-compilable at runtime.
php artisan view:clear >/dev/null 2>&1 || true

exec "$@"
