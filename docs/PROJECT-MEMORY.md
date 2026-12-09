# Память проекта inpdev.ru

Дата актуализации: 2026-12-08. Сайт — лаконичная статическая визитка + простая форма заявки. Этот файл — контекст для следующих исполнителей. Структура страницы — `docs/SITE-STRUCTURE.md`, оформление — `docs/DESIGN-tokens.md`.

## 1. Владелец

Попов Иван Николаевич, 10.07.1985, Тула. Инженер-программист. Самозанятый, ИНН 7116 0913 1960, чек предоставляет.

- Email: `nevermindwano@yandex.ru`
- Telegram: https://t.me/NevermindWano
- VK: https://vk.ru/nevermind_wano
- MAX profile: https://max.ru/u/f9LHodD0cOJGY3jwvLaNsBL6Axo2sMWfCscUeelxH73saOS0RB1AmPgXtZ0
- MAX channel: https://max.ru/se15263629_biz
- GitHub: https://github.com/inpdev134
- Группа «Узоры»: https://vk.ru/rockuzory

Телефон владельца на сайте не публикуется. Контакты — почта, Telegram, VK, MAX, MAX-канал, GitHub. Отдельно заявку можно оставить формой.

## 2. Что за сайт

Одна страница-визитка без маркетинга. Суть — проекты и частные уроки. Без цен, прайсов, кейсов, отзывов, бейджей «сайт в разработке», `[ФЕЙК]`, лишней воды. Раздел «Кто я и откуда». Единственная ссылка на код — GitHub.

Адрес: https://inpdev.ru/ . Хостинг — shared reg.ru, nginx, PHP 8.2 CGI + MySQL. Сам сайт — статика; форма загружает только собственный маленький JS на первое нажатие; CSP `script-src 'self'`. Заявки принимают `lead.php` (no-JS) и `recall.php` (AJAX + `recall`); CSP `form-action 'self'`.

## 3. Форма заявки

- Коротко: `name`, `contact`, `message`, `consent`; hidden `lead_type=it`; honeypot `website`.
- Первое `submit` лениво загружает `/js/form-loader.js` + `/js/request-form.js`; AJAX `POST /recall.php` со снимком `FormData`; no-JS fallback `POST /lead.php`.
- `contact` — любой контакт: почта, Telegram, номер телефона. В форме поле называется **«Контакты»**.
- `consent` — согласие на обработку данных для ответа; серверная проверка `accepted`-аналогом (`1`, `on`, `yes`, `true`, `y`).
- `POST /lead.php`; `GET /lead.php` → 303 на `/`.
- Ответы `thanks.php` / `error.php`.
- Ответ после отправки зависит от типа `contact` и, для телефона, bool `recall`:
  - **телефон + recall=1** → `Поступит звонок с номера +7 (915) ***-**-91`;
  - **телефон + recall=0** → заявка принята без перезвона;
  - **почта / Telegram** → мои почта, Telegram, MAX; **без номера телефона**;
  - остальные контакты → мои контакты без номера телефона.
- PHP-приёмник `deploy/regru/lead`; в web-root заливаются `lead.php`, `recall.php`, остальное — `$HOME/inpdev-lead`.
- `$HOME/inpdev-lead/config.php` на сервере, `chmod 600`, не в репозитории. `config.example.php` — шаблон. Деплой создаёт `config.php` из примера только если его нет.
- MySQL `leads`; `php cli.php migrate`. Поля заявки пишутся в БД; bool `recall`. Уведомления через `mail()` и/или Telegram, если настроены.
- Защита: Origin/Referer allowlist, honeypot, лимит 3/10 минут по HMAC-хэшу IP; сырой IP не хранится; PDO prepared statements.

## 4. Контент

Единственный источник — `config.toml` + `content/_index.md`. `templates/base.html`, `templates/index.html`, `templates/404.html`, `sass/main.scss`, `static/`.

MySQL/Filament/`backend/` старого конвейера **не участвуют** в сборке сайта. Они оставлены как архив. Не возвращать `content_export.py`. Приём формы на shared-хостинге не требует старого backend-контейнера.

## 5. Сборка

Zola 0.23.6 в Docker.

```sh
cd /home/nevermind/Projects/inpdev134.ru
BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder
```

`deploy/build-site.sh`: очистить `public/`, `zola build`, минификация HTML, `.gz`, `.br`. При падении `public/` пуст. После изменения `deploy/build-site.sh` или `deploy/minify_html.py` пересобрать builder. Локально `docker compose restart site`, предпросмотр http://localhost:8100/ .

## 6. Публикация

```sh
deploy/regru/sync.sh --dry-run --no-build
deploy/regru/sync.sh
```

Каталог `/var/www/u3746102/data/www/inpdev.ru/`. `public/` → web-root, `--delete`, `.well-known` сохраняется. `lead.php`, `bootstrap.php`, `functions.php`, `cli.php`, `thanks.php`, `error.php`, `config.example.php` заливаются; `config.php` не перезаписывается. `deploy/deploy.sh` — архивный VPS-стек, не применять.

**Проверки:** `/`, `/sitemap.xml`, `/robots.txt`, `/main.css`, `/404.html`, `/lead.php GET` — 200; `GET /lead.php` — 303; `POST` с чужим Origin — 403; `/it/`, `/tutoring/`, `/privacy/` — 404. `/lead.php` не должен быть 404. TLS Let’s Encrypt. HTTP→HTTPS и www→apex — только панель reg.ru. Заголовки безопасности shared-хостинга — панель.

**Осталось на стороне панели reg.ru:** проверить `http→https`, `www→apex`, TLS, заголовки. DNS `AAAA` не должен указывать на недоступный IPv6; нужен только корректный `A`, если IPv6 не подтверждён хостингом.

## 7. Бэкап перед переделкой

- git-тег `backup/pre-vizitka-2026-12-06`; ветка `backup-branch/pre-vizitka-2026-12-06`; старый commit `5983081`;
- `/home/nevermind/Projects/backups/inpdev134.ru-pre-vizitka-2026-12-06.tar.gz`;
- `/home/nevermind/Projects/backups/inpdev-db-2026-12-06.sql`;
- `/home/nevermind/Projects/backups/public-pre-vizitka-2026-12-06/`.

Архив tar не включает root-овые `deploy/letsencrypt` и `deploy/certs`. Текущая ветка `master`.

## 8. Факты для текстов

- 26 лет в IT; от «эникея» до архитектора бэкенда и баз данных.
- PHP, PostgreSQL/MySQL, SQL, Docker, Nginx, Linux, Redis, ClickHouse, Python, C#; **инструменты вторичны**; разбираться в любых или создавать свои.
- Для занятий: школьники 9–11 классов, студенты 1–2 курса, взрослые; информатика, программирование, алгоритмы, базы данных; ЕГЭ/ОГЭ; онлайн, Тула, Новомосковск; занятие 60 минут; стоимость по запросу.
- Музыка: группа «Узоры», Тула.

## 9. Правила правки

- Не добавлять цены, отзывы, рейтинги, клиентов, кейсы, `[ФЕЙК]`, маркетинг.
- Не публиковать телефон владельца.
- Не привязывать сайт к отдельным инструментам; наличие архивного `backend/` не влияет на сборку визитки.
- Не добавлять inline-JS, сторонние скрипты, аналитику без CSP и согласия; собственный формовый JS уже включён.
- Не писать «окончил ТулГУ»; образование неоконченное.
- Имя в именительном падеже.
- После правок собирать, проверять локально, заливать `sync.sh`.
