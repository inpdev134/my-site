#!/usr/bin/env python3
"""Одноразовый импорт текущего контента (config.toml + content/*.md) в content DB.

Читает текущий config.toml и content/*.md (Zola front matter с разделителем +++),
разбирает и вставляет/обновляет строки в deploy/content_db/schema.sql.

Запуск (локально, в сборщике):
    docker compose --profile build run --rm builder \
        python3 /usr/local/bin/content-import.py
"""
import os
import re
import sys
import tomllib
from pathlib import Path

import pymysql

ROOT = Path(os.getenv("CONTENT_ROOT", ""))
if not ROOT.exists() or not (ROOT / "config.toml").exists():
    ROOT = Path(__file__).resolve().parents[2]
CONFIG = ROOT / "config.toml"
CONTENT = ROOT / "content"

DB = dict(
    host=os.getenv("DB_HOST", "127.0.0.1"),
    port=int(os.getenv("DB_PORT", "3307")),
    user=os.getenv("DB_USERNAME", "inpdev"),
    password=os.getenv("DB_PASSWORD", "demo-secret-change-me"),
    database=os.getenv("DB_DATABASE", "inpdev"),
    charset="utf8mb4",
    autocommit=True,
)


def connect():
    return pymysql.connect(**DB)


def parse_content_md(path: Path):
    """Возвращает (front_matter_dict, body_str) для файла с разделителем +++."""
    text = path.read_text(encoding="utf-8")
    m = re.match(r"^\+\+\+\n(.*?)\n\+\+\+\n(.*)$", text, re.S)
    if not m:
        return {}, text
    fm = tomllib.loads(m.group(1))
    return fm, m.group(2).strip()


def extra_value(cfg_extra, key, default=None):
    return cfg_extra.get(key, default)


