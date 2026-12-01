#!/usr/bin/env python3
"""Collect local woff2 subsets from the Google Fonts upstream TTFs.

No Node and no runtime network requests: this runs only when the font files
are (re)generated. Output is committed to static/fonts/.
"""
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "static" / "fonts"
OUT.mkdir(parents=True, exist_ok=True)

SOURCES = {
    "onest": "https://raw.githubusercontent.com/google/fonts/main/ofl/onest/Onest%5Bwght%5D.ttf",
    "inter": "https://raw.githubusercontent.com/google/fonts/main/ofl/inter/Inter%5Bopsz%2Cwght%5D.ttf",
    "jetbrains": "https://raw.githubusercontent.com/google/fonts/main/ofl/jetbrainsmono/JetBrainsMono%5Bwght%5D.ttf",
}

FACES = [
    ("onest", 700, {"wght": 700}, "onest-700.woff2"),
    ("inter", 400, {"wght": 400, "opsz": 14}, "inter-400.woff2"),
    ("inter", 500, {"wght": 500, "opsz": 14}, "inter-500.woff2"),
    ("jetbrains", 400, {"wght": 400}, "jetbrainsmono-400.woff2"),
]

# Только реально используемые символы: кириллица, базовая латиница и знаки.
UNICODES = set(range(0x0020, 0x007F)) | set(range(0x00A0, 0x0100)) | set(range(0x0400, 0x0530))
UNICODES.update([
    0x2013, 0x2014, 0x2018, 0x2019, 0x201C, 0x201D, 0x2026,
    0x20BD, 0x2192, 0x00AB, 0x00BB, 0x00B7,
])

for key, url in SOURCES.items():
    target = Path("/tmp") / f"{key}-variable.ttf"
    if not target.exists():
        import urllib.request
        urllib.request.urlretrieve(url, target)

for key, weight, axes, name in FACES:
    base = TTFont(Path("/tmp") / f"{key}-variable.ttf")
    inst = instantiateVariableFont(base, axes, inplace=False)
    opts = subset.Options()
    opts.flavor = "woff2"
    opts.notdef_outline = True
    sub = subset.Subsetter(options=opts)
    sub.populate(unicodes=UNICODES)
    sub.subset(inst)
    inst.flavor = "woff2"
    dest = OUT / name
    inst.save(dest)
    print(f"{name}: {dest.stat().st_size / 1024:.1f} KB")
