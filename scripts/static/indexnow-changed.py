#!/usr/bin/env python3
"""Подаёт в IndexNow только те страницы сборки, что изменились с прошлой подачи.

Сравниваются title, description и <main>: правка шапки, подвала или версии CSS
не считается изменением страницы. Отпечатки лежат в indexnow-state.json (не в git);
без этого файла уйдут все адреса из sitemap.
  --dry   показать, что ушло бы, ничего не отправляя и не запоминая
"""
import hashlib, json, pathlib, re, subprocess, sys

HERE = pathlib.Path(__file__).resolve().parent
ROOT = HERE.parent.parent
DIST = HERE / "dist"
STATE = HERE / "indexnow-state.json"
BASE = "https://prodom-expert.com"


def fingerprint(url):
    path = url[len(BASE):]
    f = DIST / path.lstrip("/")
    if path.endswith("/") or not path:
        f = f / "index.html"
    if not f.is_file():
        return None
    html = f.read_text(encoding="utf-8")
    parts = [m.group(0) for rx in (r"<title>.*?</title>", r'<meta name="description"[^>]*>', r"<main\b.*?</main>")
             if (m := re.search(rx, html, re.S))]
    text = re.sub(r"\?v=\d+", "", "".join(parts) or html)
    return hashlib.sha256(text.encode()).hexdigest()[:16]


urls = []
for name in ("sitemap.xml", "sitemap-feeds.xml"):
    urls += re.findall(r"<loc>([^<]+)</loc>", (DIST / name).read_text(encoding="utf-8"))
now = {u: h for u in dict.fromkeys(urls) if u.startswith(BASE) and (h := fingerprint(u))}
old = json.loads(STATE.read_text()) if STATE.is_file() else {}
changed = [u for u, h in now.items() if old.get(u) != h]
changed += [u for u in old if u not in now]  # пропавшие адреса тоже сообщаем

if not changed:
    print("IndexNow: изменённых страниц нет.")
    sys.exit(0)
if "--dry" in sys.argv:
    print(f"IndexNow (dry): {len(changed)} URL", *changed[:10], sep="\n  ")
    sys.exit(0)
code = subprocess.call(["php", str(ROOT / "scripts" / "indexnow.php"), *changed])
if code == 0:
    STATE.write_text(json.dumps(now, indent=0, sort_keys=True))
sys.exit(code)
