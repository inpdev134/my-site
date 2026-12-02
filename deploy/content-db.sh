#!/bin/sh
# Управление локальной content БД (MySQL в контейнере db, порт 127.0.0.1:3307).
#
#   deploy/content-db.sh apply   — применить deploy/content_db/schema.sql
#   deploy/content-db.sh seed    — импорт текущего config.toml + content/*.md в БД
#   deploy/content-db.sh reset   — drop + apply + seed (полная перезагрузка контента)
#   deploy/content-db.sh dump    — дамп БД в stdout (msqldump)
#   deploy/content-db.sh status  — таблицы и количество строк
#
# Требует запущенного сервиса db (docker compose up -d db).
set -eu

cd "$(dirname "$0")/.."

MYSQL_HOST="127.0.0.1"
MYSQL_PORT="3307"
MYSQL_USER="inpdev"
MYSQL_PASSWORD="demo-secret-change-me"
MYSQL_DB="inpdev"

export MYSQL_PWD="$MYSQL_PASSWORD"

mysql() {
  command mysql -h "$MYSQL_HOST" -P "$MYSQL_PORT" -u "$MYSQL_USER" "$MYSQL_DB" "$@"
}

cmd="${1:-help}"
case "$cmd" in
  apply)
    echo "==> apply schema"
    mysql < deploy/content_db/schema.sql
    ;;
  seed)
    echo "==> seed from config.toml + content/*.md"
    docker compose --profile build run --rm --entrypoint '' builder \
      python3 /usr/local/bin/content-import.py
    ;;
  reset)
    echo "==> reset (drop + apply + seed)"
    mysql -e "SET FOREIGN_KEY_CHECKS=0;"
    for t in $(mysql -N -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$MYSQL_DB';"); do
      mysql -e "DROP TABLE IF EXISTS \`$t\`;"
    done
    mysql < deploy/content_db/schema.sql
    docker compose --profile build run --rm --entrypoint '' builder \
      python3 /usr/local/bin/content-import.py
    ;;
  dump)
    mysqldump -h "$MYSQL_HOST" -P "$MYSQL_PORT" -u "$MYSQL_USER" "$MYSQL_DB"
    ;;
  restore)
    if [ -z "${2:-}" ]; then
      echo "usage: $0 restore <dump.sql>" >&2; exit 2
    fi
    mysql < "$2"
    ;;
  status)
    mysql -e "SHOW TABLES;"
    for t in $(mysql -N -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$MYSQL_DB';"); do
      n=$(mysql -N -e "SELECT COUNT(*) FROM \`$t\`;")
      printf '%-40s %s\n' "$t" "$n"
    done
    ;;
  *)
    echo "usage: $0 {apply|seed|reset|dump|restore|status}" >&2; exit 2 ;;
esac
