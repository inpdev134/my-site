#!/usr/bin/env python3
"""Minify generated HTML and compact inline JSON-LD (no JavaScript, no Node)."""
import json
import re
import sys
from pathlib import Path

LD_RE = re.compile(r'(<script type="application/ld\+json">)(.*?)(</script>)', re.S)


def compact_jsonld(match: re.Match[str]) -> str:
    raw = match.group(2)
    try:
        data = json.loads(raw)
    except json.JSONDecodeError:
        return match.group(0)
    body = json.dumps(data, ensure_ascii=False, separators=(",", ":"))
    return f'{match.group(1)}{body}{match.group(3)}'


def minify(path: Path) -> None:
    html = path.read_text(encoding="utf-8")
    html = re.sub(r"<!--.*?-->", "", html, flags=re.S)

    blocks: list[str] = []

    def stash(match: re.Match[str]) -> str:
        blocks.append(compact_jsonld(match))
        return f"\x00LD{len(blocks) - 1}\x00"

    html = LD_RE.sub(stash, html)
    html = re.sub(r">\s+<", "><", html)
    html = re.sub(r"[ \t\r\f\v]+", " ", html)
    html = html.replace("\n", "")
    html = re.sub(r"</(?:li|p|td|tr)>", "", html)

    for index, block in enumerate(blocks):
        html = html.replace(f"\x00LD{index}\x00", block)

    path.write_text(html, encoding="utf-8")


def main() -> int:
    root = Path(sys.argv[1] if len(sys.argv) > 1 else ".")
    for path in sorted(root.rglob("*.html")):
        minify(path)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
