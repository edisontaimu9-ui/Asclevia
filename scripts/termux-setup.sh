#!/data/data/com.termux/files/usr/bin/bash
# Asclevia Phase 1a: bootstrap Laravel backend in Termux.
# Run from the repo root: bash scripts/termux-setup.sh
set -e
pkg update -y
pkg install -y php composer postgresql redis nodejs git zip unzip

if [ ! -d backend ]; then
  composer create-project laravel/laravel backend
fi

# Overlay Asclevia module skeleton onto the fresh Laravel app
cp -rn backend-overlay/. backend/

cd backend
composer require laravel/sanctum spatie/laravel-permission
php artisan install:api --no-interaction || true

echo
echo "Done. Next: set up PostgreSQL (see README), edit backend/.env, then php artisan migrate"
