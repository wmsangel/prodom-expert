#!/usr/bin/env python3
"""Проверка собранного сайта на заглушки и демо-данные (правило владельца от 08.12.2026).

Запуск: python3 scripts/static/check-stubs.py [папка dist]. Код возврата 1 — сборка падает.
1) в ВИДИМОМ тексте любой страницы нет слов-заглушек (атрибуты placeholder= у полей не считаются);
2) страницы с расчётными ставками/ценами (DATA_PAGES) содержат видимую строку «Источник» с датой.
Слова вида «вставьте», «заглушка» (сантехника, ПВХ) в список не входят: в тексте ремонта они обычные.
"""
import glob, html, re, sys

DIST = sys.argv[1] if len(sys.argv) > 1 else 'scripts/static/dist'
STUB = re.compile(r"\b(placeholder|lorem|ipsum|TODO|FIXME|TBD|coming soon|dummy|"
                  r"скоро появится|скоро будет|тестовый текст|до запуска|before launch|"
                  r"демо[- ]?данн\w*|данные для примера|текст-?рыба)\b", re.I)
# страницы, где на странице стоят расчётные ставки или цены: нужна видимая строка источника с датой
DATA_PAGES = ['calc/smeta-remonta', 'calc/stoimost-remonta-za-m2', 'calc/kraska','calc/gipsokarton', 'calc/vodyanoy-teplyy-pol', 'calc/sechenie-kabelya', 'calc/gidroizolyaciya', 'calc/plitochnyy-kley', 'calc/sekcii-radiatorov', 'calc/laminat', 'slovar/podrozetnik','slovar/balkonnyy-blok','slovar/otkosy','slovar/plintus','slovar/sekciya-radiatora','slovar/shtroba','slovar/zatirka','slovar/podlozhka','slovar/gidroizolyaciya', 'slovar/difavtomat','slovar/reduktor-davleniya','slovar/shpaklevka', 'article/podgotovka-sten-pod-pokrasku']   # новые страницы с расценками добавлять сюда: без источника сборка падает
# Известный долг (09.12): ставки калькуляторов зашиты в код без видимого источника. Сборку не роняем,
# пока владелец не решит (реальные источники или noindex); печатается в каждой сборке. См. ROADMAP.
DEBT_PAGES = []
# точка внутри даты (10.12.2026) не обрывает предложение: «цифра.цифра» допускается
SOURCE = re.compile(r"Источник[и]?:?(?:[^.]|(?<=\d)\.(?=\d)){0,200}?(20\d\d)", re.I)

# Решение владельца 27.12.2026: сквозных списков сайтов сети нет. Ссылка на сайт сети допустима
# только по смыслу в тексте, поэтому один домен не может стоять больше чем на NET_MAX страницах.
# izagorodnyi.dev («кто сделал») сюда не входит.
NETWORK = ('24zdorovie.com', 'calclumen.com', 'thecryptotools.com', 'costtrek.com', 'iznkit.com',
           'izngames.com', 'izntools.com', 'bilimjol.com', 'foldoutkit.com', 'foundaday.com',
           'dasha-motion.com', 'ocrsnip.com', 'testsweep.com', 'pawdget.com')
NET_MAX = 3
NET_LINK = re.compile(r'<a\b[^>]*?href="https?://(?:www\.)?(' + '|'.join(map(re.escape, NETWORK)) + r')\b', re.I)

# Ссылки на источники (правило 28.12): новая внешняя ссылка не проходит, пока её не открыли, не сверили
# и не записали в verified-sources.txt. Подписи к фото и сайты сети сюда не входят.
VERIFIED = {l.strip() for l in open('scripts/static/verified-sources.txt', encoding='utf-8') if l.startswith('http')}
NOT_SOURCE = re.compile(r'^https?://(?:[\w-]+\.)*(prodom-expert\.(?:com|ru)|flickr\.com|wikimedia\.org|creativecommons\.org|'
                        r'rawpixel\.com|stocksnap\.io|wordpress\.org|brooklynmuseum\.org|museumsvictoria\.com\.au|t\.me|'
                        r'izagorodnyi\.dev|iznkit\.com)([/:?#]|$)')
EXT_LINK = re.compile(r'<a\s[^>]*?href="(https?://[^"]+)"')

def visible(path):
    s = open(path, encoding='utf-8').read()
    s = re.sub(r'<(script|style|noscript)\b.*?</\1>', '', s, flags=re.S | re.I)
    s = re.sub(r'<!--.*?-->', '', s, flags=re.S)
    return html.unescape(re.sub(r'<[^>]+>', ' ', s))

