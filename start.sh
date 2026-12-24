#!/usr/bin/env bash
set -e

php artisan package:discover --ansi
php artisan storage:link --force
php artisan migrate --force
php artisan serve --no-reload --host=0.0.0.0 --port="${PORT:-8000}"
