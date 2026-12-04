#!/usr/bin/env python3
"""Экспорт контента из локальной MySQL в config.toml + content/*.md.

Запускается в сборщике (builder) ПЕРЕД zola build, поэтому источник истины —
локальная content БД (127.0.0.1:3307), а не файлы в репозитории.
config.toml и content/*.md остаются в репозитории как снимок последней сборки.

Переменные окружения (см. backend/.env):
  DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
"""
import os
import sys
import tomllib
from html import escape
from pathlib import Path

import pymysql

ROOT = Path(os.getenv("CONTENT_ROOT", ""))
if not ROOT.exists() or not (ROOT / "config.base.toml").exists():
    ROOT = Path(__file__).resolve().parents[2]
BASE_TOML = ROOT / "config.base.toml"
CONFIG_OUT = ROOT / "config.toml"
CONTENT_OUT = ROOT / "content"

DB = dict(
    host=os.getenv("DB_HOST", "127.0.0.1"),
    port=int(os.getenv("DB_PORT", "3307")),
    user=os.getenv("DB_USERNAME", "inpdev"),
    password=os.getenv("DB_PASSWORD", "demo-secret-change-me"),
    database=os.getenv("DB_DATABASE", "inpdev"),
    charset="utf8mb4",
    autocommit=True,
    cursorclass=pymysql.cursors.DictCursor,
)


def connect():
    return pymysql.connect(**DB)


# ---------------------------------------------------------------- toml emitter

def _toml_str(v: str) -> str:
    s = v.replace("\\", "\\\\").replace('"', '\\"')
    s = s.replace("\n", "\\n").replace("\r", "\\r").replace("\t", "\\t")
    return '"' + s + '"'


def _toml_val(v, indent=0) -> str:
    pad = "  " * indent
    if v is None:
        return '""'
    if isinstance(v, bool):
        return "true" if v else "false"
    if isinstance(v, int):
        return str(v)
    if isinstance(v, str):
        return _toml_str(v)
    if isinstance(v, list):
        if not v:
            return "[]"
        if all(isinstance(x, str) for x in v):
            return "[" + ", ".join(_toml_str(x) for x in v) + "]"
        # array of tables -> emit as [[key]] blocks handled by caller
        return "[" + ", ".join(_toml_val(x, indent + 1) for x in v) + "]"
    if isinstance(v, dict):
        items = []
        for k, val in v.items():
            items.append(f"{pad}  {k} = {_toml_val(val, indent + 1)}")
        return "{\n" + ",\n".join(items) + "\n" + pad + "}"
    return _toml_str(str(v))


def dump_toml(data: dict) -> str:
    lines = []
    arrays = {}  # section -> list of rows (list of dict)

    for key, val in data.items():
        if key == "extra":
            continue
        if isinstance(val, dict):
            lines.append(f"[{key}]")
            for k, v in val.items():
                lines.append(f"{k} = {_toml_val(v)}")
            lines.append("")
        else:
            lines.append(f"{key} = {_toml_val(val)}")
            lines.append("")

    extra = data.get("extra", {})
    # Separate scalar keys, inline tables and arrays-of-tables.
    scalars = {}
    inline_tables = {}
    array_tables = {}
    for k, v in extra.items():
        if isinstance(v, list) and v and all(isinstance(x, dict) for x in v):
            array_tables[k] = v
        elif isinstance(v, dict):
            inline_tables[k] = v
        else:
            scalars[k] = v

    if scalars:
        lines.append("[extra]")
        for k, v in scalars.items():
            lines.append(f"{k} = {_toml_val(v)}")
        lines.append("")

    for k, v in inline_tables.items():
        lines.append(f"[extra.{k}]")
        for kk, vv in v.items():
            lines.append(f"{kk} = {_toml_val(vv)}")
        lines.append("")

    for k, rows in array_tables.items():
        for row in rows:
            lines.append(f"[[extra.{k}]]")
            for kk, vv in row.items():
                lines.append(f"{kk} = {_toml_val(vv)}")
            lines.append("")

    return "\n".join(lines).rstrip() + "\n"


# ------------------------------------------------------------------ loaders

