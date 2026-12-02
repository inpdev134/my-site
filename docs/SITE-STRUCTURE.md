# Структура сайта и контракты — inpdev.ru

Дата: 2026-12-02. Описывает страницы, источники контента, SEO, форму заявки и критерии приёмки. Память проекта — docs/PROJECT-MEMORY.md, дизайн и контракт классов — docs/DESIGN-tokens.md.

## 1. Страницы

| Адрес | Контент | Шаблон | body_class | Состояние |
|---|---|---|---|---|
| / | content/_index.md | templates/index.html | home | Принято (сборка, HTTP, JSON-LD, браузер 390px и 1280px). Фото пока отсутствует — запасная карточка |
| /it/ | content/it.md | templates/it.html | it | Принято (сборка, HTTP, JSON-LD, браузер 390px). Десктоп ≥900px — по CSS-правилам, глазами заказчика |
| /tutoring/ | content/tutoring.md | templates/tutoring.html | tutoring | Принято (сборка, HTTP, JSON-LD, браузер 390px). Десктоп ≥900px — по CSS-правилам, глазами заказчика |
| /privacy/ | content/privacy.md | templates/page.html | пусто | Не менялась |
| /lead/ | нет | нет | нет | Страница удалена, 404 ожидаем. Эндпоинт приёма заявок POST /lead остаётся (nginx → Laravel) |

Корень сайта — content/_index.md (секция Zola). Прежний content/inpdev.md с path="home" и алиасом /home/ удалён, дубль в sitemap исчез.

## 2. Секции страниц

/it/: 1 герой (h1, лид, две кнопки, карточка фактов и стек) → 2 услуги (3 карточки it_services) → 3 как проходит работа (4 шага steps_it) → 4 кейсы (3, group=it) → 5 цены (4, group=it) → 6 вопросы (scope it или all, 3) → 7 заявка (форма). Якоря: #services, #steps, #cases, #prices, #faq, #request.

/tutoring/: 1 герой → 2 с кем работаю (2 карточки services) → 3 как проходят занятия (4 шага steps) → 4 пример из практики (1, group=tutoring) → 5 стоимость (2, group=tutoring) → 6 вопросы (scope tutoring или all, 6) → 7 запись (форма). Якори: #audience, #steps, #case, #prices, #faq, #request.

Главная-визитка (выполнено): герой (h1, роль, лид, две кнопки, карточка 3 фактов who_facts) → кто я (about_text, home_who_more, фото portrait или запасная карточка без фото) → направления (две карточки-входа на /it/ и /tutoring/) → вне кода (music, только если music_url непуст) → контакты (до 4 каналов, при пустых — служебная строка) → подвал с рунами. Якоря: #profile, #about, #directions, #music, #contacts.

## 3. Контент-ключи config.toml (секция [extra])

- Общие: name, legacy, city, city2, region, location_line, lead_endpoint, contacts (telegram, max_url, vk_url, email, phone, phone_href), github, music_url, copyright_year, inn, cancellation.
- Главная: headline, hero_kicker, subhead, about_text, about_music, music_card_*, home_* (16 ключей: hero_kicker, hero_role, who_kicker, who_title, who_more, dirs_kicker, dirs_title, it_*, tutoring_*, music_kicker, contacts_kicker, contacts_title), who_facts (3), knows_about (13), portrait.
- /it/: it_services (3 карточки), steps_it (4), prices (group=it, 4), proofs (group=it, 3), faq (scope it или all, 3), it_stack, it_facts (3), it_* (заголовки и тексты, 20 ключей).
- /tutoring/: services (2), steps (4), prices (group=tutoring, 2), proofs (group=tutoring, 1), faq (scope tutoring или all, 6), tutoring_formats, tutoring_facts (3), tutoring_* (заголовки и тексты, 21 ключ).
- Теги-фильтры: у каждого [[extra.faq]] — scope (it, tutoring, all); у каждого [[extra.proofs]] — group (it, tutoring); у [[extra.prices]] — group.
- Порядок TOML: простые ключи секции — до массивов таблиц ([[extra.*]]); ключ, стоящий после массива таблиц, попадает в его последний элемент.

