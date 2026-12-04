# Память проекта inpdev.ru

Дата: 2026-12-02 (вечер). Этот документ — единый источник контекста для всех исполнителей. Читай его целиком перед любой задачей в репозитории. Структура страниц и контракты — docs/SITE-STRUCTURE.md, дизайн и контракт классов — docs/DESIGN-tokens.md.

## 1. Заказчик

Иван Николаевич Попов (inpdev), Тула. Программист-разработчик, самозанятый. 26 лет в IT (заказчик 41 год): от «эникея» и монтажа ЛВС (Тулателеком, 2002) до крупных и сложных систем (собственная платформа с 2020): микросервисы, CRM для колл-центров, ERP, сервис управления сотнями сайтов, единая БД PostgreSQL + ClickHouse для аналитики, мультитенантность, DB-first (view и хранимые процедуры). 2018–2020 — фриланс: Laravel, WordPress, Vue/Nuxt, парсеры, администрирование LEMP. 2009–2020 — звукорежиссёр МБУК «КДЦ» (Тула): звук, свет, видео для живых выступлений, админ ЛВС, внутренний веб-сервис для театрального фестиваля (2017), самописный синхронизатор света/видео по MIDI/OSC на C#. Образование: ТулГУ, физика металлов (неоконченное). Стек: PHP/Laravel, PostgreSQL/MySQL, Docker, Nginx, Redis, ClickHouse, C#. Музыкант рок-группы «Узоры» (Тула) — https://vk.ru/rockuzory.

Связь: email Nevermindwano@yandex.ru (предпочтительный), VK https://vk.com/nevermind_wano. Телефон владельца не публиковать на сайте и не выводить в schema.org. Если человек оставляет свой номер в `contact`, после отправки заявки показывать `Поступит звонок с номера +7 (915) ***–*6–91`. Не подставлять/менять контакты из резюме или доков без явного указания заказчика.

## 2. Продукт и позиционирование

Личный сайт-визитка + два маркетинговых раздела: «IT-услуги» (/it/: бэкенд, СУБД (PostgreSQL/MySQL), серверы, деплой) и «Наставничество» (/tutoring/: подготовка школьников к ЕГЭ/ОГЭ по информатике, выбор IT-направления, помощь студентам 1–2 курса). Формат: Тула, Новомосковск, онлайн по России. Самозанятый, чек предоставляется.

Решение заказчика (2026-12-02) — ВЫПОЛНЕНО: главная — короткая визитка (кто я с фото, два входа на разделы, музыка, контакты); разделы — полноценные маркетинговые страницы со своим дизайном, SEO и schema.org, форма заявки внизу; надзаголовки и служебные подписи — по-русски; терминал whoami удалён. Адреса разделов: /it/ и /tutoring/, страница /lead/ удалена (эндпоинт POST /lead для приёма заявок остаётся).

Сводка изменений 2026-12-04 (рабочий цикл): общая память заполнена; публичный FAQ убран, но «кейсы» возвращены как «Примеры задач» / «Практика» с явной пометкой [ФЕЙК]; админ-ресурс «Кейсы» переименован в «Примеры задач»; FAQ в БД остаётся, но не выводится. Добавлены отдельные страницы услуг service.html (noindex,nofollow; `[ФЕЙК]` на придуманные детали, реальные части не помечаются); /it/ и /tutoring/ стали секциями с вложенными страницами. JSON-LD: EducationalService заменён на Service; WebPage.hasPart заменён на mentions; Person/ProfessionalService вынесены в partials; добавлены image/logo/priceRange и memberOf для группы «Узоры». SEO: title/description главной вынесены в pages, robots из pages выводится в `[extra] robots`, Telegram — полный URL, контакты дополнены телефоном и ИНН. Цены и тексты выведены на единую матрицу. См. docs/FAKE-CONTENT-REGISTRY.md.

## 3. Дизайн

