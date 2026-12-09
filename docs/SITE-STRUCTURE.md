# Структура сайта — inpdev.ru

Дата: 2026-12-08. Одна статическая страница-визитка + отдельный PHP-приёмник заявок. Память проекта — `docs/PROJECT-MEMORY.md`, оформление — `docs/DESIGN-tokens.md`.

## 1. Страницы

| Адрес | Шаблон | Содержимое |
|---|---|---|
| `/` | `templates/index.html` | Визитка |
| `/404.html` | `templates/404.html` | Страница не найдена |
| `POST /lead.php` | `deploy/regru/lead/lead.php` | Приёмник формы; `GET /lead.php` → 303 на `/` |

На `/` нет других блоков. `/it/`, `/tutoring/`, `/privacy/` должны отдавать 404. `/lead.php` не должен отдавать 404.

`content/_index.md` — front matter главной: `title`, `description`, `template = "index.html"`.

## 2. Секции

1. `#top` — герой: имя, роль, кнопка заявки, фото.
2. `#about` — **«Кто я и откуда»**: краткая биография, дата рождения, город, статус, факты, технологии.
3. `#projects` — **«Проекты»**: 4 короткие карточки.
4. `#lessons` — **«Занятия»**: 3 карточки аудиторий, формат, запись.
5. `#music` — **«Музыка»**: группа «Узоры».
6. `#request` — **«Оставить заявку»**: короткая форма.
7. `#contacts` — **«Контакты»**: Telegram, почта, VK, MAX, MAX-канал, GitHub; локация.

**Единственная ссылка на код — GitHub в «Контактах»**; отдельный раздел с примерами кода удалён.
Подвал: руническая полоса, copyright, самозанятый, ИНН, локация.

## 3. Контент

Единственный источник — `config.toml`. Короткие тексты, без маркетинговых блоков, цен, кейсов, отзывов и `[ФЕЙК]`.

Общие ключи `[extra]`:
- владелец: `owner_name_short`, `owner_name_full`, `birth_date`, `birth_date_iso`, `city`, `city2`, `region`, `location_line`, `legacy`, `inn`, `copyright_year`;
- контакты: `lead_endpoint`, `email`, `telegram`, `telegram_label`, `vk_url`, `vk_label`, `max_url`, `max_channel_url`, `github`, `github_label`, `music_url`, `music_label`;
- герой: `hero_kicker`, `hero_role`, `hero_cta`;
- «Кто я и откуда»: `about_title`, `about_paragraphs`, `facts`, `knows_about`;
- проекты: `projects_kicker`, `projects_title`, `projects_lede`, `projects`;
- занятия: `lessons_kicker`, `lessons_title`, `lessons_lede`, `lessons_note`, `lessons`;
- музыка: `music_kicker`, `music_title`, `music_text`, `music_cta`;
- форма: `request_kicker`, `request_title`, `request_lede`, `request_name`, `request_contact`, `request_message`, `request_consent`, `request_submit`;
- контакты: `contacts_kicker`, `contacts_title`, `contacts_lede`, `social`.

Массивы таблиц: `[[extra.facts]]`, `[[extra.projects]]`, `[[extra.lessons]]`. Порядок TOML: простые ключи — до массивов таблиц.

## 4. Форма заявки

```html
<form method="post" action="/lead.php" accept-charset="UTF-8" data-recall-endpoint="/recall.php">
```

Поля:
- hidden `lead_type` = `it`;
- `name` — required, maxlength 80;
- `contact` — **«Контакты»**, почта, Telegram, номер телефона, required, maxlength 255;
- `message` — суть задачи, required, maxlength 2000;
- `consent` — required checkbox, `value="1"`, согласие на обработку данных для ответа;
- `website` — honeypot, скрыто от людей, `tabindex="-1"`, `autocomplete="off"`.

**JS + AJAX.** На первое `submit` лениво загружается `/js/form-loader.js`, затем `/js/request-form.js`. `form-loader` снимает `FormData` в момент нажатия кнопки `Отправить`. `request-form` отправляет `fetch POST /recall.php`. Без JS работает обычная отправка в `/lead.php`.