def load_settings(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT * FROM `site_settings` WHERE `id` = 1")
        row = cur.fetchone()
    if not row:
        raise RuntimeError("site_settings пуста — добавьте хотя бы одну строку (id=1)")
    return row


def load_facts(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT `group_code`,`value`,`label` FROM `facts` ORDER BY `group_code`,`sort_order`,`id`")
        rows = cur.fetchall()
    out = {}
    for r in rows:
        out.setdefault(r["group_code"], []).append({"value": r["value"], "label": r["label"]})
    return out


def load_services(conn):
    with conn.cursor() as cur:
        cur.execute("""
            SELECT s.`id`, s.`group_code`, s.`title`, s.`audience`, s.`price`, s.`sort_order`,
                   i.`item`
            FROM `services` s
            LEFT JOIN `service_items` i ON i.`service_id` = s.`id`
            WHERE s.`is_published` = 1
            ORDER BY s.`group_code`, s.`sort_order`, s.`id`, i.`sort_order`
        """)
        rows = cur.fetchall()
    out = {}
    for r in rows:
        grp = out.setdefault(r["group_code"], {})
        sid = r["id"]
        if sid not in grp:
            grp[sid] = {"title": r["title"], "audience": r["audience"], "price": r["price"], "items": []}
        if r["item"]:
            grp[sid]["items"].append(r["item"])
    # preserve order by first appearance
    result = {}
    for grp, items in out.items():
        result[grp] = list(items.values())
    return result


def load_steps(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT `group_code`,`title`,`text` FROM `steps` WHERE `is_published` = 1 ORDER BY `group_code`,`sort_order`,`id`")
        rows = cur.fetchall()
    out = {}
    for r in rows:
        out.setdefault(r["group_code"], []).append({"title": r["title"], "text": r["text"]})
    return out


def load_prices(conn):
    with conn.cursor() as cur:
        cur.execute("""
            SELECT `group_code`,`name`,`price`,`amount_rub`,`is_from`
            FROM `prices` WHERE `is_published` = 1 ORDER BY `group_code`,`sort_order`,`id`
        """)
        rows = cur.fetchall()
    out = {}
    for r in rows:
        out.setdefault(r["group_code"], []).append({
            "name": r["name"], "price": r["price"],
            "value": r["amount_rub"], "from": bool(r["is_from"]),
        })
    return out


def load_cases(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT `group_code`,`task`,`solution`,`result` FROM `cases` ORDER BY `group_code`,`sort_order`,`id`")
        rows = cur.fetchall()
    out = {}
    for r in rows:
        out.setdefault(r["group_code"], []).append({
            "task": r["task"], "solution": r["solution"], "result": r["result"],
        })
    return out


def load_faq(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT `scope`,`q`,`a` FROM `faq` ORDER BY `scope`,`sort_order`,`id`")
        rows = cur.fetchall()
    return [{"scope": r["scope"], "q": r["q"], "a": r["a"]} for r in rows]


def load_lists(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT l.`code`, i.`value` FROM `lists` l LEFT JOIN `list_items` i ON i.`list_code` = l.`code` ORDER BY l.`code`, i.`sort_order`, i.`id`")
        rows = cur.fetchall()
    out = {}
    for r in rows:
        out.setdefault(r["code"], [])
        if r["value"]:
            out[r["code"]].append(r["value"])
    return out


def load_media(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT `code`,`src`,`alt`,`width`,`height` FROM `media`")
        rows = cur.fetchall()
    return {r["code"]: r for r in rows}


def load_forms(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT * FROM `lead_forms`")
        rows = cur.fetchall()
    out = {}
    for r in rows:
        import json
        services = json.loads(r["services"] or "[]")
        out[r["page_slug"]] = {
            "lead_type": r["lead_type"], "price_group": r["price_group"],
            "service_type": r["service_type"], "lead": r["lead"],
            "name_label": r["name_label"], "contact_label": r["contact_label"],
            "service_label": r["service_label"], "services": services,
            "audience_label": r["audience_label"], "format_label": r["format_label"],
            "message_label": r["message_label"], "submit_label": r["submit_label"],
        }
    return out


def load_pages(conn):
    with conn.cursor() as cur:
        cur.execute("SELECT * FROM `pages` WHERE `is_published` = 1 ORDER BY `slug`")
        return cur.fetchall()


# ---------------------------------------------------------------- writers

def build_extra(settings, facts, services, steps, prices, cases, faq, lists, media):
    assets = {
        "css": "/main.css", "favicon": "/img/favicon.svg", "og": "/img/og.jpg",
        "font_heading": "/fonts/onest-700.woff2", "font_body": "/fonts/inter-400.woff2",
        "tuning_fork": "/img/uzory-tuning-fork.svg", "waves": "/img/uzory-waves.svg",
        "waves_marker": "/img/uzory-waves-marker.svg", "runes_strip": "/img/uzory-runes-strip.svg",
        "uzory_logo": "/img/uzory-logo.png",
    }

    extra = {
        # scalars from site_settings
        "name": settings["name"],
        "owner_name_short": settings["owner_name_short"],
        "owner_name_full": settings["owner_name_full"],
        "legacy": settings["legacy"],
        "copyright_year": settings["copyright_year"],
        "city": settings["city"],
        "city2": settings["city2"],
        "region": settings["region"],
        "location_line": settings["location_line"],
        "lead_endpoint": settings["lead_endpoint"],
        "cancellation": settings["cancellation"],
        "hero_kicker": settings["hero_kicker"],
        "subhead": settings["subhead"],
        "about_text": settings["about_text"],
        "about_music": settings["about_music"],
        "home_hero_kicker": settings["home_hero_kicker"],
        "home_hero_role": settings["home_hero_role"],
        "home_who_kicker": settings["home_who_kicker"],
        "home_who_title": settings["home_who_title"],
        "home_who_more": settings["home_who_more"],
        "home_dirs_kicker": settings["home_dirs_kicker"],
        "home_dirs_title": settings["home_dirs_title"],
        "home_it_title": settings["home_it_title"],
        "home_it_desc": settings["home_it_desc"],
        "home_it_price": settings["home_it_price"],
        "home_tutoring_title": settings["home_tutoring_title"],
        "home_tutoring_desc": settings["home_tutoring_desc"],
        "home_tutoring_price": settings["home_tutoring_price"],
        # IT-лендинг
        "it_hero_kicker": settings["it_hero_kicker"],
        "it_hero_title": settings["it_hero_title"],
        "it_hero_lede": settings["it_hero_lede"],
        "it_hero_cta": settings["it_hero_cta"],
        "it_hero_cta_secondary": settings["it_hero_cta_secondary"],
        "it_services_kicker": settings["it_services_kicker"],
        "it_services_title": settings["it_services_title"],
        "it_services_lead": settings["it_services_lead"],
        "it_steps_kicker": settings["it_steps_kicker"],
        "it_steps_title": settings["it_steps_title"],
        "it_cases_kicker": settings["it_cases_kicker"],
        "it_cases_title": settings["it_cases_title"],
        "it_prices_kicker": settings["it_prices_kicker"],
        "it_prices_title": settings["it_prices_title"],
        "it_prices_note": settings["it_prices_note"],
        "it_faq_kicker": settings["it_faq_kicker"],
        "it_faq_title": settings["it_faq_title"],
        "it_cta_title": settings["it_cta_title"],
        "it_cta_text": settings["it_cta_text"],
        # Лендинг наставничества
        "tutoring_hero_kicker": settings["tutoring_hero_kicker"],
        "tutoring_hero_title": settings["tutoring_hero_title"],
        "tutoring_hero_lede": settings["tutoring_hero_lede"],
        "tutoring_hero_cta": settings["tutoring_hero_cta"],
        "tutoring_aud_kicker": settings["tutoring_aud_kicker"],
        "tutoring_aud_title": settings["tutoring_aud_title"],
        "tutoring_steps_kicker": settings["tutoring_steps_kicker"],
        "tutoring_steps_title": settings["tutoring_steps_title"],
        "tutoring_case_kicker": settings["tutoring_case_kicker"],
        "tutoring_case_title": settings["tutoring_case_title"],
        "tutoring_prices_kicker": settings["tutoring_prices_kicker"],
        "tutoring_prices_title": settings["tutoring_prices_title"],
        "tutoring_prices_note": settings["tutoring_prices_note"],
        "tutoring_faq_kicker": settings["tutoring_faq_kicker"],
        "tutoring_faq_title": settings["tutoring_faq_title"],
        "tutoring_cta_title": settings["tutoring_cta_title"],
        "tutoring_cta_text": settings["tutoring_cta_text"],
        "home_music_kicker": settings["home_music_kicker"],
        "home_contacts_kicker": settings["home_contacts_kicker"],
        "home_contacts_title": settings["home_contacts_title"],
        "music_card_title": settings["music_card_title"],
        "music_card_cta": settings["music_card_cta"],
        "music_url": settings["music_url"] or "",
        "telegram": settings["telegram"] or "",
        "max_url": settings["max_url"] or "",
        "vk_url": settings["vk_url"] or "",
        "email": settings["email"] or "",
        "phone": settings["phone"] or "",
        "phone_href": settings["phone_href"] or "",
        "inn": settings["inn"] or "",
        "github": settings["github"] or "",
        "price_range": settings["price_range"] or "",
        "cta_primary": settings["cta_primary"] or "",
        "cta_secondary": settings["cta_secondary"] or "",
        "cta_github": settings["cta_github"] or "",
        "services_intro": settings["services_intro"] or "",
        "tutoring_intro": settings["tutoring_intro"] or "",
        "tutoring_card_title": settings["tutoring_card_title"] or "",
        "tutoring_card_desc": settings["tutoring_card_desc"] or "",
        "terminal_offstage_cmd": settings["terminal_offstage_cmd"] or "",
        "terminal_offstage_out": settings["terminal_offstage_out"] or "",
        "video": {
            "src": settings["video_src"] or "",
            "poster": settings["video_poster"] or "",
            "poster_width": int(settings["video_poster_width"] or 1280),
            "poster_height": int(settings["video_poster_height"] or 720),
        },
        "portrait": {
            "avif": "", "webp": settings["portrait_src"] or "",
            "alt": settings["portrait_alt"] or "Портрет",
            "width": int(settings["portrait_width"] or 960),
            "height": int(settings["portrait_height"] or 1200),
        },
        "assets": assets,
        # arrays of tables
        "who_facts": facts.get("who_facts", []),
        "it_facts": facts.get("it_facts", []),
        "tutoring_facts": facts.get("tutoring_facts", []),
        "it_services": services.get("it_services", []),
        "services": services.get("services", []),
        "steps_it": steps.get("steps_it", []),
        "steps": steps.get("steps", []),
        "prices": [dict(p, group="it") for p in prices.get("it", [])]
        + [dict(p, group="tutoring") for p in prices.get("tutoring", [])],
        "proofs": [dict(p, group="it") for p in cases.get("it", [])]
        + [dict(p, group="tutoring") for p in cases.get("tutoring", [])],
        "faq": faq,
        "knows_about": lists.get("knows_about", []),
        "it_stack": lists.get("it_stack", []),
        "tutoring_formats": lists.get("tutoring_formats", []),
        "social": lists.get("social", []),
        # dead keys preserved as empty
    }
    return extra


def _service_titles(services, group):
    """Список наименований услуг группы — единственный источник для выпадающего списка заявки."""
    return [s.get("title", "") for s in services.get(group, [])]


def front_matter(page, forms, services):
    """Возвращает строку front matter для страницы (без ограничителей +++)."""
    fields = {
        "title": page["title"],
        "template": page["template"],
    }
    if page["description"]:
        fields["description"] = page["description"]
    lines = [f"{k} = {_toml_val(v)}" for k, v in fields.items()]

    extra_fields = {}
    if page["slug"] in ("/it/", "/tutoring/"):
        f = forms.get(page["slug"], {})
        group = "it_services" if page["slug"] == "/it/" else "services"
        extra_fields = {
            "lead_type": f.get("lead_type", "it"),
            "price_group": f.get("price_group", "it"),
            "service_type": f.get("service_type", ""),
            "lead": f.get("lead", ""),
            "name_label": f.get("name_label", "Ваше имя"),
            "contact_label": f.get("contact_label", "Контакт"),
            "service_label": f.get("service_label", "Услуга"),
            "services": _service_titles(services, group),
            "message_label": f.get("message_label", "Сообщение"),
            "submit_label": f.get("submit_label", "Отправить"),
        }
        if f.get("audience_label"):
            extra_fields["audience_label"] = f["audience_label"]
        if f.get("format_label"):
            extra_fields["format_label"] = f["format_label"]

    if page.get("robots"):
        extra_fields["robots"] = page["robots"]

    if extra_fields:
        lines.append("")
        lines.append("[extra]")
        lines += [f"{k} = {_toml_val(v)}" for k, v in extra_fields.items()]
    return "\n".join(lines)


def write_page(page, forms, services):
    slug = page["slug"].strip("/")
    if page["slug"] == "/":
        path = CONTENT_OUT / "_index.md"
    elif page["slug"] in ("/it/", "/tutoring/"):
        path = CONTENT_OUT / slug / "_index.md"
    else:
        path = CONTENT_OUT / (slug + ".md")
    path.parent.mkdir(parents=True, exist_ok=True)
    fm = front_matter(page, forms, services)
    body = page["body_md"] or ""
    content = f"+++\n{fm}\n+++\n\n{body}\n" if body else f"+++\n{fm}\n+++\n"
    path.write_text(content, encoding="utf-8")
    return path


def main() -> int:
    conn = connect()
    try:
        settings = load_settings(conn)
        facts = load_facts(conn)
        services = load_services(conn)
        steps = load_steps(conn)
        prices = load_prices(conn)
        cases = load_cases(conn)
        faq = load_faq(conn)
        lists = load_lists(conn)
        media = load_media(conn)
        forms = load_forms(conn)
        pages = load_pages(conn)
    finally:
        conn.close()

    with BASE_TOML.open("rb") as fh:
        base = tomllib.load(fh)

    extra = build_extra(settings, facts, services, steps, prices, cases, faq, lists, media)
    config = dict(base)
    config["extra"] = extra

    CONFIG_OUT.write_text(dump_toml(config), encoding="utf-8")
    print(f"wrote {CONFIG_OUT}")

    for page in pages:
        p = write_page(page, forms, services)
        print(f"wrote {p}")

    print("export ok")
    return 0


if __name__ == "__main__":
    sys.exit(main())