Палитра «Сцена»: фон #0E0A18, поверхность #171322 / #211A30, граница #332947, текст #F2ECFF, вторичный #B9A9D4, акцент янтарь #F5B84C (hover #FFD07A), коралл #FF6B5E (точечно, не более 5% площади), ok #8BD5C7. Применена в main.scss на трёх селекторах: body.home, body.it, body.tutoring. Шрифты: Onest 700 (заголовки), Inter 400/500 (текст), JetBrains Mono (надзаголовки, номера). Ноль JavaScript (только JSON-LD в script type=application/ld+json; CSP script-src none). Доступность: один h1, aria-labelledby у секций, prefers-reduced-motion.

Айдентика — SVG по логотипу группы «Узоры» (исходник logo.jpeg в корне, в .gitignore): камертон-«У» (static/img/uzory-tuning-fork.svg, в шапке через base.html), волны (uzory-waves.svg), маркер-волна (uzory-waves-marker.svg), руническая полоса (uzory-runes-strip.svg, в подвале). Рок-тема — намёками, без слов «сет-лист/райдер/саундчек» в интерфейсе. Контракт классов лендингов (префикс l-) — раздел 3 в docs/DESIGN-tokens.md.

Язык интерфейса: русский. Английский — только устоявшиеся термины (Telegram, GitHub, PostgreSQL, Docker, IT, API).

## 4. Технологии и конвейер

