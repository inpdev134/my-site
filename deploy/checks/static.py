#!/usr/bin/env python3
"""Static acceptance checks for the generated site (no JavaScript, no Node)."""
from pathlib import Path
import json
import re
import sys
import tomllib
from html.parser import HTMLParser

_here = Path(__file__).resolve()
ROOT = _here.parents[2] if len(_here.parents) > 2 else Path("/")
PUB = ROOT / "public"
_cfg = _here.parent / "config.toml"
if not _cfg.exists():
    _cfg = ROOT / "config.toml"
with _cfg.open("rb") as _fh:
    CFG = tomllib.load(_fh)
EXTRA = CFG["extra"]
OWNER_SHORT = EXTRA["owner_name_short"]
OWNER_FULL = EXTRA["owner_name_full"]

PALETTE = {
    "bg": "#15181E", "surface": "#1C2027", "surface-2": "#222732",
    "border": "#2A303A", "text": "#E7E9EC", "muted": "#98A1AE",
    "accent": "#B8935A", "accent-hi": "#D4AE72",
    "ok": "#6FA88F", "warn": "#C9A227",
}

HOME_PALETTE = {
    "bg": "#0E0A18", "surface": "#171322", "surface-2": "#211A30",
    "border": "#332947", "text": "#F2ECFF", "muted": "#B9A9D4",
    "accent": "#A78BFA", "accent-hi": "#C4B5FD",
    "ok": "#8BD5C7", "warn": "#F0C96B",
}


