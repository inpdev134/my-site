# Структура сайта — inpdev.ru

Дата: 2026-12-06. Сайт — одна статическая страница-визитка. Память проекта — `docs/PROJECT-MEMORY.md`, оформление — `docs/DESIGN-tokens.md`.

## 1. Страницы

| Адрес | Шаблон | Содержимое |
|---|---|---|
| `/` | `templates/index.html` | Визитка: герой, обо мне, проекты, код, занятия, музыка, контакты |
| `/404.html` | `templates/404.html` | Страница «Страница не найдена» |

Других страниц нет. `/it/`, `/tutoring/`, `/privacy/`, `/lead.php` должны отдавать 404.

`content/_index.md` — front matter главной: `title`, `description`, `template = "index.html"`.

## 2. Секции главной

1. `#top` — герой: имя, роль, лид, фраза «Делаю проекты и даю частные уроки», кнопки, фото.
2. `#about` — «Обо мне»: 4 абзаца, карточка с датой рождения, национальностью, городом и статусом, факты, чипы технологий.
3. `#projects` — «Проекты»: вводный текст и 4 карточки направлений.
4. `#code` — «Примеры кода»: 3 проекта со ссылками на GitHub.
5. `#lessons` — «Занятия»: 3 карточки аудиторий, формат и кнопка записи.
6. `#music` — «Музыка»: карточка группы «Узоры».
7. `#contacts` — «Контакты»: Telegram, почта, VK, GitHub, локация.

Шапка: бренд `inpdev.`, навигация по якорям, мобильное меню на `<details>`. Подвал: руническая полоса, copyright, самозанятый, ИНН, локация.

## 3. Ключи `config.toml`

Простые ключи в `[extra]`:

- владелец: `owner_name_short`, `owner_name_full`, `birth_date`, `birth_date_iso`, `nationality`, `city`, `city2`, `region`, `location_line`, `legacy`, `inn`, `copyright_year`;
- контакты: `email`, `telegram`, `telegram_label`, `vk_url`, `vk_label`, `github`, `github_label`, `music_url`, `music_label`;
- герой: `hero_kicker`, `hero_role`, `hero_lede`, `hero_tagline`, `hero_cta`, `hero_cta_secondary`;
- секции: `about_kicker`, `about_title`, `about_paragraphs`, `projects_kicker`, `projects_title`, `projects_lede`, `code_kicker`, `code_title`, `code_lede`, `lessons_kicker`, `lessons_title`, `lessons_lede`, `lessons_note`, `music_kicker`, `music_title`, `music_text`, `music_cta`, `contacts_kicker`, `contacts_title`, `contacts_lede`;
- списки: `knows_about`, `social`.

Массивы таблиц: `[[extra.facts]]` (value, label), `[[extra.projects]]` (title, text), `[[extra.code_projects]]` (title, meta, text, url, link_label), `[[extra.lessons]]` (title, text).

`[extra.assets]`: `css`, `favicon`, `og`, `portrait`, `tuning_fork`, `waves`, `waves_marker`, `runes_strip`, `uzory_logo`, `font_heading`, `font_body`.

Порядок TOML: простые ключи и массивы строк — до массивов таблиц.

## 4. SEO и разметка

- title: `Иван Попов — инженер-программист и преподаватель`;
- description: `Попов Иван Николаевич — инженер-программист из Тулы. Разработка и поддержка проектов, частные уроки информатики и программирования.`;
- canonical, OG и Twitter — из `config.base_url` и title/description;
- JSON-LD `@graph`: `WebSite`, `WebPage`, `Person`;
- `Person`: `name`, `alternateName`, `url`, `image`, `jobTitle`, `description`, `birthDate`, `nationality`, `email`, `address`, `knowsAbout`, `sameAs`, `memberOf` (MusicGroup «Узоры»);
- sitemap содержит только `/`;
- `robots.txt` разрешает индексацию и указывает sitemap;
- CSP: `script-src 'none'`, разрешён только JSON-LD.

## 5. Сборка и проверка

```sh
BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder
docker compose up -d --force-recreate site
```

Проверка:

- сборка завершается строкой `built N files`;
- HTTP 200: `/`, `/main.css`, `/sitemap.xml`, `/robots.txt`, `/404.html`;
- HTTP 404: `/it/`, `/tutoring/`, `/privacy/`, `/lead.php`;
- ровно один `h1`, шесть `h2` (секции about/projects/code/lessons/music/contacts), один `main`;
- нет `[ФЕЙК]`, форм, цен, `lead.php`, «Сайт в стадии разработки»;
- JSON-LD парсится как JSON и содержит `WebSite`, `WebPage`, `Person`;
- ширина 360/390 px: `scrollWidth` не больше `innerWidth`, нет элементов за вьюпортом;
- на 1280 px — двухколоночные герой и «Обо мне», навигация видна; на мобильном — меню `<details>`.

## 6. Публикация

```sh
deploy/regru/sync.sh --dry-run --no-build
deploy/regru/sync.sh
```

`sync.sh` собирает сайт, заливает `public/` по SSH с `--delete`, сохраняет `.well-known`, проверяет основные адреса и 404 на старые разделы. Приёмник заявок и Laravel на хостинг больше не заливаются.
