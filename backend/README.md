# inpdev — сбор заявок

Небольшой Laravel 12 + MySQL бекенд для заявок. Статический сайт остаётся без JavaScript: обычные HTML-формы отправляют `POST /lead`, nginx проксирует запрос в PHP-FPM, ответ — обычная HTML-страница.

Заявки делятся на две направленности:
- `lead_type=it` — `/lead-it/`, услуги как инженер-программист;
- `lead_type=tutoring` — `/lead-tutoring/`, наставничество и занятия.

## Локальный запуск

```sh
cp .env.example .env          # если файла ещё нет
php artisan key:generate      # если APP_KEY пустой
cd ..
docker compose up -d --build db php site
docker compose exec php php artisan migrate --force
```

Формы доступны на `http://127.0.0.1:8100/lead-it/` и `http://127.0.0.1:8100/lead-tutoring/`; входы также есть в контактах на главной.

## Переменные окружения

Файл `.env` сейчас содержит демонстрационные значения. Перед публикацией замените:

- `APP_KEY` — сгенерировать заново;
- `APP_URL` — `https://inpdev.ru`;
- `APP_ALLOWED_HOSTS` — хосты, с которых разрешена отправка формы;
- `DB_PASSWORD` и `MYSQL_PASSWORD`/`MYSQL_ROOT_PASSWORD` в `docker-compose.yml`;
- `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` — уведомления в Telegram; можно разделить `TELEGRAM_IT_CHAT_ID` и `TELEGRAM_TUTORING_CHAT_ID`;
- `LEAD_EMAIL_TO` — дубль на почту (по умолчанию `MAIL_MAILER=log`, письма идут в лог); можно разделить `LEAD_IT_EMAIL_TO` и `LEAD_TUTORING_EMAIL_TO`.

## Как устроена защита

- CSRF для `/lead` отключён: статическая страница не может вставить токен без JavaScript. Вместо этого проверяется `Origin`/`Referer`, есть скрытая ловушка `website`, лимит 3 заявки с IP за 10 минут и короткие лимиты полей.
- В базу попадают `lead_type`, name/contact/service/audience/format/message, `user_agent`, `source` и `ip_hash` (сырой IP не хранится).
- Уведомления не блокируют ответ пользователю: ошибка Telegram/почты пишется в лог.

## Полезные команды

```sh
docker compose exec php php artisan test
docker compose exec php php artisan leads:export --from=2026-01-01 > leads.csv
docker compose exec php php artisan leads:export --type=tutoring > leads-tutoring.csv
docker compose logs php --tail=50
```

 nginx-сниппет для `/lead` лежит в `deploy/lead-location.conf`; CSP с `form-action 'self'` — в `deploy/headers.conf`.
