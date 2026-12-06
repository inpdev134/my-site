#!/bin/sh
# Синхронизация собранной статики на shared-хостинг reg.ru по SSH.
#
#   deploy/regru/sync.sh            — сборка + заливка
#   deploy/regru/sync.sh --dry-run  — репетиция, ничего не заливая
#   deploy/regru/sync.sh --no-build — не собирать, залить текущий public/
#
# Вход по SSH-ключу. Статика — в www/<домен>/ (корень сайта nginx).
# Бэкенд и приёмник заявок больше не используются: сайт полностью статический.
set -eu

cd "$(dirname "$0")/../.."
DOMAIN="inpdev.ru"
HOST="u3746102@inpdev.ru"
REMOTE="/var/www/u3746102/data/www/${DOMAIN}"
SSH_OPTS="-o StrictHostKeyChecking=yes -o PubkeyAuthentication=yes -o PasswordAuthentication=no -o BatchMode=yes"

DRY=""
BUILD=1
for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY="--dry-run" ;;
    --no-build) BUILD=0 ;;
    *) printf 'unknown option: %s\n' "$arg" >&2; exit 2 ;;
  esac
done

if [ "$BUILD" = 1 ]; then
  printf '%s\n' '==> build (zola in container)'
  BUILD_UID="$(id -u)" BUILD_GID="$(id -g)" docker compose --profile build run --rm builder >/dev/null
fi

# Защита от заливки пустого каталога.
for f in index.html main.css sitemap.xml robots.txt 404.html; do
  [ -s "public/$f" ] || { printf 'public/%s missing or empty — abort\n' "$f" >&2; exit 1; }
done

printf '%s\n' "==> rsync public/ -> ${HOST}:${REMOTE}/ ${DRY}"
# --delete вычистит старые страницы и lead.php, но сохранит .well-known (certbot).
rsync -rlptz --delete --itemize-changes \
  --exclude='.git*' --exclude='.well-known' \
  -e "ssh $SSH_OPTS" public/ "${HOST}:${REMOTE}/" $DRY

if [ -n "$DRY" ]; then
  printf '%s\n' '==> dry run done'
  exit 0
fi

printf '%s\n' '==> check'
FAIL=0
for p in / /sitemap.xml /robots.txt /main.css /404.html; do
  code="$(curl -s -o /dev/null -w '%{http_code}' -m 20 "https://${DOMAIN}${p}" || echo 000)"
  printf '%s -> %s\n' "$p" "$code"
  [ "$code" = "200" ] || FAIL=1
done

for p in /it/ /tutoring/ /privacy/ /lead.php; do
  code="$(curl -s -o /dev/null -w '%{http_code}' -m 20 "https://${DOMAIN}${p}" || echo 000)"
  printf '%s -> %s (ожидается 404)\n' "$p" "$code"
  [ "$code" = "404" ] || FAIL=1
done

# TLS: без -k — проверяем доверие сертификата.
verify="$(curl -s -o /dev/null -w '%{ssl_verify_result}' -m 20 "https://${DOMAIN}/" || echo fail)"
if [ "$verify" != "0" ]; then
  printf '%s\n' '==> WARNING: TLS certificate is not trusted — issue Lets Encrypt in the hosting panel' >&2
fi

# Срок действия сертификата (предупреждение, если осталось < 30 дней).
days="$(echo | openssl s_client -connect "${DOMAIN}:443" -servername "${DOMAIN}" 2>/dev/null \
  | openssl x509 -noout -enddate 2>/dev/null | cut -d= -f2)"
if [ -n "$days" ]; then
  endEpoch="$(date -ud "$days" +%s 2>/dev/null || date -u -j -f '%b %d %T %Y %Z' "$days" +%s 2>/dev/null || echo 0)"
  nowEpoch="$(date +%s)"
  if [ "$endEpoch" != "0" ] && [ "$nowEpoch" != "0" ]; then
    remaining=$(( (endEpoch - nowEpoch) / 86400 ))
    printf 'certificate expires in ~%s days\n' "$remaining"
    if [ "$remaining" -lt 30 ]; then
      printf '%s\n' '==> WARNING: certificate expires soon — renew in the hosting panel' >&2
      FAIL=1
    fi
  fi
fi

# HTTP->HTTPS и www->apex настраиваются только в панели reg.ru — из SSH не поправить.
printf '%s\n' '==> NOTE: HTTP->HTTPS и www->apex настраиваются в панели reg.ru'

if [ "$FAIL" != "0" ]; then
  printf '%s\n' '==> CHECKS FAILED' >&2
  exit 1
fi
printf '%s\n' '==> all checks passed'