def lum(hex_color):
    rgb = [int(hex_color[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    rgb = [c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4 for c in rgb]
    return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2]


def contrast(fg, bg, palette):
    a, b = lum(palette[fg]), lum(palette[bg])
    return (max(a, b) + 0.05) / (min(a, b) + 0.05)


class Checker(HTMLParser):
    def __init__(self):
        super().__init__()
        self.h1 = 0
        self.scripts = []
        self.inline = []
        self.imgs = []
        self.ids = set()
        self.links = []
        self.description = ""
        self.in_title = False
        self.title = ""

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "h1":
            self.h1 += 1
        if tag == "script":
            self.scripts.append(a.get("type", "executable"))
        if tag == "img":
            self.imgs.append(a)
        if "id" in a:
            self.ids.add(a["id"])
        if tag == "a" and a.get("href"):
            self.links.append(a["href"])
        for key in a:
            if key.lower().startswith("on"):
                self.inline.append((tag, key))
            if key.lower() in ("href", "src") and "javascript:" in str(a[key]).lower():
                self.inline.append((tag, key))
        if tag == "meta" and a.get("name") == "description":
            self.description = a.get("content", "")
        if tag == "title":
            self.in_title = True

    def handle_endtag(self, tag):
        if tag == "title":
            self.in_title = False

    def handle_data(self, data):
        if self.in_title:
            self.title += data


def types_of(node):
    value = node.get("@type")
    return value if isinstance(value, list) else [value]


def single(graph, kind):
    found = [node for node in graph if kind in types_of(node)]
    return found[0] if len(found) == 1 else {}


def check_home_jsonld(ld, c):
    problems = []
    base = "https://inpdev.ru/"
    graph = ld.get("@graph", [])

    if ld.get("@context") != "https://schema.org":
        problems.append(f"@context = {ld.get('@context')}")

    expected = ["WebSite", "WebPage", "Person", "ProfessionalService"]
    types = [node.get("@type") for node in graph]
    if types != expected:
        problems.append(f"JSON-LD types = {types}")

    ids = {node.get("@id") for node in graph if node.get("@id")}
    for node in graph:
        for forbidden in ("aggregateRating", "review", "award"):
            if forbidden in node:
                problems.append(f"unverified {forbidden} in {node.get('@type')}")

    page = single(graph, "WebPage")
    person = single(graph, "Person")
    business = single(graph, "ProfessionalService")
    website = single(graph, "WebSite")

    if page:
        if page.get("url") != base:
            problems.append(f"WebPage url = {page.get('url')}")
        if page.get("name") != c.title:
            problems.append("WebPage name does not match <title>")
        if page.get("description") != c.description:
            problems.append("WebPage description does not match meta description")
        if page.get("isPartOf", {}).get("@id") != base + "#website":
            problems.append("WebPage isPartOf mismatch")
        mentions = {part.get("@id") for part in page.get("mentions", [])}
        if not {base + "it/#service", base + "tutoring/#service"} <= mentions:
            problems.append(f"WebPage mentions = {mentions}")

    if person:
        if person.get("name") != OWNER_FULL:
            problems.append(f"Person name = {person.get('name')}")
        if person.get("alternateName") != "inpdev":
            problems.append(f"Person alternateName = {person.get('alternateName')}")
        if not any("github.com/inpdev134" in url for url in person.get("sameAs", [])):
            problems.append(f"Person sameAs = {person.get('sameAs')}")
        if not {"Docker", "СУБД (PostgreSQL, MySQL)"} <= set(person.get("knowsAbout", [])):
            problems.append("Person knowsAbout is missing core backend skills")
        if person.get("worksFor", {}).get("@id") != base + "#business":
            problems.append("Person worksFor does not point to the business")

    if business:
        areas = [place.get("name") for place in business.get("areaServed", [])]
        if "Тула" not in areas or "Новомосковск" not in areas:
            problems.append(f"business areaServed = {areas}")
        if business.get("founder", {}).get("@id") != base + "#person":
            problems.append("business founder does not point to the person")
        address = business.get("address", {})
        if address.get("addressLocality") != "Тула" or address.get("addressCountry") != "RU":
            problems.append(f"business address = {address}")

    if website and website.get("name") != "inpdev":
        problems.append(f"WebSite name = {website.get('name')}")

    for needed in (base + "#person", base + "#business", base + "#website", base + "#webpage"):
        if needed not in ids:
            problems.append(f"missing @id {needed}")

    return problems


def check_lead_page(path, lead_type, service_type):
    problems = []
    if not path.exists():
        return [f"missing lead page: {path}"]

    text = path.read_text(encoding="utf-8")
    for marker in ('method="post"', 'action="/lead.php"', 'name="website"',
                   f'name="lead_type" value="{lead_type}"', "form-action 'self'"):
        if marker not in text:
            problems.append(f"{path.name}: missing marker: {marker}")

    match = re.search(r'<script type="application/ld\+json">(.*?)</script>', text, re.S)
    if not match:
        return problems + [f"{path.name}: JSON-LD missing"]

    try:
        ld = json.loads(match.group(1))
    except json.JSONDecodeError as exc:
        return problems + [f"{path.name}: JSON-LD is not valid JSON: {exc}"]

    graph = ld.get("@graph", [])
    service = next((n for n in graph if service_type in types_of(n)), None)
    if not service:
        problems.append(f"{path.name}: missing {service_type}")
    else:
        if not service.get("name") or not service.get("description"):
            problems.append(f"{path.name}: incomplete {service_type}")
        if service.get("provider", {}).get("@id") != "https://inpdev.ru/#business":
            problems.append(f"{path.name}: provider mismatch")
        areas = [place.get("name") for place in service.get("areaServed", [])]
        if "Тула" not in areas or "Новомосковск" not in areas:
            problems.append(f"{path.name}: areaServed = {areas}")
    if not any("BreadcrumbList" in types_of(n) for n in graph):
        problems.append(f"{path.name}: BreadcrumbList missing")
    return problems


def contrast_report(palette, failures, label):
    pairs = [
        ("text", "bg", 4.5), ("muted", "bg", 4.5), ("accent", "bg", 4.5),
        ("text", "surface", 4.5), ("muted", "surface", 4.5),
        ("accent", "surface", 4.5), ("ok", "surface", 4.5),
        ("bg", "accent", 4.5), ("bg", "accent-hi", 4.5),
    ]
    ratios = []
    for fg, bg, minimum in pairs:
        ratio = contrast(fg, bg, palette)
        ratios.append(f"{fg}/{bg}={ratio:.2f}")
        if ratio < minimum:
            failures.append(f"{label} contrast {fg}/{bg} = {ratio:.2f} < {minimum}")
    print(f"{label} contrast:", " ".join(ratios))


def main():
    failures = []
    html = (PUB / "index.html").read_text(encoding="utf-8")
    c = Checker()
    c.feed(html)

    if c.h1 != 1:
        failures.append(f"H1 count = {c.h1}")
    if c.scripts != ["application/ld+json"]:
        failures.append(f"script tags = {c.scripts}")
    if c.inline:
        failures.append(f"inline handlers = {c.inline}")
    if len(c.description) > 160:
        failures.append(f"description length = {len(c.description)}")
    if c.title != CFG["title"]:
        failures.append(f"title = {c.title}")
    for img in c.imgs:
        if "width" not in img or "height" not in img:
            failures.append(f"img without dimensions: {img}")
    for href in c.links:
        if href.startswith("#") and href[1:] not in c.ids:
            failures.append(f"broken anchor: {href}")
        if href.startswith("http://"):
            failures.append(f"insecure link: {href}")

    match = re.search(r'<script type="application/ld\+json">(.*?)</script>', html, re.S)
    if not match:
        failures.append("JSON-LD missing")
    else:
        try:
            ld = json.loads(match.group(1))
        except json.JSONDecodeError as exc:
            failures.append(f"JSON-LD is not valid JSON: {exc}")
            ld = None
        if ld is not None:
            failures.extend(check_home_jsonld(ld, c))

    for marker in (
        OWNER_FULL, OWNER_SHORT, "https://github.com/inpdev134",
        "form-action 'self'", 'href="./it/"',
        'href="./tutoring/"', "body class=\"home\"",
        '<meta name="theme-color" content="#0E0A18">',
    ):
        if marker not in html:
            failures.append(f"missing marker: {marker}")

    failures.extend(check_lead_page(PUB / "it" / "index.html", "it", "Service"))
    failures.extend(check_lead_page(PUB / "tutoring" / "index.html", "tutoring", "Service"))

    budgets = [("index.html", 25 * 1024), ("main.css", 25 * 1024)]
    for name, limit in budgets:
        size = (PUB / name).stat().st_size
        if size > limit:
            failures.append(f"{name} = {size} > {limit}")
    fonts = sum(p.stat().st_size for p in (PUB / "fonts").glob("*.woff2"))
    if fonts > 120 * 1024:
        failures.append(f"fonts = {fonts} > 120 KB")
    images = sum(p.stat().st_size for p in (PUB / "img").iterdir() if p.is_file())
    if images > 1_000_000:
        failures.append(f"images = {images} > 1000 KB")

    contrast_report(PALETTE, failures, "sections")
    contrast_report(HOME_PALETTE, failures, "home")

    print("HTML", (PUB / "index.html").stat().st_size, "CSS", (PUB / "main.css").stat().st_size,
          "fonts", fonts, "images", images)
    print("description length:", len(c.description))
    if failures:
        print("FAIL:")
        for f in failures:
            print(" -", f)
        return 1
    print("STATIC CHECKS OK")
    return 0


if __name__ == "__main__":
    sys.exit(main())
