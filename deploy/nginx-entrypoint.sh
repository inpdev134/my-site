#!/bin/sh
set -eu

nginx -g 'daemon off;' &
NGINX_PID=$!
LAST=""

while kill -0 "$NGINX_PID" 2>/dev/null; do
  SUM="$(sha256sum /etc/nginx/certs/fullchain.pem 2>/dev/null | cut -d' ' -f1 || true)"
  if [ -n "$SUM" ] && [ "$SUM" != "$LAST" ]; then
    if [ -n "$LAST" ]; then
      nginx -s reload || true
    fi
    LAST="$SUM"
  fi
  sleep 60 &
  wait $! || true
done

wait "$NGINX_PID"
