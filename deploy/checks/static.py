#!/usr/bin/env python3
"""Static acceptance checks for the generated site (no JavaScript, no Node)."""
from pathlib import Path
import json
import re
import sys
from html.parser import HTMLParser

_here = Path(__file__).resolve()
ROOT = _here.parents[2] if len(_here.parents) > 2 else Path("/")
PUB = ROOT / "public"

PALETTE = {
    "bg": "#15181E", "surface": "#1C2027", "surface-2": "#222732",
    "border": "#2A303A", "text": "#E7E9EC", "muted": "#98A1AE",
    "accent": "#B8935A", "accent-hi": "#D4AE72",
    "ok": "#6FA88F", "warn": "#C9A227",
}


def lum(hex_color):
    rgb = [int(hex_color[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    rgb = [c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4 for c in rgb]
    return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2]


def contrast(fg, bg):
    a, b = lum(PALETTE[fg]), lum(PALETTE[bg])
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


def check_jsonld(ld, page_checker):
    """Validate the page's Schema.org graph against the visible page."""
    problems = []
    base = "https://inpdev.ru/"
    graph = ld.get("@graph", [])

    if ld.get("@context") != "https://schema.org":
        problems.append(f"@context = {ld.get('@context')}")

    by_id = {}
    for node in graph:
        node_id = node.get("@id")
        if not node_id:
            continue
        if node_id in by_id:
            problems.append(f"duplicate @id: {node_id}")
        by_id[node_id] = node

    def types_of(node):
        value = node.get("@type")
        return value if isinstance(value, list) else [value]

    def nodes_of(kind):
        return [node for node in graph if kind in types_of(node)]

    def single(kind):
        found = nodes_of(kind)
        if len(found) != 1:
            problems.append(f"{kind} nodes = {len(found)}")
            return {}
        return found[0]

    def walk(value, where):
        if isinstance(value, dict):
            if set(value) == {"@id"} and value["@id"] not in by_id:
                problems.append(f"{where}: unresolved @id {value['@id']}")
            for child in value.values():
                walk(child, where)
        elif isinstance(value, list):
            for child in value:
                walk(child, where)

    for node in graph:
        walk(node, str(node.get("@type", "?")))
        for forbidden in ("aggregateRating", "review", "award"):
            if forbidden in node:
                problems.append(f"unverified {forbidden} in {node.get('@type')}")

    types = [node.get("@type") for node in graph]
    expected = [
        "WebSite", ["WebPage", "FAQPage"], "Person",
        "ProfessionalService", "Service", "EducationalService",
    ]
    if types != expected:
        problems.append(f"JSON-LD types = {types}")

    page = single("WebPage")
    person = single("Person")
    business = single("ProfessionalService")
    single("WebSite")

    if page:
        if page.get("url") != base:
            problems.append(f"WebPage url = {page.get('url')}")
        if page.get("name") != page_checker.title:
            problems.append("WebPage name does not match <title>")
        if page.get("description") != page_checker.description:
            problems.append("WebPage description does not match meta description")
        questions = page.get("mainEntity", [])
        if len(questions) != 7:
            problems.append(f"FAQ questions = {len(questions)}")
        names = [q.get("name") for q in questions]
        if len(set(names)) != len(names):
            problems.append("duplicate FAQ questions")
        for question in questions:
            answer = question.get("acceptedAnswer", {})
            if not question.get("name") or not answer.get("text"):
                problems.append(f"incomplete FAQ entry: {question.get('name')!r}")
        parts = {part.get("@id") for part in page.get("hasPart", [])}
        if not {base + "#lead", base + "#tutoring"} <= parts:
            problems.append(f"WebPage hasPart = {parts}")

    if person:
        same_as = person.get("sameAs", [])
        if not any("github.com/inpdev134" in url for url in same_as):
            problems.append(f"Person sameAs = {same_as}")
        if not {"PostgreSQL", "Docker"} <= set(person.get("knowsAbout", [])):
            problems.append("Person knowsAbout is missing core backend skills")
        if person.get("worksFor", {}).get("@id") != base + "#business":
            problems.append("Person worksFor does not point to the business")

    if business:
        areas = [place.get("name") for place in business.get("areaServed", [])]
        if "Тула" not in areas or "Новомосковск" not in areas:
            problems.append(f"business areaServed = {areas}")
        if not str(business.get("priceRange", "")).startswith("от "):
            problems.append(f"priceRange = {business.get('priceRange')}")
        if business.get("founder", {}).get("@id") != base + "#person":
            problems.append("business founder does not point to the person")
        address = business.get("address", {})
        if address.get("addressLocality") != "Тула" or address.get("addressCountry") != "RU":
            problems.append(f"business address = {address}")

    for suffix, offer_count in (("#lead", 4), ("#tutoring", 2)):
        service = by_id.get(base + suffix)
        if not service:
            problems.append(f"missing service {suffix}")
            continue
        if service.get("provider", {}).get("@id") != base + "#business":
            problems.append(f"{suffix}: provider mismatch")
        if areas := [place.get("name") for place in service.get("areaServed", [])]:
            if "Тула" not in areas or "Новомосковск" not in areas:
                problems.append(f"{suffix}: areaServed = {areas}")
        offers = service.get("offers", [])
        if len(offers) != offer_count:
            problems.append(f"{suffix}: offers = {len(offers)}")
        for offer in offers:
            label = offer.get("name")
            if not label or not offer.get("availability"):
                problems.append(f"{suffix}: incomplete offer {label!r}")
            if ("price" in offer) == ("priceSpecification" in offer):
                problems.append(f"{suffix}: offer needs exactly one price form: {label!r}")
            if "priceSpecification" in offer:
                spec = offer["priceSpecification"]
                if spec.get("priceCurrency") != "RUB" or not isinstance(spec.get("minPrice"), (int, float)):
                    problems.append(f"{suffix}: bad priceSpecification: {label!r}")
            elif offer.get("priceCurrency") != "RUB" or not isinstance(offer.get("price"), (int, float)):
                problems.append(f"{suffix}: bad price: {label!r}")

    return problems


def main():
    failures = []
    html = (PUB / "index.html").read_text()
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
    if c.title != "Репетитор по информатике в Туле и Новомосковске — IT-наставник":
        failures.append(f"title = {c.title}")
    for img in c.imgs:
        if "width" not in img or "height" not in img:
            failures.append(f"img without dimensions: {img}")
        if img.get("loading") == "lazy":
            failures.append("portrait image must not be lazy")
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
            failures.extend(check_jsonld(ld, c))
    for marker in (
        "Как инженер-программист", "Как репетитор и наставник",
        "Новомосковск", "выбор IT-направления", "Студентам 1–2 курса IT",
        "https://github.com/inpdev134",
        "form-action 'self'",
        'href="/lead-it/"', 'href="/lead-tutoring/"',
        'id="lead"', 'id="tutoring"',
    ):
        if marker not in html:
            failures.append(f"missing marker: {marker}")

    for page, lead_type in (("lead-it/index.html", "it"), ("lead-tutoring/index.html", "tutoring")):
        path = PUB / page
        if not path.exists():
            failures.append(f"missing lead page: {page}")
            continue
        text = path.read_text()
        for marker in (
            'method="post"', 'action="/lead"', 'name="website"',
            f'name="lead_type" value="{lead_type}"', "form-action 'self'",
        ):
            if marker not in text:
                failures.append(f"{page}: missing marker: {marker}")

    budgets = [
        ("index.html", 25 * 1024),
        ("main.css", 25 * 1024),
    ]
    for name, limit in budgets:
        size = (PUB / name).stat().st_size
        if size > limit:
            failures.append(f"{name} = {size} > {limit}")
    fonts = sum(p.stat().st_size for p in (PUB / "fonts").glob("*.woff2"))
    if fonts > 120 * 1024:
        failures.append(f"fonts = {fonts} > 120 KB")
    images = sum(p.stat().st_size for p in (PUB / "img").iterdir() if p.is_file())
    if images > 200 * 1024:
        failures.append(f"images = {images} > 200 KB")

    pairs = [
        ("text", "bg", 4.5), ("muted", "bg", 4.5), ("accent", "bg", 4.5),
        ("text", "surface", 4.5), ("muted", "surface", 4.5),
        ("accent", "surface", 4.5), ("ok", "surface", 4.5),
        ("bg", "accent", 4.5), ("bg", "accent-hi", 4.5),
    ]
    ratios = []
    for fg, bg, minimum in pairs:
        ratio = contrast(fg, bg)
        ratios.append(f"{fg}/{bg}={ratio:.2f}")
        if ratio < minimum:
            failures.append(f"contrast {fg}/{bg} = {ratio:.2f} < {minimum}")

    print("HTML", (PUB / "index.html").stat().st_size, "CSS", (PUB / "main.css").stat().st_size,
          "fonts", fonts, "images", images)
    print("contrast:", " ".join(ratios))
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
