# DESIGN-токены — inpdev.ru

Дата: 2026-12-06. Оформление одной страницы-визитки. Палитра «Сцена» сохранена с прежней версии сайта, но CSS переписан с нуля под новую структуру.

## 1. Палитра

```css
:root {
  --bg:        #0E0A18; /* фон */
  --surface:   #171322; /* карточки */
  --surface-2: #211A30; /* приподнятые поверхности */
  --border:    #332947; /* границы */
  --text:      #F2ECFF; /* основной текст */
  --muted:     #B9A9D4; /* вторичный текст */
  --accent:    #F5B84C; /* янтарь, главный акцент */
  --accent-hi: #FFD07A; /* hover */
  --accent-2:  #FF6B5E; /* коралл, точечно */
  --ok:        #8BD5C7; /* статус */
}
```

Фон: радиальные градиенты `rgba(245,184,76,.09)` и `#24133F` на `--bg`, плюс зерно `static/img/grain.svg` с opacity `0.03`.

## 2. Шрифты

| Роль | Шрифт | Файл |
|---|---|---|
| Заголовки | Onest 700 | `/fonts/onest-700.woff2` |
| Текст | Inter 400/500 | `/fonts/inter-400.woff2`, `/fonts/inter-500.woff2` |
| Надзаголовки, мета | JetBrains Mono 400 | `/fonts/jetbrainsmono-400.woff2` |

`font-display: swap`. Заголовки — с отрицательным tracking, моно — с увеличенным.

## 3. Сетка и ритм

- контейнер: `min(1120px, calc(100% - 48px))`, на мобильном — `calc(100% - 32px)`;
- секции: `padding: clamp(56px, 7vw, 96px) 0`, разделитель — `1px solid var(--border)`;
- герой: две колонки `1.08fr / 0.92fr`, на ширине ≤900 px — одна;
- «Обо мне»: `1.18fr / 0.82fr`, на ≤900 px — одна;
- карточки: `repeat(auto-fit, minmax(230px, 1fr))`;
- контакты: `repeat(auto-fit, minmax(230px, 1fr))`;
- `scroll-margin-top: 88px` у секций с id.

## 4. Классы

| Блок | Классы |
|---|---|
| Каркас | `wrap`, `site-header`, `header-inner`, `site-footer`, `footer-inner`, `footer-meta`, `footer-runes` |
| Бренд | `brand`, `brand-mark`, `brand-dot` |
| Навигация | `nav`, `mobile-menu`, `mobile-menu-panel` |
| Секция | `section`, `section-tight`, `section--surface`, `kicker`, `section-lede`, `section-foot` |
| Герой | `hero`, `hero-grid`, `hero-copy`, `hero-role`, `hero-lede` `hero-actions`, `hero-photo` |
| Кнопки | `btn`, `btn-accent`, `btn-outline` |
| Обо мне | `about-grid`, `about-text`, `profile-card`, `profile-list`, `facts`, `fact`, `chips` |
| Проекты и занятия | `cards`, `card`, `cards-4`, `cards-3` |
| Заявка | `request-form`, `request-form__fields`, `form-field`, `form-field--full`, `form-consent`, `honeypot` |
| Музыка | `music-card`, `music-logo`, `music-body` |
| Контакты | `contacts`, `contacts-place` |
| 404 | `not-found` (body), использует `hero` |

## 5. Ассеты

| Файл | Роль |
|---|---|
| `static/img/uzory-tuning-fork.svg` | знак в шапке, 30×30 |
| `static/img/uzory-runes-strip.svg` | полоса в подвале, opacity `.32` |
| `static/img/uzory-waves.svg` | декор карточки музыки, opacity `.16` |
| `static/img/uzory-waves-marker.svg` | резерв |
| `static/img/grain.svg` | зерно поверх фона |
| `static/img/portrait.webp` | фото 960×1280 |
| `static/img/uzory-logo.webp` | логотип группы 144×144 |
| `static/img/og.jpg` | OG-картинка 1200×630 |
| `static/img/favicon.svg` | иконка |

## 6. Правила

- Без стороннего JS; форма заявки использует собственный ленивый `/js/form-loader.js` + `/js/request-form.js`; мобильное меню — нативный `<details>`.
- Один `h1` на страницу.
- Контраст: текст `--text` на `--bg` и `--surface` — высокий; акцент используется для ссылок и надзаголовков.
- Надзаголовки `kicker` имеют янтарный штрих `kicker::before`.
- Карточки `card` имеют верхнюю акцентную линию `card::before` и hover-подсветку без смены геометрии.
- Проекты используют `cards-4`, занятия — `cards-3`; на мобильном колонки сворачиваются в одну.
- Секции `section--surface` слегка выделены тонким градиентом.
- Фокус: `outline: 2px solid var(--accent); outline-offset: 3px`.
- `prefers-reduced-motion` отключает плавный скролл.
- Без тяжёлых теней и градиентных «маркетинговых» блоков: только тонкие границы и спокойные поверхности.
