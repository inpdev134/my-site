-- =====================================================================
-- inpdev content database (editable in DataGrip and similar tools)
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- one row: global site settings and contacts
-- pages table: slug, template, meta, body
-- repeating page blocks
-- fact cards (who I am / IT services / tutoring)
-- service cards + list items
-- work steps
-- prices
-- cases / proofs
-- FAQ
-- string lists (stack, formats, social, facts)
-- media (portrait, video poster)
-- lead forms + select options
-- leads (written by lead receivers)

-- ------------------------------------------------------------------
-- 1. site_settings — одна строка, глобальные настройки и контакты
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
  `id` tinyint unsigned NOT NULL DEFAULT 1,
  -- Бренд / владелец
  `name` varchar(100) NOT NULL DEFAULT 'inpdev' COMMENT 'короткое имя бренда (в заголовке, подвале)',
  `owner_name_short` varchar(100) NOT NULL COMMENT 'краткое имя владельца (герой главной)',
  `owner_name_full` varchar(200) NOT NULL COMMENT 'полное ФИО владельца (юридическое, JSON-LD)',
  `legacy` varchar(100) NOT NULL COMMENT 'статус (Самозанятый)',
  `copyright_year` varchar(10) NOT NULL DEFAULT '2026' COMMENT 'год в подвале',
  -- География
  `city` varchar(100) NOT NULL COMMENT 'город',
  `city2` varchar(100) NOT NULL COMMENT 'второй город',
  `region` varchar(100) NOT NULL COMMENT 'область',
  `location_line` varchar(200) NOT NULL COMMENT 'строка локации в блоке контактов',
  -- endpoind заявок
  `lead_endpoint` varchar(100) NOT NULL DEFAULT '/lead.php' COMMENT 'куда POST-ится форма',
  `cancellation` text COMMENT 'правила отмены занятий (тutoring)',
  -- Тексты главной-визитки
  `hero_kicker` varchar(200) NOT NULL COMMENT 'кicker hero',
  `subhead` text NOT NULL COMMENT 'лид под h1 главной',
  `about_text` text NOT NULL COMMENT 'текст «Кто я»',
  `about_music` text NOT NULL COMMENT 'текст карточки «Вне кода»',
  `home_hero_kicker` varchar(200) NOT NULL COMMENT 'статус-строка героя главной',
  `home_hero_role` varchar(200) NOT NULL COMMENT 'роль под h1 главной',
  `home_who_kicker` varchar(100) NOT NULL,
  `home_who_title` varchar(200) NOT NULL,
  `home_who_more` text NOT NULL,
  `home_dirs_kicker` varchar(100) NOT NULL,
  `home_dirs_title` varchar(200) NOT NULL,
  `home_it_title` varchar(100) NOT NULL,
  `home_it_desc` text NOT NULL,
  `home_it_price` varchar(50) NOT NULL,
  `home_tutoring_title` varchar(100) NOT NULL,
  `home_tutoring_desc` text NOT NULL,
  `home_tutoring_price` varchar(50) NOT NULL,
  -- Заголовки секций лендинга IT-услуг (страница /it/)
  `it_hero_kicker` varchar(200) NOT NULL,
  `it_hero_title` varchar(200) NOT NULL,
  `it_hero_lede` text NOT NULL,
  `it_hero_cta` varchar(200) NOT NULL,
  `it_hero_cta_secondary` varchar(200) NOT NULL,
  `it_services_kicker` varchar(100) NOT NULL,
  `it_services_title` varchar(200) NOT NULL,
  `it_services_lead` text NOT NULL,
  `it_steps_kicker` varchar(100) NOT NULL,
  `it_steps_title` varchar(200) NOT NULL,
  `it_cases_kicker` varchar(100) NOT NULL,
  `it_cases_title` varchar(200) NOT NULL,
  `it_prices_kicker` varchar(100) NOT NULL,
  `it_prices_title` varchar(200) NOT NULL,
  `it_prices_note` text NOT NULL,
  `it_faq_kicker` varchar(100) NOT NULL,
  `it_faq_title` varchar(200) NOT NULL,
  `it_cta_title` varchar(200) NOT NULL,
  `it_cta_text` text NOT NULL,
  -- Заголовки секций лендинга наставничества (страница /tutoring/)
  `tutoring_hero_kicker` varchar(100) NOT NULL,
  `tutoring_hero_title` varchar(200) NOT NULL,
  `tutoring_hero_lede` text NOT NULL,
  `tutoring_hero_cta` varchar(200) NOT NULL,
  `tutoring_aud_kicker` varchar(100) NOT NULL,
  `tutoring_aud_title` varchar(200) NOT NULL,
  `tutoring_steps_kicker` varchar(100) NOT NULL,
  `tutoring_steps_title` varchar(200) NOT NULL,
  `tutoring_case_kicker` varchar(100) NOT NULL,
  `tutoring_case_title` varchar(200) NOT NULL,
  `tutoring_prices_kicker` varchar(100) NOT NULL,
  `tutoring_prices_title` varchar(200) NOT NULL,
  `tutoring_prices_note` text NOT NULL,
  `tutoring_faq_kicker` varchar(100) NOT NULL,
  `tutoring_faq_title` varchar(200) NOT NULL,
  `tutoring_cta_title` varchar(200) NOT NULL,
  `tutoring_cta_text` text NOT NULL,
  `home_music_kicker` varchar(100) NOT NULL,
  `home_contacts_kicker` varchar(100) NOT NULL,
  `home_contacts_title` varchar(200) NOT NULL,
  -- Карточка музыки / вне кода
  `music_card_title` varchar(200) NOT NULL,
  `music_card_cta` varchar(100) NOT NULL,
  `music_url` varchar(500) DEFAULT NULL COMMENT 'ссылка на группу (если пусто — секция не рендерится)',
  -- Контакты (пустые значения скрываются шаблонами)
  `telegram` varchar(500) DEFAULT NULL,
  `max_url` varchar(500) DEFAULT NULL COMMENT 'ссылка на профиль MAX',
  `vk_url` varchar(500) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `phone_href` varchar(200) DEFAULT NULL,
  `inn` varchar(20) DEFAULT NULL COMMENT 'ИНН (из раздела «Контакты»; пусто = скрыть)',
  `github` varchar(500) DEFAULT NULL,
  -- UI-строки (могут оставаться пустыми / дефолтными)
  `price_range` varchar(50) DEFAULT NULL,
  `cta_primary` varchar(200) DEFAULT NULL,
  `cta_secondary` varchar(200) DEFAULT NULL,
  `cta_github` varchar(100) DEFAULT NULL,
  `services_intro` text DEFAULT NULL,
  `tutoring_intro` text DEFAULT NULL,
  `tutoring_card_title` varchar(200) DEFAULT NULL,
  `tutoring_card_desc` text DEFAULT NULL,
  `terminal_offstage_cmd` varchar(200) DEFAULT NULL,
  `terminal_offstage_out` varchar(200) DEFAULT NULL,
  -- Видео и портрет
  `video_src` varchar(500) DEFAULT NULL,
  `video_poster` varchar(500) DEFAULT NULL,
  `video_poster_width` int unsigned DEFAULT 1280,
  `video_poster_height` int unsigned DEFAULT 720,
  `portrait_src` varchar(500) DEFAULT NULL,
  `portrait_alt` varchar(200) DEFAULT 'Портрет',
  `portrait_width` int unsigned DEFAULT 960,
  `portrait_height` int unsigned DEFAULT 1200,
  PRIMARY KEY (`id`),
  CONSTRAINT `site_settings_one_row` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Одна строка: глобальные настройки сайта и контакты';