Генератор Zola 0.23.6 (шаблонизатор Tera), SCSS → main.css, статика. Исходники: templates/ (base, index, it, tutoring, page, stub, partials/), sass/ (main.scss + партиалы _landing, _it, _tutoring через @use), content/*.md (front matter — TOML), config.toml (весь контент в [extra]), static/ (img, fonts). Сборка в public/. Приём лидов — Laravel в backend/ (отдельный контейнер), форма POST на lead_endpoint (/lead через nginx).

СБОРКА — ТОЛЬКО через Docker: cd /home/nevermind/Projects/inpdev134.ru && BUILD_UID=$(id -u) BUILD_GID=$(id -g) docker compose --profile build run --rm builder. Системной zola НЕТ. Скрипт deploy/build-site.sh очищает public/ ДО запуска zola — при падении сборки public/ остаётся ПУСТЫМ, сайт лежит до исправления (случилось дважды за сессию). Собирай сразу после правок, до следующих изменений. Проверка сайта: http://localhost:8100/ (HTTP-порт nginx; https на localhost даёт ERR_CERT_AUTHORITY_INVALID). НЕ запускать deploy/deploy.sh (прод + certbot), НЕ пересобирать образы site/php/db.

ДЕФЕКТ КЭША CSS (только локальный Docker-стек, на хостинге не воспроизводится): локальный nginx отдаёт статику с Cache-Control: public, max-age=31536000, immutable, а имя /main.css не версионировано (deploy/nginx.conf, location ~* статических расширений). На shared-хостинге reg.ru nginx отдаёт main.css с max-age=3888000 (45 дней) без immutable — браузер обновляет CSS обычным обновлением. Для локальной проверки обход: подмена link на /main.css?nocache=timestamp через evaluate. Системное решение (hash в имени файла) не сделано — низкий приоритет, пока прод на хостинге.

БАЗОВЫЙ АДРЕС: config base_url = https://inpdev.ru/ (приведён к корню домена 2026-12-02, префикс /inpdev/ ушёл вместе с секретной зоной). Сайт публичный, отдаётся из корня https://inpdev.ru/. Навигационные ссылки — относительные через nav_root (вычисляется в base.html: ./ на главной, ../ на страницах); SEO-адреса (canonical, og:url, JSON-LD @id) — абсолютные через config.base_url; ассеты — корневые (/main.css, /img/...).

МИНИФИКАТОР HTML (deploy/minify_html.py) вшит в образ inpdev-builder:local командой COPY в Dockerfile.build — правка файла на хосте НЕ действует, пока образ не пересобран: docker compose --profile build build builder (пересборка только builder разрешена; образы site/php/db не трогать). Дефект (починен 2026-12-02): строка re.sub(r"</(?:li|p|td|tr)>", "", html) вырезала ВСЕ закрывающие теги p. В карточках .dir-card после абзаца идёт строчный span цены — браузер не закрывает p перед строчным элементом, цена и кнопка проваливались в абзац, а блочные h3 внутри a пересобирали дерево: на главной «поломались блоки» (первая карточка оставалась без описания и цены, вторая получала чужое). Патч: закрывающий p удаляется только если следующий токен — блочный открывающий тег или закрывающий (регэксп с lookahead); li — только перед li или закрывающим; td/tr — безусловно. На /it/ и /tutoring/ тот же дефект выглядел нормально: там после p идёт блочный тег, и браузер закрывает абзац сам. ПРАВИЛО: после любого изменения deploy/minify_html.py или deploy/build-site.sh — пересобирать builder, иначе изменения не попадут в сборку. Проверка после сборки: в public/index.html перед span class="dir-card__price" стоит закрывающий p; в браузере обе карточки .dir-card имеют одинаковый набор детей (num, h3, p, price, cta), цена вне p.

ИМЯ ВЛАДЕЛЬЦА: единый источник — config.toml [extra]: owner_name_short (Иван Попов) и owner_name_full (Попов Иван Николаевич). В шаблонах, front matter и чеках имя буквами не пишется: git grep по фамилии вне docs находит только config.toml (ключи и SEO-строки title/description). Краткая форма — h1 главной и заглушка stub.html; полная — JSON-LD Person.name и ProfessionalService.name (имя и alternateName выводятся через json_encode). В Tera нет склонения: тексты формулировать так, чтобы имя стояло в именительном падеже (stub.html переписан из родительного). deploy/checks/static.py и dynamic.py читают ожидаемое имя и title из config.toml через tomllib: в образ verify config.toml попадает через COPY в Dockerfile.verify (compose монтирует туда только public/), на хосту берётся из корня репозитория. После правки config.toml или чеков образ verify нужно пересобирать.

Исторические баги, уже починенные: path="" в content/inpdev.md (zola 0.23.6 отвергает пустой path) — устранён переходом на content/_index.md, дубль /home/ исчез из sitemap; lead_endpoint стоял после [[extra.faq]] — перенесён в [extra]; get_url(path=privacy) рендерился в /inpdev/privacy (Laravel-gate) — заменён на относительную privacy/; секретная зона /inpdev с auth_request-гейтом (nginx.conf, backend/routes/web.php, deploy/regru/gate.php и inpdev.htaccess) удалена 2026-12-02 — сайт публичный, хостинг на nginx, .htaccess там не работает.

ПУБЛИКАЦИЯ НА ХОСТИНГ (решение заказчика 2026-12-02): домен inpdev.ru на shared-хостинге reg.ru (server251.hosting.reg.ru, ISPmanager, nginx, PHP 8.2 CGI), вход u3746102@inpdev.ru по SSH-ключу (~/.ssh/id_rsa.pub в authorized_keys, пароль больше не нужен и подлежит смене). Каталог сайта на хостинге — /var/www/u3746102/data/www/inpdev.ru/ (nginx отдаёт его как корень домена). Заливка — ТОЛЬКО скриптом deploy/regru/sync.sh (rsync по SSH, --delete, защита от пустой public/, --dry-run для репетиции, --no-build чтобы не собирать, после заливки curl-проверка четырёх страниц и предупреждение о самоподписанном TLS). Первый деплой выполнен 2026-12-02: 47 файлов, 384 КБ, все страницы 200, canonical https://inpdev.ru/. nginx хостинга сам отдаёт gzip, .gz/.br из сборки Zola не мешают. Открыто: TLS на домене самоподписанный (выдан reg.ru при привязке) — заказчику выпустить сертификат Lets Encrypt в панели; на хостинге НЕТ бэкенда (Laravel), форма POST /lead там не работает — нужно отдельное решение (PHP-приёмщик на хостинге или внешний обработчик).

ОБРАЗ php УСТАРЕЛ: inpdev-php:local собран 2026-12-01 и не содержит backend/routes/web.php (в контейнере /app/routes только api.php и console.php) — локальный POST /lead идёт в старый образ. Пересборка php запрещена правилами проекта без явного указания заказчика. Открытый вопрос.



## 5. Состояние на 2026-12-02 (вечер)

ВЫПОЛНЕНО И ПРИНЯТО ПО ДИСКУ И HTTP: переделка структуры сайта завершена. Корень — content/_index.md (визитка, templates/index.html, 5 секций: герой с фактами, «Кто я» с фото/fallback, два входа-карточки на разделы, «Вне кода», контакты; подвал с рунами). /it/ — templates/it.html, 6 секций, JSON-LD Service + OfferCatalog (4 offers). /tutoring/ — templates/tutoring.html, 6 секций, JSON-LD Service (2 offers, 3 аудитории). Форма — templates/partials/lead-form.html + lead-note.html (honeypot + required consent checkbox; backend валидирует `consent`). base.html: nav_root, камертон в бренде по умолчанию. sass/main.scss 847 → 659 строк (мёртвые классы терминала/старых сеток удалены), партиалы _landing.scss (401 строка, 85 блоков), _it.scss, _tutoring.scss. Сборка built 47 files, exit 0. HTTP 200 на /, /it/, /tutoring/, /privacy/; /lead/ → 404 (ожидаемо). sitemap: /, /it/, /privacy/, /tutoring/.

Визуальная приёмка (браузер Koda, модель не принимает изображения — только computed-стили и дерево доступности): все 3 страницы на 390px со свежим CSS — горизонтального скролла нет, списки без маркеров, все сетки в одну колонку, декоративные водяные знаки скрыты, консоль чистая; главная дополнительно на 1280px — двухколоночные сетки (герой 660+396, «кто я» 374+695, направления 550+550), контейнер 1120. Для /it/ и /tutoring/ на вьюпорте ≥900px прямой замер не снят (эмуляция десктопа в браузере приёмки не применялась к новым вкладкам) — раскладка подтверждена CSS-правилами, но требует одного взгляда заказчика на десктопе.

Закоммичено 2026-12-02 в master вместе с починкой минификатора (deploy/minify_html.py): .gitignore, backend/README.md, config.toml, content/ (добавлены _index.md, it.md; удалены inpdev.md, lead.md; изменена tutoring.md), sass/ (main.scss, новые _landing/_it/_tutoring), templates/ (base.html, index.html; удалён lead.html; новые it.html, tutoring.html, partials/), docs/ (DESIGN-tokens.md обновлён, PROJECT-MEMORY.md, SITE-STRUCTURE.md), 4 SVG в static/img/. Каталог screenshots/ не коммитить.

Открытые вопросы заказчику: (1) TLS на inpdev.ru самоподписанный — выпустить Lets Encrypt в панели reg.ru (SSL-сертификаты → заказать для inpdev.ru и www), иначе браузеры показывают предупреждение; (2) форма заявки на хостинге не работает: нет Laravel-бэкенда, POST /lead некому принимать — нужно решение (PHP-приёмщик на хостинге / внешний обработчик / убрать форму); (3) контакты в config.toml пустые (telegram, email, phone, max_url, vk_url) — блок контактов показывает служебную строку «Контакты скоро появятся»; (4) фото — [extra.portrait] пустой, запасная карточка «Фотография появится позже»; (5) ИНН 000000000000 — заглушка в подвале; (6) proofline «20+ лет в IT · Python, PHP, PostgreSQL, Rust» — ключ больше не используется, можно удалить; (7) meta robots из front matter не рендерится (base.html не читает extra.robots); (8) config.title и config.description содержат форму «Иван Николаевич Попов» — привести к owner_name_full или оставить, решает заказчик; (9) deploy/checks устарели (ожидают /lead/, терминал «Ник: inpdev») — профиль verify упадёт, отдельная задача; (10) образ inpdev-php:local устарел (нет web.php), пересборка требует разрешения заказчика; (11) пароль SSH u3746102 передавался в переписке — сменить в панели reg.ru (вход теперь по ключу).

ЛОКАЛЬНАЯ АДМИНКА КОНТЕНТА (Filament, выполнено 2026-12-02): самописная PHP-админка удалена. Контентом управляет Filament 5 (`/admin`) в отдельном контейнере `admin` (образ `inpdev-admin:local`, PHP 8.4 + intl/zip), nginx проксирует `/admin` и `/livewire` в `admin:9000`, ассеты Filament — из `backend/public` (`/css|/js|/fonts/filament/`). Для панели отдельный CSP `deploy/headers-admin.conf` (Alpine/Livewire требуют `unsafe-inline`/`unsafe-eval`); базовый `headers.conf` с `script-src 'none'` её ломает. Вход: `ADMIN_EMAIL`/`ADMIN_PASSWORD` из `backend/.env`, пользователь создаётся `AdminUserSeeder` (локально `admin@inpdev.local` / `inpdev-admin-2026`). Редактируются site_settings, pages, facts, services/service_items, steps, prices, cases, faq, lists/list_items, media, lead_forms; `service_items`/`list_items` правятся repeater-ом внутри services/lists; `lead_forms.services` — TagsInput, единый источник для выпадающего списка заявки; `leads` не относятся к контенту; мёртвые таблицы `page_blocks` и `lead_form_options` убраны из схемы. Страницы `pages` открываются по короткому ключу home/it/tutoring/privacy (в БД slug со слэшами — переопределены getRouteKey/resolveRouteBindingQuery). Проверено в браузере: вход, списки всех ресурсов, создание/редактирование/удаление факта, сохранение site_settings/services/lists/lead_forms без ошибок Livewire; консоль чистая, непереведённых ключей `filament-*` нет (русские overrides в backend/lang/vendor). После правок контента builder отработал, config.toml/content не изменились неожиданно. Контент локально — MySQL `inpdev` на 127.0.0.1:3307; схема `deploy/content_db/schema.sql`, импорт снимка `content-import.py`, экспорт в сборке `content_export.py`.

КНОПКА ДЕПЛОЯ ИЗ АДМИНКИ (2026-12-03): страница `/admin/deploy` («Настройки → Деплой на хостинг») с кнопками «Залить на хостинг» и «Проверка без заливки (dry-run)». Веб-контейнер не получает SSH-ключ и Docker-сокет: Livewire пишет JSON-заявку `deploy/.deploy-queue/request.json` (volume `./deploy/.deploy-queue:/app/deploy-queue`), а systemd-таймер пользователя `inpdev-deploy-worker.timer` раз в 3 с запускает `deploy/deploy-queue-worker.sh` на хосте. Worker под `flock` забирает заявку, выполняет `deploy/regru/sync.sh` (или `--dry-run`), пишет `status.json` и `last.log`; страница опрашивает их через `wire:poll` и показывает статус/время/код выхода/журнал. Установка — `deploy/deploy-queue-setup.sh` (units в `deploy/systemd/`, включает linger). На хосте нужны Docker, rsync, ssh и ключ `~/.ssh/id_rsa`; в контейнере их нет. Заодно исправлен `sync.sh --dry-run`: удалённый `mkdir` больше не вызывается с `--dry-run`. Проверено в браузере: dry-run и реальный деплой из кнопки завершились exit 0, `all checks passed`, консоль без ошибок; предыдущая правка контента из админки залита.

## 6. Работа с субагентами — обязательные правила

Статус на 2026-12-02 вечер: ВСЕ дочерние исполнители недоступны — запуск frontend, general, delegate и plain-субагента падает на старте с 0 шагов: 403 PermissionDenied на resource-manager.folder/cloud/organization Яндекс Облака (ключ/квота аккаунта, под которым субагенты ходят к провайдеру моделей). Роль developer отключена заказчиком ранее. advisor (другой провайдер) отвечает. До восстановления (проверять одним plain-запуском с командой echo) работу выполнять руководителю самому с явной оговоркой в отчёте; приёмку вести по тем же критериям.

Роли (когда доступны): delegate — рутина в чистом контексте (сборка, проверки, запись файлов), general — сложная независимая работа, frontend — вёрстка/шаблоны, advisor — эскалация после ВТОРОЙ неудачи.

ТРАНСПОРТ: команды субагентам искажаются при передаче. Доказано: heredoc с кириллицей/кавычками получает битый stdin; chr(34) подменялся литеральной кавычкой; знак + подменяется на &; апостроф в русском тексте рвёт bash-строку в одинарных кавычках; символ > после кавычки съедался. Субагенту русский текст в командах не передавать. Собственный транспорт руководителя (run_shell_command) чистый: printf %s со строками в одинарных кавычках, без апострофов в тексте — надёжно; файловый инструмент write_file за границей рабочей зоны (hybrid-backend) отказывает.

ПАТТЕРНЫ РУКОВОДИТЕЛЯ (проверено): замены — python3 с assert count==1 до записи (sed с # в паттерне и test с кириллицей в выводе — ненадёжны); замена диапазона — awk по маркерам-комментариям, не по номерам строк; проверки — В ТОЙ ЖЕ команде, что и запись; после сборки сайт проверять curl по HTTP.

ПРИЁМКА: только по диску (grep/stat/sed -n/curl) и браузеру, не по отчётам субагентов — отчёты трижды давали ложный результат (completed при отсутствии файла). Браузер Koda: модель не принимает изображения — осматривать через evaluate (computed-стили, scrollWidth, getBoundingClientRect) и дерево доступности; CSS кэшируется с immutable — подменять link на /main.css?nocache=timestamp. Эмуляция viewport применяется не ко всем вкладкам — проверять innerWidth в каждом замере.

Сессия субагента умирает по лимиту ~33k токенов: для новых задач запускать чистый контекст. Задачи ставить узко.

## 7. Карта репозитория

templates/base.html — каркас: nav_root (относительная навигация), камертон в block brand_extra, SEO-блоки, CSP (script-src none), block-хуки title/description/canonical/og_*/twitter_*/head_extra/body_class/theme_color/content/footer, meta robots. templates/index.html — визитка (JSON-LD: WebSite, WebPage, Person, ProfessionalService; includes schema partials). templates/it.html — лендинг IT (JSON-LD: WebPage, Service, Person, ProfessionalService, BreadcrumbList). templates/tutoring.html — лендинг наставничества (JSON-LD: WebPage, Service, Person, ProfessionalService, BreadcrumbList). templates/service.html — отдельные страницы услуг. templates/page.html — простая страница (privacy). templates/stub.html — заглушка корня домена, body.stub не трогать. templates/partials/schema-person.html, schema-business.html, lead-form.html (форма, контракт полей) и lead-note.html (согласие). content/_index.md (корень), it/_index.md + вложенные услуги, tutoring/_index.md + вложенные страницы, privacy.md.
sass/main.scss — @use landing/it/tutoring, @font-face, базовая тема графит-бронза, блок главной (тема «Сцена» на body.home/it/tutoring + стили визитки), stub. sass/_landing.scss — общий каркас лендингов (контракт классов l-*). _it.scss, _tutoring.scss — уникальное страниц.
config.toml — весь контент в [extra]: общие ключи, home_*, who_facts, knows_about, social, portrait; it_* (заголовки, тексты), it_services, steps_it, it_stack, it_facts; tutoring_*, services, steps, tutoring_formats, tutoring_facts; prices (group it/tutoring), proofs (group), faq (scope it/tutoring/all); contacts (пустые); assets (пути SVG). Порядок TOML: простые ключи — до массивов таблиц.
docs/PROJECT-MEMORY.md (этот файл), docs/SITE-STRUCTURE.md (страницы, секции, ключи, форма, SEO, критерии), docs/DESIGN-tokens.md (палитра, SVG, контракт классов). backend/ — Laravel приёма лидов и Filament-админка контента (README обновлён). deploy/ — build-site.sh, nginx.conf (дефект кэша — раздел 4), Dockerfile.*, regru/, deploy.sh (НЕ запускать).


