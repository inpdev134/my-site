# Приёмщик заявок inpdev (standalone PHP, без Laravel)

На shared-хостинге reg.ru нет Laravel-бэкенда, поэтому заявки с форм `/it/` и `/tutoring/`
принимает отдельный скрипт на PHP 8.2.

## Архитектура

- `lead.php` — тонкая точка входа в web-root (`/var/www/u3746102/data/www/inpdev.ru/lead.php`).
- Весь код, конфиг, логи и SQLite/БД — в `$HOME/inpdev-lead/` (вне web-root, не отдаётся по HTTP).
- Хранилище заявок — MySQL (таблица `leads`, схема совпадает с Laravel).
- Уведомления — Telegram (curl) + `mail()`; если токены пустые, заявка всё равно пишется в БД.

## Файлы

| Файл | Место | Назначение |
|------|-------|------------|
| `lead.php` | web-root | точка входа (`POST /lead.php`) |
| `bootstrap.php` | `$HOME/inpdev-lead/` | конфиг, PDO, константы |
| `functions.php` | `$HOME/inpdev-lead/` | валидация, лимиты, уведомления |
| `cli.php` | `$HOME/inpdev-lead/` | CLI: migrate, list, export, prune, test-* |
| `thanks.php`, `error.php` | `$HOME/inpdev-lead/` | HTML-ответы |
| `config.example.php` | репозиторий | шаблон конфига |

## Конфигурация

1. Скопируйте `config.example.php` → `$HOME/inpdev-lead/config.php`.
2. Пропишите реальные `db.*`, `secret` и `allowed_origins`.
3. `chmod 600 $HOME/inpdev-lead/config.php`.
4. Создайте таблицу: `php cli.php migrate` (под нужной версией PHP, например `/opt/php/8.2/bin/php`).

`config.php` в репозиторий не коммитится (`.gitignore`).

## Защита

- honeypot-поле `website` — молча игнорируется;
- обязательный checkbox `consent` + повторная валидация согласия на сервере;
- `Origin`/`Referer` по allowlist (`allowed_origins`);
- лимит 3 заявки за 10 минут по HMAC-хэшу IP (сырой IP не хранится);
- ответы с `no-store`, `noindex`, `X-Robots-Tag`.

## Локальная разработка

На своём сервере форма уходит в Laravel (`POST /lead` и `POST /lead.php` через `deploy/lead-location.conf` → php-fpm).
