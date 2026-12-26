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
DATA_PAGES = ['calc/smeta-remonta', 'calc/stoimost-remonta-za-m2', 'calc/kraska','calc/gipsokarton', 'calc/vodyanoy-teplyy-pol', 'calc/sechenie-kabelya', 'slovar/podrozetnik','slovar/balkonnyy-blok','slovar/otkosy','slovar/plintus','slovar/sekciya-radiatora','slovar/shtroba','slovar/zatirka','slovar/podlozhka','slovar/gidroizolyaciya', 'article/podgotovka-sten-pod-pokrasku']   # новые страницы с расценками добавлять сюда: без источника сборка падает
# Известный долг (09.12): ставки калькуляторов зашиты в код без видимого источника. Сборку не роняем,
# пока владелец не решит (реальные источники или noindex); печатается в каждой сборке. См. ROADMAP.
DEBT_PAGES = []
# точка внутри даты (10.12.2026) не обрывает предложение: «цифра.цифра» допускается
SOURCE = re.compile(r"Источник[и]?:?(?:[^.]|(?<=\d)\.(?=\d)){0,200}?(20\d\d)", re.I)

def visible(path):
    s = open(path, encoding='utf-8').read()
    s = re.sub(r'<(script|style|noscript)\b.*?</\1>', '', s, flags=re.S | re.I)
    s = re.sub(r'<!--.*?-->', '', s, flags=re.S)
    return html.unescape(re.sub(r'<[^>]+>', ' ', s))

bad = []
pages = 0
for f in glob.glob(DIST + '/**/*.html', recursive=True):
    rel = f.split('dist/')[-1]
    if rel.startswith('pagefind'):
        continue
    pages += 1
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