## 8. Полный контекст сессии 2026-12-04/2026-12-05 — перед запуском, для новой сессии

### Цель и текущий этап

Сайт inpdev.ru готовится к запуску. Сейчас не публиковать фейковые страницы/примеры на продакшн. Коммит/деплой ранее шёл на reg.ru; но в этом рабочем цикле фейковый контент добавлен локально, помечен и не должен заливаться на прод до замены.

### Пользовательские решения после анализа Яндекс-SEO

- Блог будет. Будет Telegram-канал и канал в MAX. Позже. Не подключать сейчас.
- Яндекс.Метрика и Яндекс.Вебмастер подключатся, когда сайт доведён до ума. Не добавлять скрипты Метрики сейчас без обновления CSP и политики обработки данных.
- `http→https`, `www→apex`, `301`, чистый `https://inpdev.ru`, сделают перед запуском.
- «Нет отдельных страниц под услуги»: делаем отдельные страницы. Пока наполнить фейковым контентом, всё фейковое явно отмечать.
- Слово «кейсы» заменяем на нормальное русское: «Примеры задач» / «Примеры решений» / «Практика». Реальные примеры позже. Пока фейки явно помечать.
- Кейсы будут позже. Пока фейки можно накидывать, но явно отмечать `[ФЕЙК]`.
- Статьи/блог будут позже. Не писать от имени пользователя.
- Отзывов пока нет, пользователь только начинает деятельность. Не выдумывать отзывы/рейтинги/AggregateRating. Максимальная честность.
- Со всем остальным пользователь согласен.
- «занеси в общую память всё сказанное тобой и мной. Ну по уму, чтобы ии-агент сразу въехал в тему в новой сессии».