def main() -> int:
    cfg = tomllib.loads(CONFIG.read_text(encoding="utf-8"))
    extra = cfg.get("extra", {})

    conn = connect()
    cur = conn.cursor()

    def sql(query, params=()):
        # executemany для списка строк, execute — для одной
        if isinstance(params, (list, tuple)) and params and isinstance(params[0], (list, tuple)):
            cur.executemany(query, params)
        else:
            cur.execute(query, params)
        return cur

    # --------------------------------------------------------------- site_settings
    s = {
        "name": extra.get("name", "inpdev"),
        "owner_name_short": extra.get("owner_name_short", ""),
        "owner_name_full": extra.get("owner_name_full", ""),
        "legacy": extra.get("legacy", ""),
        "copyright_year": extra.get("copyright_year", "2026"),
        "city": extra.get("city", ""),
        "city2": extra.get("city2", ""),
        "region": extra.get("region", ""),
        "location_line": extra.get("location_line", ""),
        "lead_endpoint": extra.get("lead_endpoint", "/lead.php"),
        "cancellation": extra.get("cancellation", ""),
        "hero_kicker": extra.get("hero_kicker", ""),
        "subhead": extra.get("subhead", ""),
        "about_text": extra.get("about_text", ""),
        "about_music": extra.get("about_music", ""),
        "home_hero_kicker": extra.get("home_hero_kicker", ""),
        "home_hero_role": extra.get("home_hero_role", ""),
        "home_who_kicker": extra.get("home_who_kicker", ""),
        "home_who_title": extra.get("home_who_title", ""),
        "home_who_more": extra.get("home_who_more", ""),
        "home_dirs_kicker": extra.get("home_dirs_kicker", ""),
        "home_dirs_title": extra.get("home_dirs_title", ""),
        "home_it_title": extra.get("home_it_title", ""),
        "home_it_desc": extra.get("home_it_desc", ""),
        "home_it_price": extra.get("home_it_price", ""),
        "home_tutoring_title": extra.get("home_tutoring_title", ""),
        "home_tutoring_desc": extra.get("home_tutoring_desc", ""),
        "home_tutoring_price": extra.get("home_tutoring_price", ""),
        # IT-лендинг
        "it_hero_kicker": extra.get("it_hero_kicker", ""),
        "it_hero_title": extra.get("it_hero_title", ""),
        "it_hero_lede": extra.get("it_hero_lede", ""),
        "it_hero_cta": extra.get("it_hero_cta", ""),
        "it_hero_cta_secondary": extra.get("it_hero_cta_secondary", ""),
        "it_services_kicker": extra.get("it_services_kicker", ""),
        "it_services_title": extra.get("it_services_title", ""),
        "it_services_lead": extra.get("it_services_lead", ""),
        "it_steps_kicker": extra.get("it_steps_kicker", ""),
        "it_steps_title": extra.get("it_steps_title", ""),
        "it_cases_kicker": extra.get("it_cases_kicker", ""),
        "it_cases_title": extra.get("it_cases_title", ""),
        "it_prices_kicker": extra.get("it_prices_kicker", ""),
        "it_prices_title": extra.get("it_prices_title", ""),
        "it_prices_note": extra.get("it_prices_note", ""),
        "it_faq_kicker": extra.get("it_faq_kicker", ""),
        "it_faq_title": extra.get("it_faq_title", ""),
        "it_cta_title": extra.get("it_cta_title", ""),
        "it_cta_text": extra.get("it_cta_text", ""),
        # Лендинг наставничества
        "tutoring_hero_kicker": extra.get("tutoring_hero_kicker", ""),
        "tutoring_hero_title": extra.get("tutoring_hero_title", ""),
        "tutoring_hero_lede": extra.get("tutoring_hero_lede", ""),
        "tutoring_hero_cta": extra.get("tutoring_hero_cta", ""),
        "tutoring_aud_kicker": extra.get("tutoring_aud_kicker", ""),
        "tutoring_aud_title": extra.get("tutoring_aud_title", ""),
        "tutoring_steps_kicker": extra.get("tutoring_steps_kicker", ""),
        "tutoring_steps_title": extra.get("tutoring_steps_title", ""),
        "tutoring_case_kicker": extra.get("tutoring_case_kicker", ""),
        "tutoring_case_title": extra.get("tutoring_case_title", ""),
        "tutoring_prices_kicker": extra.get("tutoring_prices_kicker", ""),
        "tutoring_prices_title": extra.get("tutoring_prices_title", ""),
        "tutoring_prices_note": extra.get("tutoring_prices_note", ""),
        "tutoring_faq_kicker": extra.get("tutoring_faq_kicker", ""),
        "tutoring_faq_title": extra.get("tutoring_faq_title", ""),
        "tutoring_cta_title": extra.get("tutoring_cta_title", ""),
        "tutoring_cta_text": extra.get("tutoring_cta_text", ""),
        "home_music_kicker": extra.get("home_music_kicker", ""),
        "home_contacts_kicker": extra.get("home_contacts_kicker", ""),
        "home_contacts_title": extra.get("home_contacts_title", ""),
        "music_card_title": extra.get("music_card_title", ""),
        "music_card_cta": extra.get("music_card_cta", ""),
        "music_url": extra.get("music_url") or None,
        "telegram": extra.get("telegram") or None,
        "max_url": extra.get("max_url") or None,
        "vk_url": extra.get("vk_url") or None,
        "email": extra.get("email") or None,
        "phone": extra.get("phone") or None,
        "phone_href": extra.get("phone_href") or None,
        "inn": extra.get("inn") or None,
        "github": extra.get("github") or None,
        "price_range": extra.get("price_range") or None,
        "cta_primary": extra.get("cta_primary") or None,
        "cta_secondary": extra.get("cta_secondary") or None,
        "cta_github": extra.get("cta_github") or None,
        "services_intro": extra.get("services_intro") or None,
        "tutoring_intro": extra.get("tutoring_intro") or None,
        "tutoring_card_title": extra.get("tutoring_card_title") or None,
        "tutoring_card_desc": extra.get("tutoring_card_desc") or None,
        "terminal_offstage_cmd": extra.get("terminal_offstage_cmd") or None,
        "terminal_offstage_out": extra.get("terminal_offstage_out") or None,
        "video_src": extra.get("video", {}).get("src") if isinstance(extra.get("video"), dict) else None,
        "video_poster": extra.get("video", {}).get("poster") if isinstance(extra.get("video"), dict) else None,
        "video_poster_width": extra.get("video", {}).get("poster_width", 1280) if isinstance(extra.get("video"), dict) else 1280,
        "video_poster_height": extra.get("video", {}).get("poster_height", 720) if isinstance(extra.get("video"), dict) else 720,
        "portrait_src": None,
        "portrait_alt": extra.get("portrait", {}).get("alt", "Портрет") if isinstance(extra.get("portrait"), dict) else "Портрет",
        "portrait_width": extra.get("portrait", {}).get("width", 960) if isinstance(extra.get("portrait"), dict) else 960,
        "portrait_height": extra.get("portrait", {}).get("height", 1200) if isinstance(extra.get("portrait"), dict) else 1200,
    }
    cols = ", ".join(f"`{k}`" for k in s)
    vals = ", ".join("%s" for _ in s)
    upd = ", ".join(f"`{k}`=VALUES(`{k}`)" for k in s)
    sql(
        f"INSERT INTO `site_settings` (`id`, {cols}) VALUES (1, {vals}) "
        f"ON DUPLICATE KEY UPDATE {upd}",
        tuple(s.values()),
    )

    # ---------------------------------------------------------------- pages
    sql("DELETE FROM `pages`")
    page_rows = []
    for p in sorted(CONTENT.glob("*.md")):
        fm, body = parse_content_md(p)
        slug = "/" if p.name == "_index.md" else "/" + p.stem + "/"
        page_rows.append((
            slug,
            fm.get("template", "page.html"),
            fm.get("title", p.stem),
            fm.get("description"),
            fm.get("extra", {}).get("robots"),
            body,
            1,
        ))
    sql(
        "INSERT INTO `pages` (`slug`,`template`,`title`,`description`,`robots`,`body_md`,`is_published`) "
        "VALUES (%s,%s,%s,%s,%s,%s,%s)",
        page_rows,
    )

    # ---------------------------------------------------------------- facts
    sql("DELETE FROM `facts`")
    fact_rows = []
    for group, key in (
        ("who_facts", "who_facts"),
        ("it_facts", "it_facts"),
        ("tutoring_facts", "tutoring_facts"),
    ):
        for i, f in enumerate(extra.get(key, [])):
            fact_rows.append((group, f.get("value", ""), f.get("label", ""), i))
    sql(
        "INSERT INTO `facts` (`group_code`,`value`,`label`,`sort_order`) VALUES (%s,%s,%s,%s)",
        fact_rows,
    )

    # ------------------------------------------------------------- services + items
    sql("DELETE FROM `service_items`")
    sql("DELETE FROM `services`")
    service_rows, item_rows = [], []
    sid_counter = 1
    for group, key in (("it_services", "it_services"), ("services", "services")):
        for svc in extra.get(key, []):
            service_rows.append((
                sid_counter, group, svc.get("title", ""), svc.get("audience"),
                svc.get("price"), len(service_rows),
            ))
            for j, item in enumerate(svc.get("items", [])):
                item_rows.append((sid_counter, item, j))
            sid_counter += 1
    sql(
        "INSERT INTO `services` (`id`,`group_code`,`title`,`audience`,`price`,`sort_order`) "
        "VALUES (%s,%s,%s,%s,%s,%s)",
        service_rows,
    )
    sql(
        "INSERT INTO `service_items` (`service_id`,`item`,`sort_order`) VALUES (%s,%s,%s)",
        item_rows,
    )

    # ---------------------------------------------------------------- steps
    sql("DELETE FROM `steps`")
    step_rows = []
    for group, key in (("steps_it", "steps_it"), ("steps", "steps")):
        for i, s_ in enumerate(extra.get(key, [])):
            step_rows.append((group, s_.get("title", ""), s_.get("text", ""), i))
    sql(
        "INSERT INTO `steps` (`group_code`,`title`,`text`,`sort_order`) VALUES (%s,%s,%s,%s)",
        step_rows,
    )

    # ---------------------------------------------------------------- prices
    sql("DELETE FROM `prices`")
    price_rows = []
    for group in ("it", "tutoring"):
        for i, p in enumerate(extra.get("prices", [])):
            if p.get("group") != group:
                continue
            price_rows.append((
                group, p.get("name", ""), p.get("price", ""),
                p.get("value"), 1 if p.get("from") else 0, i,
            ))
    sql(
        "INSERT INTO `prices` (`group_code`,`name`,`price`,`amount_rub`,`is_from`,`sort_order`) "
        "VALUES (%s,%s,%s,%s,%s,%s)",
        price_rows,
    )

    # ---------------------------------------------------------------- cases
    sql("DELETE FROM `cases`")
    case_rows = []
    for group in ("it", "tutoring"):
        for i, p in enumerate(extra.get("proofs", [])):
            if p.get("group") != group:
                continue
            case_rows.append((group, p.get("task", ""), p.get("solution", ""), p.get("result", ""), i))
    sql(
        "INSERT INTO `cases` (`group_code`,`task`,`solution`,`result`,`sort_order`) VALUES (%s,%s,%s,%s,%s)",
        case_rows,
    )

    # ---------------------------------------------------------------- faq
    sql("DELETE FROM `faq`")
    faq_rows = []
    for i, f in enumerate(extra.get("faq", [])):
        faq_rows.append((f.get("scope", "all"), f.get("q", ""), f.get("a", ""), i))
    sql(
        "INSERT INTO `faq` (`scope`,`q`,`a`,`sort_order`) VALUES (%s,%s,%s,%s)",
        faq_rows,
    )

    # --------------------------------------------------------------- lists + items
    sql("DELETE FROM `list_items`")
    sql("DELETE FROM `lists`")
    list_rows, item_rows = [], []
    for code in ("knows_about", "it_stack", "tutoring_formats", "social"):
        list_rows.append((code, code))
        for j, v in enumerate(extra.get(code, [])):
            item_rows.append((code, v, j))
    sql("INSERT INTO `lists` (`code`,`title`) VALUES (%s,%s)", list_rows)
    sql("INSERT INTO `list_items` (`list_code`,`value`,`sort_order`) VALUES (%s,%s,%s)", item_rows)

    # ---------------------------------------------------------------- media
    sql("DELETE FROM `media`")
    media_rows = [
        ("portrait", extra.get("portrait", {}).get("webp") or extra.get("portrait", {}).get("avif") or "",
         extra.get("portrait", {}).get("alt", "Портрет"),
         extra.get("portrait", {}).get("width", 960), extra.get("portrait", {}).get("height", 1200)),
        ("video_poster", extra.get("video", {}).get("poster") or "", "", 1280, 720),
        ("og", extra.get("assets", {}).get("og", "/img/og.jpg"), "og", 1200, 630),
    ]
    sql(
        "INSERT INTO `media` (`code`,`src`,`alt`,`width`,`height`) VALUES (%s,%s,%s,%s,%s)",
        media_rows,
    )

    # ------------------------------------------------------- lead_forms + options
    sql("DELETE FROM `lead_form_options`")
    sql("DELETE FROM `lead_forms`")
    form_rows, opt_rows = [], []
    for p in sorted(CONTENT.glob("*.md")):
        if p.name == "_index.md" or p.name == "privacy.md":
            continue
        fm, _ = parse_content_md(p)
        slug = "/" + p.stem + "/"
        pe = fm.get("extra", {})
        form_rows.append((
            slug, pe.get("lead_type", "it"), pe.get("price_group", "it"),
            pe.get("service_type", ""), pe.get("lead", ""),
            pe.get("name_label", "Ваше имя"), pe.get("contact_label", "Контакт"),
            pe.get("service_label", "Услуга"),
            __import__("json").dumps(pe.get("services", []), ensure_ascii=False),
            pe.get("audience_label"), pe.get("format_label"),
            pe.get("message_label", "Сообщение"), pe.get("submit_label", "Отправить"),
        ))
        for j, s in enumerate(pe.get("services", [])):
            opt_rows.append((slug, s, j))
    sql(
        "INSERT INTO `lead_forms` "
        "(`page_slug`,`lead_type`,`price_group`,`service_type`,`lead`,`name_label`,`contact_label`,"
        "`service_label`,`services`,`audience_label`,`format_label`,`message_label`,`submit_label`) "
        "VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)",
        form_rows,
    )
    sql(
        "INSERT INTO `lead_form_options` (`page_slug`,`value`,`sort_order`) VALUES (%s,%s,%s)",
        opt_rows,
    )

    cur.close()
    conn.close()
    print("import ok")
    return 0


if __name__ == "__main__":
    sys.exit(main())
