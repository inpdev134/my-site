#!/bin/sh
# Синхронизация собранной статики (public/) на shared-хостинг reg.ru по SSH.
#
#   deploy/regru/sync.sh            — сборка + заливка
#   deploy/regru/sync.sh --dry-run  — репетиция: показать, что изменилось, ничего не заливая
#   deploy/regru/sync.sh --no-build — не собирать, залить текущий public/
#
# Вход по SSH-ключу (authorized_keys на хостинге). Целевой каталог — www/<домен>
# в домашней папке хостинга; nginx хостинга отдаёт его как корень сайта.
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

# Защита от заливки пустого каталога: build-site.sh очищает public/ до запуска zola.
for f in index.html main.css it/index.html tutoring/index.html sitemap.xml; do
  [ -s "public/$f" ] || { printf 'public/%s missing or empty — abort\n' "$f" >&2; exit 1; }
done

printf '%s\n' "==> rsync public/ -> ${HOST}:${REMOTE}/ ${DRY}"
rsync -rlptz --delete --itemize-changes \
  --exclude='.git*' --exclude='*.php' --exclude='*.sh' --exclude='.htaccess' \
  -e "ssh $SSH_OPTS" public/ "${HOST}:${REMOTE}/" $DRY

if [ -n "$DRY" ]; then
  printf '%s\n' '==> dry run done'
  exit 0
fi

printf '%s\n' '==> check'
# -k: пока на домене самоподписанный сертификат хостинга (до выпуска Lets Encrypt в панели).
for p in / /it/ /tutoring/ /privacy/; do
  code="$(curl -sk -o /dev/null -w '%{http_code}' -m 20 "https://${DOMAIN}${p}" || true)"
  printf '%s -> %s\n' "$p" "$code"
done
if [ "$(curl -s -o /dev/null -w '%{ssl_verify_result}' -m 20 "https://${DOMAIN}/" || echo fail)" != "0" ]; then
  printf '%s\n' '==> WARNING: TLS certificate is not trusted (self-signed?) — issue Lets Encrypt in the hosting panel' >&2
fi
