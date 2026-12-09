# Приёмщик заявок inpdev

Статическая форма отправляет `POST /lead.php`. Отдельный скрипт на PHP сохраняет заявку в MySQL и присылает уведомление, если оно настроено.

## Форма

- `name` — имя, required, до 80 символов;
- `contact` — **«Контакты»**: почта, Telegram, номер телефона, required, до 255 символов;
- `message` — суть задачи, required, до 2000 символов;
- `consent` — согласие на обработку данных для ответа, required;
- `website` — honeypot, скрыто от людей, заполненные заявки игнорируются;
- `lead_type` — hidden `it`.

## Файлы

| Файл | Назначение |
|---|---|
| `lead.php` | точка входа no-JS |
| `recall.php` | AJAX-приём + `recall` для телефона |
| `bootstrap.php` | конфиг, PDO, константы |
| `functions.php` | валидация, защита, уведомления, запись в БД |
| `thanks.php`, `error.php` | короткие ответы пользователю |
| `cli.php` | `migrate`, `list`, `export`, `prune`, тестовые команды |
| `config.example.php` | шаблон конфига |
| `config.php` | реальные настройки вне web-root, не в репозитории |

## Ответ после отправки

- телефон + `recall=1` → `Поступит звонок с номера +7 (915) ***-**-91`;
- телефон + `recall=0` → заявка принята без перезвона;
- почта или Telegram → мои почта, Telegram, MAX; без номера телефона;
- остальные контакты → мои контакты без номера телефона.

## Защита

- honeypot `website`;
- `Origin`/`Referer` по allowlist;
- лимит 3 заявки за 10 минут по HMAC-хэшу IP; сырой IP не хранится;
- серверная повторная валидация всех полей, включая `consent`;
- ответы `noindex`, `no-store`;
- SQL-параметры только через PDO prepared statements.

## Настройка

1. `config.example.php` → `$HOME/inpdev-lead/config.php`.
2. Заполнить `db.*`, `secret`, `allowed_origins`, при необходимости `email_to` или Telegram-настройки.
3. `chmod 600 $HOME/inpdev-lead/config.php`.
4. `php cli.php migrate`.
