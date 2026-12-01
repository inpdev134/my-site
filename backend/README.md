# inpdev — сбор заявок

Небольшой Laravel 12 + MySQL бекенд для формы на главной странице. Статический сайт остаётся без JavaScript: форма обычным `POST` уходит на `/lead`, nginx проксирует запрос в PHP-FPM, ответ — обычная HTML-страница.

## Локальный запуск

```sh
cp .env.example .env          # если файла ещё нет
php artisan key:generate      # если APP_KEY пустой
cd ..
docker compose up -d --build db php site
docker compose exec php php artisan migrate --force
```

Форма доступна на `http://127.0.0.1:8100/#contacts`.

## Переменные окружения

Файл `.env` сейчас содержит демонстрационные значения. Перед публикацией замените:

- `APP_KEY` — сгенерировать заново;
- `APP_URL` — `https://inpdev.ru`;
- `APP_ALLOWED_HOSTS` — хосты, с которых разрешена отправка формы;
- `DB_PASSWORD` и `MYSQL_PASSWORD`/`MYSQL_ROOT_PASSWORD` в `docker-compose.yml`;
- `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` — уведомления в Telegram;
- `LEAD_EMAIL_TO` — дубль на почту (по умолчанию `MAIL_MAILER=log`, письма идут в лог).

## Как устроена защита

- CSRF для `/lead` отключён: статическая страница не может вставить токен без JavaScript. Вместо этого проверяется `Origin`/`Referer`, есть скрытая ловушка `website`, лимит 3 заявки с IP за 10 минут и короткие лимиты полей.
- В базу попадают только name/contact/service/message, `user_agent`, `source` и `ip_hash` (сырой IP не хранится).
- Уведомления не блокируют ответ пользователю: ошибка Telegram/почты пишется в лог.

## Полезные команды

```sh
docker compose exec php php artisan test
docker compose exec php php artisan leads:export --from=2026-01-01 > leads.csv
docker compose logs php --tail=50
```

 nginx-сниппет для `/lead` лежит в `deploy/lead-location.conf`; CSP с `form-action 'self'` — в `deploy/headers.conf`.
