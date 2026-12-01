#!/bin/sh
set -eu

cd "$(dirname "$0")/.."
DOMAIN="inpdev.ru"

mkdir -p deploy/certs deploy/letsencrypt

printf '%s\n' '==> build (zola in container)'
BUILD_UID="$(id -u)" BUILD_GID="$(id -g)" docker compose --profile build run --rm builder

if [ ! -f deploy/letsencrypt/live/${DOMAIN}/fullchain.pem ]; then
  printf '%s\n' '==> temporary self-signed certificate'
  openssl req -x509 -newkey rsa:2048 -nodes -days 30 \
    -keyout deploy/certs/privkey.pem \
    -out deploy/certs/fullchain.pem \
    -subj "/CN=${DOMAIN}" >/dev/null 2>&1
else
  cp -L "deploy/letsencrypt/live/${DOMAIN}/fullchain.pem" deploy/certs/fullchain.pem
  cp -L "deploy/letsencrypt/live/${DOMAIN}/privkey.pem" deploy/certs/privkey.pem
fi

printf '%s\n' '==> start database, backend and nginx'
docker compose up -d --build db php site

printf '%s\n' '==> request Let Encrypt certificate'
if docker compose run --rm certbot certonly --webroot -w /var/www/certbot \
    -d "${DOMAIN}" -d "www.${DOMAIN}" \
    --non-interactive --agree-tos --register-unsafely-without-email \
    --keep-until-expiring; then
  cp -L "deploy/letsencrypt/live/${DOMAIN}/fullchain.pem" deploy/certs/fullchain.pem
  cp -L "deploy/letsencrypt/live/${DOMAIN}/privkey.pem" deploy/certs/privkey.pem
  docker compose exec -T site nginx -s reload || true
  printf '%s\n' '==> TLS issued'
else
  printf '%s\n' '==> TLS not issued yet; domain must point to this host. Self-signed cert is active.'
fi

printf '%s\n' '==> renewal watcher'
docker compose --profile deploy up -d renewer

printf '%s\n' '==> headers'
curl -k -sSI "https://127.0.0.1/" | grep -iE '^(HTTP|content-security-policy|x-content-type-options|referrer-policy|cache-control)' || true
