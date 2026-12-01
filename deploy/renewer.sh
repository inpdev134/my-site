#!/bin/sh
set -eu

while :; do
  certbot renew --webroot -w /var/www/certbot --quiet || true
  if [ -f /etc/letsencrypt/live/inpdev.ru/fullchain.pem ]; then
    cp -L /etc/letsencrypt/live/inpdev.ru/fullchain.pem /etc/nginx/certs/fullchain.pem
    cp -L /etc/letsencrypt/live/inpdev.ru/privkey.pem /etc/nginx/certs/privkey.pem
  fi
  sleep 12h &
  wait $! || true
done
