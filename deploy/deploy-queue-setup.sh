#!/bin/sh
# Один раз устанавливает systemd-таймер, который выполняет заявки кнопки
# «Деплой на хостинг» из Filament-админки.
set -eu

ROOT="$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)"
UNIT_DIR="${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user"
QUEUE_DIR="$ROOT/deploy/.deploy-queue"

mkdir -p "$QUEUE_DIR"
chmod 0777 "$QUEUE_DIR"
touch "$QUEUE_DIR/.gitkeep"
chmod 0666 "$QUEUE_DIR/.gitkeep"

install -d "$UNIT_DIR"
for unit in inpdev-deploy-worker.service inpdev-deploy-worker.timer; do
  sed "s|@ROOT@|$ROOT|g" "$ROOT/deploy/systemd/$unit" > "$UNIT_DIR/$unit"
  chmod 0644 "$UNIT_DIR/$unit"
done

systemctl --user daemon-reload
systemctl --user enable --now inpdev-deploy-worker.timer

# Чтобы таймер работал и без активной графической сессии пользователя.
if command -v loginctl >/dev/null 2>&1; then
  loginctl enable-linger "$USER" 2>/dev/null || true
fi

printf '%s\n' "Установлено: $UNIT_DIR/inpdev-deploy-worker.timer"
printf '%s\n' "Очередь:    $QUEUE_DIR"
systemctl --user --no-pager --lines=0 status inpdev-deploy-worker.timer || true