bad = []
pages = 0
net = {}
unverified = {}
for f in glob.glob(DIST + '/**/*.html', recursive=True):
    rel = f.split('dist/')[-1]
    if rel.startswith('pagefind'):
        continue
    pages += 1
    for u in EXT_LINK.findall(open(f, encoding='utf-8').read()):
        u = html.unescape(u)
        if not NOT_SOURCE.match(u) and u not in VERIFIED:
            unverified.setdefault(u, rel)
    for d in set(NET_LINK.findall(open(f, encoding='utf-8').read())):
        net.setdefault(d.lower(), []).append(rel)
    t = visible(f)
    for m in STUB.finditer(t):
        bad.append(f'{rel}: «{m[0]}» … {re.sub(chr(10), " ", t[max(0, m.start()-40):m.end()+40]).strip()}')
for p in DATA_PAGES:
    try:
        t = visible(f'{DIST}/{p}/index.html')
    except FileNotFoundError:
        bad.append(f'{p}: страницы нет в сборке'); continue
    if not SOURCE.search(t):
        bad.append(f'{p}: нет видимой строки «Источник … 20ГГ» для расценок')
for u, rel in unverified.items():
    bad.append(f'{rel}: ссылка на источник не сверена (verified-sources.txt): {u}')
# Калькулятор внутри статьи («своё» на странице): у каждой статьи из карты он есть и с датированными источниками
EMBEDS = re.findall(r"^\s*'([a-z0-9-]+)' => \['([a-z0-9-]+)',", open('includes/article-embed-calc.php', encoding='utf-8').read(), re.M)
if len(EMBEDS) < 20:
    bad.append(f'калькуляторы в статьях: в карте только {len(EMBEDS)}')
for art, calc in EMBEDS:
    try:
        raw = open(f'{DIST}/article/{art}/index.html', encoding='utf-8').read()
    except FileNotFoundError:
        bad.append(f'article/{art}: страницы нет в сборке'); continue
    if f'data-article-calc="{calc}"' not in raw or f'DomCalc.register(\'{calc}\'' not in raw:
        bad.append(f'article/{art}: нет калькулятора {calc}')
    elif not re.search(r'Источники расчёта, проверены \d{1,2} \w+ 20\d\d', raw):
        bad.append(f'article/{art}: у калькулятора нет даты проверки источников')
# Схемы терминов: у каждого термина из генератора схема есть на странице, и у страницы есть датированные источники
DIAGRAMS = re.findall(r"^    '([a-z0-9-]+)' => \['", open('includes/glossary-diagrams.php', encoding='utf-8').read(), re.M)
if len(DIAGRAMS) < 10:
    bad.append(f'схемы словаря: только {len(DIAGRAMS)}')
for slug in DIAGRAMS:
    try:
        raw = open(f'{DIST}/slovar/{slug}/index.html', encoding='utf-8').read()
    except FileNotFoundError:
        bad.append(f'slovar/{slug}: страницы нет в сборке'); continue
    if '<figure class="term-diagram">' not in raw:
        bad.append(f'slovar/{slug}: нет схемы')
    if not re.search(r'Источники проверены \d{1,2} \w+ 20\d\d', raw):
        bad.append(f'slovar/{slug}: у схемы нет датированных источников')
for d, on in net.items():
    if len(on) > NET_MAX:
        bad.append(f'сквозная ссылка сети: {d} на {len(on)} страницах, например {sorted(on)[:3]}')
listed = {r for on in net.values() for r in on}
for r in sorted(listed):
    n = sum(r in on for on in net.values())
    if n > 2:
        bad.append(f'{r}: список сайтов сети ({n} разных доменов на одной странице)')
debt = []
for p in DEBT_PAGES:
    try:
        if not SOURCE.search(visible(f'{DIST}/{p}/index.html')):
            debt.append(p)
    except FileNotFoundError:
        pass
for p in debt:
    print(f'check-stubs: ДОЛГ — {p}: расценки без видимого источника с датой')
if bad:
    print(f'check-stubs: НАЙДЕНО {len(bad)} проблем на {pages} страницах:')
    print('\n'.join('  ' + b for b in bad[:40]))
    sys.exit(1)
print(f'check-stubs: заглушек нет ({pages} страниц); страниц с долгом по источникам: {len(debt)}')
