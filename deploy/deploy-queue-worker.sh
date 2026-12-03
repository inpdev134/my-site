#!/bin/sh
# Выполняет заявку на деплой, оставленную кнопкой в Filament-админке.
#
# Заявка — deploy/.deploy-queue/request.json, результат — status.json и last.log.
# Скрипт рассчитан на запуск systemd-таймером на хосте (не в контейнере):
# именно здесь есть SSH-ключ, docker compose и rsync. Веб-контейнер умеет
# только положить файл в каталог очереди.
set -eu

ROOT="$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)"
QUEUE_DIR="${DEPLOY_QUEUE_DIR:-$ROOT/deploy/.deploy-queue}"
mkdir -p "$QUEUE_DIR"

# Один деплой за раз. flock снимается автоматически при завершении скрипта.
exec 9>"$QUEUE_DIR/worker.lock"
if ! flock -n 9; then
  exit 0
fi

# Если предыдущий worker был убит, running.json остался без владельца.
# Блокировка уже наша, значит активного деплоя нет — сбрасываем залипший статус.
if [ -f "$QUEUE_DIR/running.json" ]; then
  rm -f "$QUEUE_DIR/running.json" "$QUEUE_DIR/status.json"
fi

# Нет заявки — таймеру здесь делать нечего.
if [ ! -s "$QUEUE_DIR/request.json" ]; then
  exit 0
fi

# Забираем заявку атомарно: новая кнопка не перезапишет уже начатую.
if ! mv "$QUEUE_DIR/request.json" "$QUEUE_DIR/running.json" 2>/dev/null; then
  exit 0
fi

json_field() {
  python3 -c '
import json, sys
try:
    with open(sys.argv[1], encoding="utf-8") as fh:
        value = json.load(fh).get(sys.argv[2], "")
    print(value if isinstance(value, str) else "")
except Exception:
    pass
' "$1" "$2"
}

MODE="$(json_field "$QUEUE_DIR/running.json" mode)"
REQUESTED_BY="$(json_field "$QUEUE_DIR/running.json" requested_by)"
[ -n "$MODE" ] || MODE="deploy"
[ -n "$REQUESTED_BY" ] || REQUESTED_BY="admin"

write_status() {
  state="$1"
  started_at="$2"
  finished_at="$3"
  exit_code="$4"
  python3 -c '
import json, sys
path, state, mode, requested_by, started_at, finished_at, exit_code = sys.argv[1:8]
data = {
    "state": state,
    "mode": mode,
    "requested_by": requested_by,
    "started_at": started_at or None,
    "finished_at": finished_at or None,
    "exit_code": int(exit_code) if exit_code else None,
}
with open(path + ".tmp", "w", encoding="utf-8") as fh:
    json.dump(data, fh, ensure_ascii=False, indent=2)
    fh.write("\n")
' "$QUEUE_DIR/status.json" "$state" "$MODE" "$REQUESTED_BY" \
  "$started_at" "$finished_at" "$exit_code"
  mv "$QUEUE_DIR/status.json.tmp" "$QUEUE_DIR/status.json"
  chmod 0644 "$QUEUE_DIR/status.json" 2>/dev/null || true
}

cleanup() {
  rm -f "$QUEUE_DIR/running.json"
}
trap cleanup EXIT

STARTED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
write_status running "$STARTED_AT" "" ""

LOG="$QUEUE_DIR/last.log"
: > "$LOG"
chmod 0644 "$LOG" 2>/dev/null || true
printf '==> %s requested by %s at %s\n' "$MODE" "$REQUESTED_BY" "$STARTED_AT" >> "$LOG"

set +e
case "$MODE" in
  deploy)
    "$ROOT/deploy/regru/sync.sh" >> "$LOG" 2>&1
    CODE=$?
    ;;
  dry-run)
    "$ROOT/deploy/regru/sync.sh" --dry-run >> "$LOG" 2>&1
    CODE=$?
    ;;
  *)
    printf '==> unknown deploy mode: %s\n' "$MODE" >> "$LOG"
    CODE=2
    ;;
esac
set -e

FINISHED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
if [ "$CODE" -eq 0 ]; then
  STATE="success"
  printf '==> success at %s\n' "$FINISHED_AT" >> "$LOG"
else
  STATE="failed"
  printf '==> failed at %s (exit %s)\n' "$FINISHED_AT" "$CODE" >> "$LOG"
fi
write_status "$STATE" "$STARTED_AT" "$FINISHED_AT" "$CODE"

exit 0
