#!/bin/sh
set -eu

until php artisan migrate --force --no-interaction; do
  printf '%s\n' '==> database is not ready yet, retrying...'
  sleep 3
done

exec php-fpm