### Факты о заказчике / сайте

- Заказчик: Попов Иван Николаевич, inpdev, Тула. Программист-разработчик, **самозанятый**, не ИП. ИНН 7116 0913 1960. Самозанятый предоставляет чек. Статус подтверждён пользователем.
- Стаж **26 лет в IT**. Публично убрана пометка «с 15 лет». Упоминание о том, что пользователю 41 год, остаётся только во внутренней памяти; не обязательно выводить на сайт.
- Упоминание об автобизнесе убрано полностью. Текущая формулировка: **«26 лет в IT. От настройки сетей и эникея до крупных и сложных систем: микросервисов, баз данных, интеграций и продакшен-инфраструктуры.»** Карточка фактов: **«26 лет · в IT — от эникея до крупных и сложных систем»**.
- `PostgreSQL` как отдельное главное слово/бренд продвижения убрать из title/description/H1. Пользователю не принципиальна конкретная СУБД; в основном опыт PostgreSQL/MySQL. Публично использовать `СУБД`, `SQL`, и при необходимости `СУБД (PostgreSQL, MySQL)`. schema `knowsAbout` может содержать PostgreSQL/MySQL, но не сводить услугу только к PostgreSQL.
- `it_prices_note` принципиальная позиция заказчика: цена и сосредоточенность зависят от того, что за проект. Для социально значимых проектов — медицина, образование, культура, наука, общественное благо — самые низкие цены, приоритет и время. Условно больницы — дёшево, не покладая рук. Обычные коммерческие — базовая цена. Продажи, финансы, маркетинг, финтех, быстрые проекты — повышенная цена, минимальный приоритет. Не формулировать это как враждебное `«мусорные проекты»`, если можно сказать `проекты ради быстрой выгоды`. Не обещать спустя рукава; сказать про приоритет/тариф.
- FAQ не нужен по решению заказчика; таблица `faq` остаётся, публичный блок FAQ не выводится. `FAQPage` schema не добавлять.
- «Кейсы» слово заменено; в БД таблица `cases`, но публично `proofs` и секция `Примеры задач`.

