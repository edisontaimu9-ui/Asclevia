#!/data/data/com.termux/files/usr/bin/bash
# Asclevia Phase 1c: organisations + tenant isolation.
set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
[ -d backend ] || { echo "backend/ not found."; exit 1; }

cp -r phase-1c/backend/. backend/

# Register the Tenants service provider
cp backend/bootstrap/providers.php backend/bootstrap/providers.php.bak
if ! grep -q TenantServiceProvider backend/bootstrap/providers.php; then
  sed -i -E 's/^([[:space:]]*)App\\Providers\\AppServiceProvider::class,/&\n\1App\\Modules\\Tenants\\TenantServiceProvider::class,/' backend/bootstrap/providers.php
fi
grep -q TenantServiceProvider backend/bootstrap/providers.php || {
  echo "Could not patch bootstrap/providers.php. Send me its contents."; exit 1; }

# Make sure Postgres and Redis are running
pg_ctl -D "$PREFIX/var/lib/postgresql" status >/dev/null 2>&1 || pg_ctl -D "$PREFIX/var/lib/postgresql" -l ~/pg.log start
redis-cli ping >/dev/null 2>&1 || redis-server --daemonize yes >/dev/null
sleep 1

cd backend
composer dump-autoload -q
php artisan config:clear
php artisan migrate --force
php artisan test
echo
echo "Phase 1c applied."