## 4. Форма заявки (контракт, не менять)

Include templates/partials/lead-form.html, подпись согласия — templates/partials/lead-note.html. method=post, action={{ config.extra.lead_endpoint }} (на своём сервере /lead, nginx → Laravel).

Поля: lead_type (hidden, it или tutoring из page.extra.lead_type); name (required, maxlength 80); contact (required, 255); service (select из page.extra.services); audience (только tutoring, 120); format (только tutoring: any, online, offline); message (required, textarea, 2000); website (honeypot, tabindex -1, скрыт). Кнопка — page.extra.submit_label.

## 5. SEO и schema.org

- title и description главной — config.title / config.description (front matter _index.md их не использует); разделов — из front matter страницы; canonical и og:url — config.base_url + путь (https://inpdev.ru/ — корень домена); og/twitter — из title и description.
- Ссылки навигации — относительные через nav_root (вычисляется в base.html): на главной ./ , на страницах ../ . SEO-адреса (canonical, og:image, JSON-LD @id) — абсолютные через config.base_url. Ассеты — корневые (/main.css, /img/...).
- JSON-LD /it/: @graph из WebPage, Service (serviceType, areaServed, hasOfferCatalog из цен группы it), ProfessionalService (#business), BreadcrumbList.
- JSON-LD /tutoring/: то же с EducationalService (audience: две EducationalAudience и одна Audience) и ценами группы tutoring.
- JSON-LD главной: Person, ProfessionalService, WebSite, WebPage — пересматривается в задаче T3.
- CSP в base.html: script-src none — допустим только script type=application/ld+json.

## 6. Критерии приёмки (по каталогу public/)

- h1 ровно один на каждой странице; h2 равно числу секций; на лендингах ровно один form.
- Ни одного href на /lead/ и /home/. На разделах: href="../", "../it/", "../tutoring/", "../privacy/". На главной: "./", "./it/", "./tutoring/".
- В шаблонах и SCSS ноль символов ampersand (HTML-энтити запрещены — признак порчи транспорта). В Tera нет оператора плюс: конкатенация через set_global и запятые.
- JSON-LD парсится как JSON и содержит ожидаемые типы.
- Сборка: строка built N files, код выхода 0. HTTP 200 на /, /it/, /tutoring/, /privacy/.
- Ширина 375–390px: нет горизонтального скролла, консоль браузера чистая.

## 7. Сборка, проверка и публикация

cd /home/nevermind/Projects/inpdev134.ru && BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder

Сайт: http://localhost:8100/ . При падении сборки public/ пуст — сайт лежит до исправления. deploy/deploy.sh не запускать.

Минификатор и скрипт сборки вшиты в образ builder (COPY): после правки deploy/minify_html.py или deploy/build-site.sh сначала docker compose --profile build build builder, иначе изменения не попадут в сборку. Минификатор сохраняет закрывающий p перед строчным элементом (иначе цена и кнопка в .dir-card проваливаются в абзац).

Кэширование: локальный nginx отдаёт /main.css с immutable на год (при проверке обходить кэш); на хостинге reg.ru — max-age=45 дней без immutable, дефект не воспроизводится.

Публикация на хостинг (shared-хостинг reg.ru, nginx): deploy/regru/sync.sh — сборка + rsync по SSH-ключу в /var/www/u3746102/data/www/inpdev.ru/ (--delete, защита от пустой public/, curl-проверка). Репетиция: deploy/regru/sync.sh --dry-run --no-build. Без сборки: --no-build. deploy/deploy.sh — деплой VPS-стека (docker, certbot), для хостинга НЕ применять.

Имя владельца: config.extra.owner_name_short (Иван Попов — h1 главной, заглушка stub.html) и config.extra.owner_name_full (Попов Иван Николаевич — JSON-LD Person и ProfessionalService). В шаблонах и front matter имя буквами не писать; тексты формулировать в именительном падеже (Tera не склоняет). deploy/checks читают ожидаемое имя из config.toml.