### Текущая структура

- `/`, `/it/`, `/tutoring/`, `/privacy/`.
- `/it/` и `/tutoring/` — секции Zola. Контент: `content/it/_index.md`, `content/tutoring/_index.md`.
- Отдельные страницы услуг `templates/service.html`, `noindex,nofollow`; `[ФЕЙК]` ставится на придуманные детали, реальные части не помечаются.
- Форма заявки на `/it/`, `/tutoring/`, POST `/lead.php`, Laravel `/lead`, production standalone PHP. `lead_type`, `consent`, honeypot. В `pages.robots` robots выводится как `[extra] robots`.
- `docs/PROJECT-MEMORY.md`, `docs/SITE-STRUCTURE.md`, `docs/DESIGN-tokens.md`, `docs/FAKE-CONTENT-REGISTRY.md`.

### Фейковый контент — жёсткое правило

**Любой фейковый контент явно отмечать `[ФЕЙК]` и добавлять в `docs/FAKE-CONTENT-REGISTRY.md`.** Видимые `[ФЕЙК]` получают CSS-тултип/`aria-label`, нативный `<button type="button">`, `title`, `*`, видимая сноска: `Фейковая заглушка: контент сгенерирован нейросетью для примера и будет заменён реальными данными.` На сайте показывается `Сайт в стадии разработки` (`.site-dev-badge`). Публичные фейковые страницы `noindex,nofollow`. Перед запуском все фейковые тексты/примеры/цены/ссылки заменить на реальные и удалить `[ФЕЙК]`. Не коммитить выдуманные отзывы, рейтинги, кейсы, метрики, клиентов. Демонстрационный текст не является подтверждением результата.