**Ответы.** AJAX — JSON; no-JS — `thanks.php` / `error.php`, `noindex,nofollow`. После отправки:
- **телефон** + `recall=1` → `Поступит звонок с номера +7 (915) ***-**-91`;
- **телефон** + `recall=0` → заявка принята без перезвона;
- **почта или Telegram** → мои почта, Telegram, MAX; без номера телефона;
- остальные контакты → мои контакты без номера телефона.

**Телефон + всплывашка.** Если `inpdev_contact_type(contact) === phone` и `recall` ещё не передан, `/recall.php` возвращает `needsRecall`. JS показывает `<dialog>`: `Хотите, чтобы я перезвонил по этому номеру?`, кнопки `Перезвонить` / `Отмена`. Согласие выражается нажатием кнопки; доступна отмена (`Отмена`, `cancel`, `Escape`). Второй AJAX-запрос повторяет все исходные поля + `recall=1` или `recall=0`. Отмена перезвона не отменяет саму заявку. `recall` — bool в MySQL `leads.recall`.

Сервер повторно валидирует поля, включая `consent`; защита — honeypot, Origin/Referer allowlist, лимит 3 заявки за 10 минут по HMAC-хэшу IP. Сырой IP не хранится. `/recall.php` проверяет совпадение с уже существующей заявкой и обновляет `recall`, не создавая дубль; иначе сохраняет новую заявку.

## 5. PHP + MySQL на shared-хостинге

Для формы достаточно PHP + MySQL.

- `lead.php`, `recall.php` — web-root;
- `bootstrap.php`, `functions.php`, `cli.php`, `thanks.php`, `error.php` — `$HOME/inpdev-lead/`;
- `config.php` — `$HOME/inpdev-lead/`, права `600`, не в репозитории; шаблон `config.example.php`;
- `config.php` не перезаписывается деплоем; создаётся из примера только если отсутствует;
- БД: таблица `leads`; создать командой `php cli.php migrate`;
- уведомления: `mail()` и/или Telegram, если настроены; заявка пишется в БД в любом случае.

Подробности — `deploy/regru/lead/README.md`.

## 6. SEO

- title `Иван Попов — инженер-программист`;
- canonical / og:url — `https://inpdev.ru/`;
- JSON-LD `@graph`: `WebSite`, `WebPage`, `Person`;
- `Person`: `name`, `alternateName`, `url`, `image`, `jobTitle`, `description`, `birthDate`, `email`, `address`, `knowsAbout`, `sameAs`, `memberOf` (MusicGroup «Узоры»);
- sitemap — только `/`; robots разрешает индексацию;
- CSP `script-src 'self'`; `form-action 'self'`; JSON-LD + собственный локальный JS; без inline-скриптов и сторонних библиотек.

## 7. Сборка и проверка

```sh
BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder
docker compose restart site
```

Проверка:
- `built N files`;
- HTTP 200 `/`, `/main.css`, `/sitemap.xml`, `/robots.txt`, `/404.html`, `/lead.php GET`;
- HTTP 404 `/it/`, `/tutoring/`, `/privacy/`; `/lead.php` не 404;
- `POST /lead.php` с чужим Origin → 403; honeypot → 200 без записи; ошибки формы → 422;
- `POST /lead.php` с валидными полями → `Заявка принята`; строка в `leads`;
- один `h1`, без `[ФЕЙК]`, цен, `Примеры кода`;
- ширина 360/390 px без горизонтального скролла; на 1280 px — двухколоночные герой и «Кто я».

## 8. Публикация

```sh
deploy/regru/sync.sh --dry-run --no-build
deploy/regru/sync.sh
```

Скрипт заливает `public/`, `lead.php`, PHP-файлы приёмника и `config.example.php`; `public/` синхронизируется с `--delete`, `.well-known` сохраняется. Старый `lead.php`, если он есть, заменяется заново. Не публиковать `config.php`.
