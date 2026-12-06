# Память проекта inpdev.ru

Дата актуализации: 2026-12-06. Сайт переделан в статическую визитку-презентацию. Этот файл — единый контекст для следующих исполнителей. Структура страницы — `docs/SITE-STRUCTURE.md`, оформление — `docs/DESIGN-tokens.md`.

## 1. Владелец

Попов Иван Николаевич, 10.07.1985, русский, Тула. Инженер-программист и преподаватель. Самозанятый, ИНН 7116 0913 1960, чек предоставляет.

- Email: `nevermindwano@yandex.ru`
- Telegram: https://t.me/NevermindWano
- VK: https://vk.ru/nevermind_wano
- GitHub: https://github.com/inpdev134
- Группа «Узоры»: https://vk.ru/rockuzory

Телефон владельца на сайте не публикуется. Контакты — только почта, Telegram, VK, GitHub.

## 2. Что за сайт

Одна страница-визитка без маркетинга: кто такой, чем занимается, примеры кода, частные уроки, музыка, контакты. Никаких цен, прайсов, кейсов, отзывов, форм заявок, бейджей «сайт в разработке» и пометок `[ФЕЙК]`.

Ключевая формулировка: **«Делаю проекты и даю частные уроки.»**

Адрес: https://inpdev.ru/ (корень домена). Хостинг — shared reg.ru, nginx. Сайт полностью статический: HTML, CSS, JSON-LD. JavaScript отсутствует, CSP `script-src 'none'`.

## 3. Контент

Единственный источник — файлы в git:

- `config.toml` — все тексты, контакты, карточки, списки;
- `content/_index.md` — front matter главной (title, description, template);
- `templates/base.html` — каркас, шапка, подвал, SEO, CSP;
- `templates/index.html` — вся страница и JSON-LD;
- `templates/404.html` — страница 404;
- `sass/main.scss` — все стили;
- `static/` — шрифты, изображения, robots.txt.

MySQL, Filament-админка и Laravel-бэкенд больше **не участвуют** в сборке сайта. Они оставлены в репозитории как архив и запускаются только явно:

```sh
docker compose --profile legacy up -d
```

Историческая схема «MySQL → content_export.py → config.toml» отключена. Не возвращать её без явного решения владельца: она перезапишет новую визитку старым контентом.

## 4. Сборка

Zola 0.23.6 в Docker. Системной Zola нет.

```sh
cd /home/nevermind/Projects/inpdev134.ru
BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder
```

Скрипт сборки — `deploy/build-site.sh`: очищает `public/`, запускает `zola build`, минифицирует HTML, копирует результат, делает `.gz` и `.br`. При падении сборки `public/` остаётся пустым — сразу исправлять и пересобирать.

После изменения `deploy/build-site.sh` или `deploy/minify_html.py` нужно пересобрать образ builder:

```sh
docker compose --profile build build builder
```

Локальный предпросмотр: http://localhost:8100/ . Контейнер сайта:

```sh
docker compose up -d --force-recreate site
```

`deploy/nginx.conf` и `deploy/headers.conf` смонтированы в контейнер, пересборка образа сайта для их правок не нужна.

## 5. Публикация

Только `deploy/regru/sync.sh` (rsync по SSH-ключу, `--delete`, защита от пустого `public/`).

```sh
deploy/regru/sync.sh --dry-run --no-build   # репетиция
deploy/regru/sync.sh                        # сборка + заливка
```

Каталог на хостинге: `/var/www/u3746102/data/www/inpdev.ru/`. Скрипт проверяет `/`, `/sitemap.xml`, `/robots.txt`, `/main.css`, `/404.html` и то, что старые `/it/`, `/tutoring/`, `/privacy/`, `/lead.php` отдают 404. `.well-known` сохраняется.

`deploy/deploy.sh` — старый VPS-стек (docker + certbot), для хостинга не применять.

Первый деплой новой визитки выполнен 2026-12-06. Проверки прошли: `/`, `/sitemap.xml`, `/robots.txt`, `/main.css`, `/404.html` — 200; `/it/`, `/tutoring/`, `/privacy/`, `/lead.php` — 404. TLS-сертификат доверенный, срок — около 85 дней.

Осталось на стороне панели reg.ru (из SSH не настраивается): `http://inpdev.ru/` и `https://www.inpdev.ru/` сейчас отдают 200 вместо редиректа на `https://inpdev.ru/`; HTTP→HTTPS и www→apex нужно включить в панели. Заголовки безопасности (CSP и др.) на shared-хостинге тоже задаются панелью, локальный `deploy/headers.conf` на прод не попадает.

## 6. Бэкап перед переделкой

Создан 2026-12-06:

- git-тег и ветка `backup/pre-vizitka-2026-12-06` (старое состояние `master`);
- `/home/nevermind/Projects/backups/inpdev134.ru-pre-vizitka-2026-12-06.tar.gz` — весь каталог, включая `.git` и `public/` (без root-овых `deploy/letsencrypt` и `deploy/certs`);
- `/home/nevermind/Projects/backups/inpdev-db-2026-12-06.sql` — дамп MySQL `inpdev`;
- `/home/nevermind/Projects/backups/public-pre-vizitka-2026-12-06/` — старая сборка.

Новая работа ведётся в ветке `new-site`.

## 7. Что удалено из старого сайта

- разделы `/it/`, `/tutoring/` и страницы услуг;
- цены, кейсы/«примеры задач», FAQ;
- формы заявок и приёмник `lead.php`;
- страница `/privacy/` (персональные данные через формы больше не собираются);
- бейдж «Сайт в стадии разработки» и сноски `[ФЕЙК]`;
- маркетинговые тексты и CTA;
- админка и MySQL из конвейера сборки.

Старые файлы доступны в бэкапе и в ветке `backup/pre-vizitka-2026-12-06`.

## 8. Факты для текстов

- 26 лет в IT: от настройки сетей и «эникея» до микросервисов, CRM, ERP, собственной платформы.
- Работал в «Тулателекоме»; 11 лет — звукорежиссёр в городском культурно-досуговом центре Тулы.
- 2018–2020 — фриланс: Laravel, WordPress, Vue/Nuxt, парсеры, LEMP.
- С 2020 — собственная платформа: мультитенантность, PostgreSQL + ClickHouse, DB-first.
- Учился в ТулГУ на «физике металлов» (не окончил — не писать «окончил»).
- Стек: PHP/Laravel, PostgreSQL/MySQL, SQL, Docker, Nginx, Linux, Redis, ClickHouse, Python, C#, Rust.
- Публичные проекты: `site-backend` (Laravel 11, PHP 8.4, мультидоменный бэкенд), `mmos` (Python, LangGraph, FastAPI, Celery, Tauri/Svelte/Rust), этот сайт (Zola, SCSS, Docker).

## 9. Правила правки

- Не добавлять цены, отзывы, рейтинги, клиентов, кейсы и «фейковые» примеры.
- Не добавлять JavaScript, счётчики и сторонние скрипты без обновления CSP и политики.
- Не публиковать телефон владельца.
- Имя в текстах — в именительном падеже: Tera не склоняет.
- Не писать «окончил ТулГУ»: образование неоконченное.
- Не возвращать `content_export.py` и MySQL в сборку.
- После правок собирать сайт и проверять HTTP локально до заливки.