### SEO-анализ Яндекса, принятые выводы

- Статика без JS, быстрый вес, `robots`, sitemap, canonical, `lang`, `h1`, mobile, `robots=noindex` для фейков.
- title/description короткие, город/запрос/бренд. Текущие title примерно 45–55, description 110–138.
- `/it/` хаб + отдельные услуги. `/tutoring/` хаб + отдельные страницы. Блог позже.
- Локальный SEO Тула/Новомосковск/Тульская область/Россия/онлайн. `ProfessionalService` + `LocalBusiness`, `areaServed`, contacts, `taxID`, `legalName`.
- `Person`: `name`, `alternateName`, `jobTitle`, `knowsAbout`, `sameAs`, `image`, `worksFor`, `memberOf`. `ProfessionalService`: `name`, `legalName`, `founder`, `areaServed`, `address`, `email`, `image`, `logo`, `priceRange`, `sameAs`.
- `WebSite`, `WebPage`, `BreadcrumbList`, `Service`, `OfferCatalog`, `Offer`, `priceCurrency=RUB`, `price`, `minPrice`, `availability`, `url`, `provider`. `WebPage.hasPart` не использовать; `mentions`/`about`.
- `EducationalService` невалиден; `/tutoring/` `Service`. `Course` optional, но сейчас не нужно. `FAQPage` не добавлять. `AggregateRating`/`Review` без реальных отзывов не добавлять.
- `schema.org` валиден синтаксически; перед запуском проверить валидатором Яндекса.
- `noindex,nofollow` фейковых страниц; не заливать прод до замены. sitemap чистить.
- `priceRange` поправить перед запуском: `от 1 500 до 50 000 ₽` или честный `от 1 500 ₽`.
- `lastmod` в sitemap optional. `meta keywords` не нужны. `hreflang` не нужен без английской версии.
- HTTP/HTTPS/www duplicates, 301, HSTS, verification, Яндекс.Вебмастер/Метрика — перед запуском, пользователь подключит.
- Сейчас не проверяли позиции/индекс Яндекса/внешние ссылки/настройки reg.ru.

