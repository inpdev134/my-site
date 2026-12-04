# Структура сайта и контракты — inpdev.ru

Дата: 2026-12-02. Описывает страницы, источники контента, SEO, форму заявки и критерии приёмки. Память проекта — docs/PROJECT-MEMORY.md, дизайн и контракт классов — docs/DESIGN-tokens.md, фейковый контент — docs/FAKE-CONTENT-REGISTRY.md.

## 1. Страницы

| Адрес | Контент | Шаблон | body_class | Состояние |
|---|---|---|---|---|
| / | content/_index.md | templates/index.html | home | Принято (сборка, HTTP, JSON-LD, браузер 390px и 1280px). Фото пока отсутствует — запасная карточка |
| /it/ | content/it/_index.md | templates/it.html | it | Принято (сборка, HTTP, JSON-LD, браузер 390px). Десктоп ≥900px — по CSS-правилам, глазами заказчика |
| /tutoring/ | content/tutoring/_index.md | templates/tutoring.html | tutoring | Принято (сборка, HTTP, JSON-LD, браузер 390px). Десктоп ≥900px — по CSS-правилам, глазами заказчика |
| /privacy/ | content/privacy.md | templates/page.html | пусто | Не менялась |
| /lead/ | нет | нет | нет | Страница удалена, 404 ожидаем. Эндпоинт приёма заявок POST /lead остаётся (nginx → Laravel) |

Корень сайта — content/_index.md (секция Zola). Прежний content/inpdev.md с path="home" и алиасом /home/ удалён, дубль в sitemap исчез.

## 2. Секции страниц

/it/: хлебные крошки → 1 герой (h1, лид, две кнопки, карточка фактов и стек) → 2 услуги (5 карточек it_services + отдельные страницы услуг) → 3 как проходит работа (4 шага steps_it) → 4 примеры задач [ФЕЙК] → 5 цены (4, group=it) → 6 заявка (форма). Якоря: #services, #steps, #cases, #prices, #request. FAQ убран. Отдельные страницы услуг (service.html, noindex,nofollow; `[ФЕЙК]` на придуманные детали, реальные части не помечаются): /it/turnkey/, /it/backend/, /it/db/, /it/servers/, /it/incident/, /it/ai-rework/.

/tutoring/: хлебные крошки → 1 герой → 2 с кем работаю (3 карточки services + отдельные страницы) → 3 как проходят занятия (4 шага steps) → 4 практика [ФЕЙК] → 5 стоимость (2, group=tutoring) → 6 запись (форма). Якори: #audience, #steps, #case, #prices, #request. FAQ убран. Отдельные страницы (service.html, noindex,nofollow; `[ФЕЙК]` на придуманные детали, реальные части не помечаются): /tutoring/ege/, /tutoring/oge/, /tutoring/task-27/, /tutoring/student/, /tutoring/it-choice/, /tutoring/ai-tools/.

Главная-визитка (выполнено): герой (h1, роль, лид, две кнопки, карточка 3 фактов who_facts) → кто я (about_text, home_who_more, фото portrait или запасная карточка без фото) → направления (две карточки-входа на /it/ и /tutoring/) → вне кода (music, только если music_url непуст) → контакты (telegram, VK, почта + служебная строка; ИНН в строке локации; телефон владельца не публиковать) → подвал с рунами. Якоря: #profile, #about, #directions, #music, #contacts.

## 3. Контент-ключи config.toml (секция [extra])

- Общие: name, legacy, city, city2, region, location_line, lead_endpoint, contacts (telegram, max_url, vk_url, email; phone/phone_href в БД не выводятся), github, music_url, copyright_year, inn, cancellation.
- Главная: headline, hero_kicker, subhead, about_text, about_music, music_card_*, home_* (16 ключей: hero_kicker, hero_role, who_kicker, who_title, who_more, dirs_kicker, dirs_title, it_*, tutoring_*, music_kicker, contacts_kicker, contacts_title), who_facts (3), knows_about (15), portrait.
- /it/: it_services (5 карточек + отдельные страницы услуг service.html), steps_it (4), prices (group=it, 4), it_stack, it_facts (3), it_* (заголовки и тексты). cases (`proofs`, `[ФЕЙК]`) публично выводятся как «Примеры задач»; faq остаётся в БД, но не выводится.
- /tutoring/: services (3 карточки), steps (4), prices (group=tutoring, 2), tutoring_formats, tutoring_facts (3), tutoring_* (заголовки и тексты). Данные cases/faq остаются в БД, но публично не выводятся.
- Публичные секции: /it/ — hero, services, steps, cases, prices, request; /tutoring/ — hero, audience, steps, case, prices, request; главная — hero, about, directions, music, contacts.
- Порядок TOML: простые ключи секции — до массивов таблиц ([[extra.*]]); ключ, стоящий после массива таблиц, попадает в его последний элемент.

## 4. Форма заявки

Include templates/partials/lead-form.html, подпись согласия — templates/partials/lead-note.html. method=post, action={{ config.extra.lead_endpoint }} (на своём сервере /lead, nginx → Laravel).

Поля: lead_type (hidden, it или tutoring из page.extra.lead_type / section.extra.lead_type); name (required, maxlength 80); contact (required, 255); service (select из page.extra.services / section.extra.services); audience (только tutoring, 120); format (только tutoring: any, online, offline); message (required, textarea, 2000); consent (required checkbox, value=1, согласие на обработку персональных данных, ссылка на privacy); website (honeypot, tabindex -1, скрыт). Кнопка — page.extra.submit_label / section.extra.submit_label. Бэкенд повторно валидирует `consent` через `accepted`.

## 5. SEO и schema.org

- title и description главной — из pages (section.title / section.description для корня; section.title / section.description для /it/, /tutoring/; page.title / page.description для /privacy/ и отдельных услуг); для главной теперь задаются в pages и переносятся через front matter. canonical и og:url — config.base_url + путь (https://inpdev.ru/ — корень домена); og/twitter — из title и description.
- Ссылки навигации — относительные через nav_root (вычисляется в base.html): на главной ./ , на страницах ../ . SEO-адреса (canonical, og:image, JSON-LD @id) — абсолютные через config.base_url. Ассеты — корневые (/main.css, /img/...).
- JSON-LD /it/: @graph из WebPage, Service (serviceType, areaServed, hasOfferCatalog из цен группы it), ProfessionalService (#business), BreadcrumbList.
- JSON-LD /tutoring/: Service с audience (две EducationalAudience и одна Audience) и ценами группы tutoring.
- JSON-LD главной: WebSite, WebPage, Person, ProfessionalService. Person/ProfessionalService вынесены в partials/schema-person.html и partials/schema-business.html и подключаются на всех страницах.
- JSON-LD: Person.image без двойного слэша; WebPage.mentions вместо hasPart; у ProfessionalService есть priceRange, logo, image и контакты; музыкальная группа вынесена в Person.memberOf, а не в sameAs.
- Видимые хлебные крошки на /it/ и /tutoring/ совпадают с BreadcrumbList.
- Title/description главной берутся из pages (section.title/section.description), а не из config.base.toml. Поле pages.robots экспортируется в `[extra] robots` и выводится meta robots.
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