-- ------------------------------------------------------------------
-- 2. pages — страницы сайта
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `slug` varchar(60) NOT NULL COMMENT '"/" для главной, "/it/", "/tutoring/", "/privacy/"',
  `template` varchar(60) NOT NULL COMMENT 'index.html / it.html / tutoring.html / page.html / stub.html',
  `title` varchar(200) NOT NULL COMMENT '<title> / h1',
  `description` varchar(400) DEFAULT NULL COMMENT '<meta description>',
  `robots` varchar(80) DEFAULT NULL COMMENT 'noindex, nofollow (скрыто по умолчанию)',
  `body_md` mediumtext COMMENT 'тело страницы в Markdown (для privacy и др.)',
  `is_published` tinyint unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Страницы: slug, шаблон, мета, тело, флаг публикации';

-- ------------------------------------------------------------------
-- 3. page_blocks — повторяющиеся блоки секций на страницах
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `page_blocks`;
CREATE TABLE `page_blocks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_slug` varchar(60) NOT NULL,
  `code` varchar(60) NOT NULL COMMENT 'hero/about/dirs/music/contacts/services/steps/cases/prices/faq/cta и т.п.',
  `kicker` varchar(200) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `subtitle` varchar(200) DEFAULT NULL,
  `lead` text DEFAULT NULL COMMENT 'короткий вводный абзац',
  `body` text DEFAULT NULL,
  `body_extra` text DEFAULT NULL,
  `note` text DEFAULT NULL,
  `cta_primary` varchar(200) DEFAULT NULL,
  `cta_secondary` varchar(200) DEFAULT NULL,
  `cta_title` varchar(200) DEFAULT NULL,
  `cta_text` text DEFAULT NULL,
  `price_text` varchar(80) DEFAULT NULL,
  `link_url` varchar(300) DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `page_blocks_page_slug` (`page_slug`),
  KEY `page_blocks_code` (`code`),
  CONSTRAINT `page_blocks_page_fk` FOREIGN KEY (`page_slug`) REFERENCES `pages` (`slug`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Блоки секций страниц (код, заголовки, тексты, порядок)';

-- ------------------------------------------------------------------
-- 4. facts — карточки «N лет · что» (кто я / услуги / наставничество)
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `facts`;
CREATE TABLE `facts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_code` varchar(40) NOT NULL COMMENT 'who_facts / it_facts / tutoring_facts',
  `value` varchar(120) NOT NULL COMMENT 'большое выделенное значение',
  `label` varchar(200) NOT NULL COMMENT 'подпись под значением',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `facts_group` (`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Факт-карточки: группа, значение, подпись';

-- ------------------------------------------------------------------
-- 5. services + 6. service_items — карточки услуг и пункты
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `service_items`;
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_code` varchar(40) NOT NULL COMMENT 'it_services (IT-услуги) / services (наставничество)',
  `title` varchar(200) NOT NULL COMMENT 'заголовок карточки',
  `audience` varchar(200) DEFAULT NULL COMMENT 'для кого',
  `price` varchar(80) DEFAULT NULL COMMENT 'цена (строка)',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `services_group` (`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Карточки услуг: группа, заголовок, аудитория, цена';

CREATE TABLE `service_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int unsigned NOT NULL,
  `item` varchar(200) NOT NULL COMMENT 'один пункт списка карточки',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `service_items_service` (`service_id`),
  CONSTRAINT `service_items_service_fk` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Пункты списка внутри карточки услуги';

-- ------------------------------------------------------------------
-- 7. steps — этапы работы
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `steps`;
CREATE TABLE `steps` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_code` varchar(40) NOT NULL COMMENT 'steps_it (IT) / steps (наставничество)',
  `title` varchar(200) NOT NULL,
  `text` text NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `steps_group` (`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Этапы работы: группа, заголовок, текст';

-- ------------------------------------------------------------------
-- 8. prices — цены
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `prices`;
CREATE TABLE `prices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_code` varchar(40) NOT NULL COMMENT 'it / tutoring',
  `name` varchar(200) NOT NULL COMMENT 'название',
  `price` varchar(80) NOT NULL COMMENT 'строка цены ("от 5 000 ₽")',
  `amount_rub` int unsigned DEFAULT NULL COMMENT 'числовая цена для JSON-LD Offer',
  `is_from` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '1 = "от X" (PriceSpecification), 0 = фиксированная',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `prices_group` (`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Цены: группа, название, строка цены, флаг "от"';

-- ------------------------------------------------------------------
-- 9. cases — кейсы / доказательства
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `cases`;
CREATE TABLE `cases` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_code` varchar(40) NOT NULL COMMENT 'it / tutoring',
  `task` text NOT NULL COMMENT 'задача',
  `solution` text NOT NULL COMMENT 'решение',
  `result` text NOT NULL COMMENT 'результат',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `cases_group` (`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Кейсы: задача / решение / результат';

-- ------------------------------------------------------------------
-- 10. faq — часто задаваемые вопросы
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `faq`;
CREATE TABLE `faq` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `scope` varchar(20) NOT NULL COMMENT 'it / tutoring / all',
  `q` varchar(300) NOT NULL COMMENT 'вопрос',
  `a` text NOT NULL COMMENT 'ответ',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `faq_scope` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='FAQ: область, вопрос, ответ';

-- ------------------------------------------------------------------
-- 11. lists + 12. list_items — строковые списки
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `list_items`;
DROP TABLE IF EXISTS `lists`;
CREATE TABLE `lists` (
  `code` varchar(60) NOT NULL COMMENT 'knows_about / it_stack / tutoring_formats / social',
  `title` varchar(200) DEFAULT NULL COMMENT 'заголовок списка (для удобства в DataGrip)',
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Строковые списки: стек, форматы, соцсети';

CREATE TABLE `list_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `list_code` varchar(60) NOT NULL,
  `value` varchar(300) NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `list_items_list` (`list_code`),
  CONSTRAINT `list_items_list_fk` FOREIGN KEY (`list_code`) REFERENCES `lists` (`code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Элементы строковых списков';

-- ------------------------------------------------------------------
-- 13. media — портрет, видео и прочие медиа
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `media`;
CREATE TABLE `media` (
  `code` varchar(60) NOT NULL COMMENT 'portrait / video_poster / og и т.п.',
  `src` varchar(500) NOT NULL,
  `alt` varchar(200) DEFAULT NULL,
  `width` int unsigned DEFAULT NULL,
  `height` int unsigned DEFAULT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Медиа: портрет, постер видео, og-картинка';

-- ------------------------------------------------------------------
-- 14. lead_forms + 15. lead_form_options — настройки форм заявок
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `lead_form_options`;
DROP TABLE IF EXISTS `lead_forms`;
CREATE TABLE `lead_forms` (
  `page_slug` varchar(60) NOT NULL COMMENT '/it/ или /tutoring/',
  `lead_type` varchar(20) NOT NULL COMMENT 'it / tutoring',
  `price_group` varchar(20) NOT NULL COMMENT 'it / tutoring',
  `service_type` varchar(300) NOT NULL COMMENT 'serviceType для JSON-LD',
  `lead` text NOT NULL COMMENT 'вводный текст формы',
  `name_label` varchar(100) NOT NULL,
  `contact_label` varchar(100) NOT NULL,
  `service_label` varchar(100) NOT NULL,
  `services` text NOT NULL COMMENT 'варианты select "Услуга" (JSON-массив строк)',
  `audience_label` varchar(100) DEFAULT NULL COMMENT 'для наставничества',
  `format_label` varchar(100) DEFAULT NULL,
  `message_label` varchar(100) NOT NULL,
  `submit_label` varchar(100) NOT NULL,
  PRIMARY KEY (`page_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Настройки формы заявки на странице';

CREATE TABLE `lead_form_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_slug` varchar(60) NOT NULL,
  `value` varchar(200) NOT NULL COMMENT 'вариант выпадающего списка',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `lead_form_options_page` (`page_slug`),
  CONSTRAINT `lead_form_options_page_fk` FOREIGN KEY (`page_slug`) REFERENCES `pages` (`slug`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Варианты select формы заявки (дубли services)';

-- ------------------------------------------------------------------
-- 16. leads — заявки (пишут PHP / Laravel приёмщики)
-- ------------------------------------------------------------------
DROP TABLE IF EXISTS `leads`;
CREATE TABLE `leads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lead_type` varchar(16) NOT NULL DEFAULT 'it' COMMENT 'it / tutoring',
  `name` varchar(80) NOT NULL,
  `contact` varchar(255) NOT NULL,
  `service` varchar(120) DEFAULT NULL,
  `audience` varchar(120) DEFAULT NULL,
  `format` varchar(16) DEFAULT NULL COMMENT 'online / offline / any',
  `message` text NOT NULL,
  `source` varchar(255) DEFAULT NULL COMMENT 'referer',
  `user_agent` varchar(255) DEFAULT NULL,
  `ip_hash` char(64) NOT NULL COMMENT 'HMAC-SHA256 от IP + секрет, сырой IP не хранится',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `leads_created_at` (`created_at`),
  KEY `leads_lead_type` (`lead_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Заявки с форм (пишут приёмщики)';

SET FOREIGN_KEY_CHECKS = 1;