### Текстовые решения

- FAQ убран. Кейсы/примеры — позже реальные; пока фейк помечен.
- Обязательный `consent` checkbox в форме. `name=consent value=1 required`, ссылка на privacy. Серверная валидация Laravel `accepted` + production PHP `in_array`.
- `lead-note.html` больше не говорит «нажимая кнопку вы соглашаетесь», а ссылает на политику.
- `privacy` обновлена: самозанятый, ИНН, оператор, цели, правовое основание, сроки, IP-хэш, Telegram/почта, cookie/аналитика упомянуты, права/отзыв/удаление, контакт. Перед Метрикой править.
- `PostgreSQL` в title/description убрать; `СУБД` + `PostgreSQL/MySQL` по необходимости. `EducationalService` → `Service`. `Кейсы` → `Примеры задач`.
- `about_text` убраны `с 15 лет`, автобизнес.

### Техника

- Источник истины MySQL `inpdev`, 127.0.0.1:3307. Сборка `content-export.py` перезаписывает `config.toml`, `content/*`. Правки файлов без БД могут затереться.
- `deploy/build-site.sh`, `docker compose --profile build run --rm builder`, после изменения `content_export.py` пересобирать builder.
- Production `deploy/regru/sync.sh`, не `deploy/deploy.sh`. Не заливать фейковые страницы.
- CSP `script-src 'none'`, JSON-LD. `CSP` production headers. `X-Content-Type-Options`, `Referrer-Policy`, `frame-ancestors`.
- `pages.robots` экспортируется в `[extra] robots`, base выводит `meta robots`.
- `nav_root` поддерживает вложенные страницы `../`/`../../`.
