#!/usr/bin/env python3
"""Keyboard/layout checks in headless Chromium over the DevTools protocol."""
import json
import os
import subprocess
import sys
import time
import tomllib
import urllib.request
from pathlib import Path

from websocket import create_connection

URL = os.environ.get("SITE_URL", "https://site/")
WIDTHS = [360, 768, 1280, 1920]
CDP = "http://127.0.0.1:9222"

_here = Path(__file__).resolve()
ROOT = _here.parents[2] if len(_here.parents) > 2 else Path("/")
_cfg = _here.parent / "config.toml"
if not _cfg.exists():
    _cfg = ROOT / "config.toml"
with _cfg.open("rb") as _fh:
    CFG = tomllib.load(_fh)
EXTRA = CFG["extra"]
OWNER_SHORT = EXTRA["owner_name_short"]
OWNER_FULL = EXTRA["owner_name_full"]
OWNER_H1 = OWNER_SHORT + " — " + EXTRA["name"]


class Chrome:
    def __init__(self):
        self.proc = subprocess.Popen([
            "chromium-browser", "--headless=new", "--no-sandbox", "--disable-gpu",
            "--disable-dev-shm-usage", "--ignore-certificate-errors",
            "--remote-debugging-port=9222", "--remote-allow-origins=*",
            "--user-data-dir=/tmp/verify-chrome-" + str(os.getpid()),
            "about:blank",
        ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        for _ in range(80):
            try:
                urllib.request.urlopen(CDP + "/json/version", timeout=1).read()
                break
            except Exception:
                time.sleep(0.15)
        targets = json.load(urllib.request.urlopen(CDP + "/json/list"))
        target = next(t for t in targets if t["type"] == "page")
        self.ws = create_connection(target["webSocketDebuggerUrl"], timeout=10)
        self.id = 0

    def call(self, method, params=None):
        self.id += 1
        ident = self.id
        self.ws.send(json.dumps({"id": ident, "method": method, "params": params or {}}))
        while True:
            msg = json.loads(self.ws.recv())
            if msg.get("id") == ident:
                if "error" in msg:
                    raise RuntimeError(msg["error"])
                return msg.get("result", {})

    def js(self, expression):
        result = self.call("Runtime.evaluate", {
            "expression": expression, "returnByValue": True, "awaitPromise": True,
        })
        if "exceptionDetails" in result:
            raise RuntimeError(result["exceptionDetails"])
        return result["result"].get("value")

    def key(self, key, code, vk):
        base = {"key": key, "code": code, "windowsVirtualKeyCode": vk, "nativeVirtualKeyCode": vk}
        self.call("Input.dispatchKeyEvent", dict(base, type="rawKeyDown"))
        if key == "Enter":
            self.call("Input.dispatchKeyEvent", dict(base, type="char", text="\r"))
        self.call("Input.dispatchKeyEvent", dict(base, type="keyUp"))

    def close(self):
        try:
            self.ws.close()
        finally:
            self.proc.terminate()


def main():
    chrome = Chrome()
    failures = []
    try:
        for width in WIDTHS:
            chrome.call("Emulation.setDeviceMetricsOverride", {
                "width": width, "height": 900, "deviceScaleFactor": 1, "mobile": width < 760,
            })
            chrome.call("Page.navigate", {"url": URL})
            for _ in range(60):
                try:
                    ready = chrome.js("document.readyState === 'complete' && !!document.querySelector('.site-header')")
                except RuntimeError:
                    ready = False
                if ready:
                    break
                time.sleep(0.2)
            else:
                failures.append(f"{width}px: page did not load")
                continue

            over = chrome.js("""(() => {
              const vw = window.innerWidth;
              const bad = [...document.querySelectorAll('body *')].filter(el => {
                const r = el.getBoundingClientRect();
                const s = getComputedStyle(el);
                if (s.display === 'none' || s.visibility === 'hidden' || r.width === 0) return false;
                return r.right > vw + 1 || r.left < -1;
              }).slice(0, 10).map(el => el.tagName + '.' + el.className);
              return {vw, sw: document.documentElement.scrollWidth, bad};
            })()""")
            if over["sw"] > over["vw"]:
                failures.append(f"{width}px: horizontal scroll {over['sw']} > {over['vw']}")
            if over["bad"]:
                failures.append(f"{width}px: elements outside viewport: {over['bad']}")

            anchors = chrome.js("""(() => {
              const h = document.querySelector('.site-header').getBoundingClientRect().height;
              return {h, values: [...document.querySelectorAll('section[id]')].map(s => ({
                id: s.id, sm: getComputedStyle(s).scrollMarginTop, need: (h + 16) + 'px'
              }))};
            })()""")
            for a in anchors["values"]:
                if a["sm"] != a["need"]:
                    failures.append(f"{width}px: {a['id']} scroll-margin {a['sm']} != {a['need']}")

            profile = chrome.js("""(() => ({
              h1: document.querySelectorAll('h1').length,
              name: document.querySelector('h1')?.textContent.trim(),
              text: document.body.innerText,
              links: [...document.querySelectorAll('.profile-links__nav a, .nav a')].map(a => a.getAttribute('href'))
            }))()""")
            if profile["h1"] != 1 or profile["name"] != OWNER_H1:
                failures.append(f"{width}px: profile H1 = {profile}")
            if "Ник: inpdev" not in profile["text"] or "inpdev" not in profile["text"]:
                failures.append(f"{width}px: profile info missing")
            if not {"/lead/", "/tutoring/"} <= set(profile["links"]):
                failures.append(f"{width}px: section links = {profile['links']}")
            if profile["text"].count("Записаться") or profile["text"].count("Цены"):
                failures.append(f"{width}px: marketing on homepage")

            if width < 760:
                menu_visible = chrome.js("getComputedStyle(document.querySelector('.mobile-menu')).display !== 'none'")
                nav_hidden = chrome.js("getComputedStyle(document.querySelector('.nav')).display === 'none'")
                if not (menu_visible and nav_hidden):
                    failures.append(f"{width}px: mobile menu visibility wrong")
                chrome.js("document.querySelector('.mobile-menu summary').focus()")
                chrome.key("Enter", "Enter", 13)
                mopen = chrome.js("document.querySelector('.mobile-menu').open")
                chrome.key("Enter", "Enter", 13)
                mclosed = chrome.js("!document.querySelector('.mobile-menu').open")
                if not (mopen and mclosed):
                    failures.append(f"{width}px: mobile menu keyboard toggle failed")

            chrome.call("Input.dispatchKeyEvent", {"type": "keyDown", "key": "Tab", "code": "Tab",
                                                   "windowsVirtualKeyCode": 9, "nativeVirtualKeyCode": 9})
            chrome.call("Input.dispatchKeyEvent", {"type": "keyUp", "key": "Tab", "code": "Tab",
                                                   "windowsVirtualKeyCode": 9, "nativeVirtualKeyCode": 9})
            focus = chrome.js("""(() => {
              const el = document.activeElement;
              const s = getComputedStyle(el);
              return {tag: el.tagName, text: el.textContent.trim().slice(0, 24),
                      outline: s.outlineWidth, style: s.outlineStyle, color: s.outlineColor};
            })()""")
            if focus["style"] == "none" or focus["outline"] == "0px":
                failures.append(f"{width}px: focus not visible: {focus}")
            print(f"{width}px: sw={over['sw']} header={anchors['h']} focus={focus['tag']}/{focus['outline']}")
    finally:
        chrome.close()

    if failures:
        print("FAIL:")
        for f in failures:
            print(" -", f)
        return 1
    print("DYNAMIC CHECKS OK")
    return 0


if __name__ == "__main__":
    sys.exit(main())
