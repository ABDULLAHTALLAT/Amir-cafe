#!/usr/bin/env sh
set -e
cd "$(dirname "$0")"
[ -f vendor/autoload.php ] || composer install
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force
[ -f database/database.sqlite ] || touch database/database.sqlite
php artisan migrate --seed --force
echo "Done. Run: php artisan serve"
