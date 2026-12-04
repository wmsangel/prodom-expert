# Аудит dist (SEO, a11y, партнёрки, события) — 2026-12

Ветка: `cursor/audit-dist`. Сборка: `scripts/static/dist/` после `bash scripts/static/build.sh` (exit 0). Код сайта не менялся.

Проверено страниц: **397** HTML/PHP в dist (≈389 `.html`).

## Сводка

| # | Пункт | Затронуто страниц | Серьёзность |
|---|---|---:|---|
| 1 | `<title>` пусто / дубли / >60 | 0 / 0 / **119** | высокая |
| 1b | `meta description` пусто / дубли / &lt;70 / &gt;170 | **29** / 0 / **6** / 0 | средняя |
| 2 | не 1×`<h1>` / пропуск уровней / пустые заголовки | 0 / 0 / 0 | — |
| 3 | canonical отсутствует / не `.com` / cross | 0 / 0 / 1 (404) | низкая |
| 3b | `prodom-expert.ru` в HTML | 0 вредоносных `href`; упоминания в JS allowlist / примерах iframe | низкая |
| 4 | robots embed/search noindex; sitemap ↔ dist | embed OK; search OK; **36** pagination URL битые; sitemap↔файлы OK | высокая |
| 5 | битые внутренние ссылки / осиротевшие | **36** реальных (+ служебные `/rss.php`, `/site.webmanifest`); сирот **0** | высокая |
| 6 | JSON-LD parse / Organization.founder / пустые поля | 0 ошибок; founder **есть** (`@graph`); пустых Article/Breadcrumb **0** | — |
| 7 | партные `/go/...` и партнёрские хосты в HTML | **0** | — |
| 8 | сеть без nofollow; `partner-card` не только main/about | **0** / только `index.html`, `about.php` | — |
| 9 | `data-geo` без `hidden` | **0** | — |
| 10 | img без alt/wh/loading; пустые `<a>`/`<button>`; label форм | alt **0**; wh/loading только у трекера Метрики; пустые a/button **0**; honeypot/embed без label на **31** calc | низкая |
| 11 | `lang=ru`, viewport, width&gt;100% | 0 / 0 / 0 | — |
| 12 | calc.js / main.js / duTrack / утечки search | calc OK; main на обычных OK (нет на embed — ожидаемо); affiliate+outbound OK; утечек **0** | — |
| 13 | `_headers` / CSP | HSTS, nosniff, Referrer-Policy есть; **CSP нет** | средняя |

## Топ-15 правок

### 1. Короткие `seo_title` у ~97 статей (title &gt; 60)
**Где:** `includes/all-articles-meta.php`, потребление в `article.php` (`$meta['seo_title']`).  
**Что:** добавить `'seo_title' => '…'` (35–60 знаков) перед `'title'` у записей с длинным title.  
**Усилие:** M (массовая правка; отдельная ветка `cursor/seo-titles` уже готовит это).  
**Пример:**
```php
'kak-vybrat-brigadu-dlya-remonta' => ['cat' => 'sovety', 'seo_title' => 'Как выбрать бригаду для ремонта: договор и приёмка', 'title' => 'Как выбрать бригаду…', …],
```

### 2. Укоротить title хабов и части калькуляторов
**Где:** шаблоны `calculators.php` / `vidzhety.php` / `slovar.php`; `includes/all-calculators-meta.php` (`title`).  
**Что:** хабы — короткий title ≤60 с брендом через `du_page_title`; у calc с `mb_strlen(title)>60` обрезать title или завести отдельное поле.  
**Примеры >60:** `calculators/` (74), `vidzhety/` (68), `slovar/` (71), `calc/vodyanoy-teplyy-pol/` (69), `calc/gipsokarton/` (64).  
**Усилие:** S–M.

### 3. Собрать страницы пагинации категорий в dist
**Где:** `category.php` (ссылки `/category/{cat}/page/{n}/`), краулер `scripts/static/build.sh` + `scripts/static/router.php`.  
**Что:** 36 URL вида `/category/okna/page/2/` ссылаются из HTML, но в dist есть только `/category/*/index.html`. Нужно, чтобы статический краулер обходил пагинацию (или отдавать page/1 → canonical на `/category/x/`).  
**Усилие:** M.  
**Симптом:** битые внутренние ссылки на всех категориях с &gt;1 страницей.

### 4. Не линковать `page/1/` — вести на `/category/{slug}/`
**Где:** `category.php` (~стр. 199–205).  
**Что:**
```php
// было
href="/category/<?= $catSlug ?>/page/<?= $p ?>/"
// для $p === 1
href="<?= $p === 1 ? "/category/{$catSlug}/" : "/category/{$catSlug}/page/{$p}/" ?>"
```
**Усилие:** S.

### 5. Добавить `/site.webmanifest` в сборку
**Где:** `includes/header.php` (`rel="manifest" href="/site.webmanifest"`), `scripts/static/build.sh`.  
**Что:** скопировать/сгенерировать `site.webmanifest` в `dist/` (сейчас 368 страниц ссылаются на отсутствующий файл).  
**Усилие:** S.

### 6. Добавить `/rss.php` в dist (или убрать link)
**Где:** `includes/header.php` alternate RSS; `build.sh` уже задаёт Content-Type для `/rss.php`, но файла в dist нет.  
**Что:** включить `rss.php` в обход/копирование статики.  
**Усилие:** S.

### 7. Добить короткие `seo_desc` у 6 терминов словаря (&lt;70)
**Где:** `includes/all-glossary-meta.php` — `penopleks`, `konvektor`, `otliv`, `tehnadzor`, `dimmer`, `minvata`.  
**Что:** расширить `seo_desc` / `short` до 70–160 знаков.  
**Пример `dimmer` (49):** дописать применение и совместимость с LED.  
**Усилие:** S.

### 8. `seo_title` для тонких терминов словаря с title&gt;60
**Где:** `includes/all-glossary-meta.php` + шаблон словаря (16 страниц, напр. `klemmnik`, `sechenie-kabelya`, `avtomat`).  
**Что:** поле `seo_title` ≤60, как у статей.  
**Усилие:** S–M.

### 9. Meta description на embed (или осознанный noindex-only)
**Где:** шаблон embed-калькуляторов (29 страниц без description).  
**Что:** либо короткий desc, либо оставить как есть при гарантированном `noindex` (сейчас noindex на embed соблюдён).  
**Усилие:** S (если делать).

### 10. Пиксель Яндекс.Метрики: width/height
**Где:** подключение Метрики в `includes/footer.php` (или аналог).  
**Что:** у `<img src="https://mc.yandex.ru/watch/…">` добавить `width="1" height="1"` (alt уже пустой — OK для трекера).  
**Усилие:** S.

### 11. CSP (рекомендация, не внедрять в этой ветке)
**Где:** блок `_headers` в `scripts/static/build.sh`.  
**Сейчас:** HSTS, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`. CSP нет.  
**Черновик (проверить на staging):**
```
Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://www.google-analytics.com https://mc.yandex.ru https://b.izntools.com; connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://mc.yandex.ru https://b.izntools.com; img-src 'self' data: https: ; style-src 'self' 'unsafe-inline'; frame-src https:; object-src 'none'; base-uri 'self'
```
Нужен аудит всех inline-скриптов и партнёрок перед включением. **Усилие:** M.

### 12. Подписи к honeypot / textarea embed на калькуляторах
**Где:** шаблон calc (блок «встроить», скрытое поле `company`).  
**Что:** `aria-label` на readonly textarea кода встраивания и на honeypot (`aria-hidden="true"` + tabindex=-1 уже есть).  
**Усилие:** S.

### 13. Canonical 404: согласовать путь
**Где:** генерация 404 (`404.php` → `dist/404.html`).  
**Что:** сейчас canonical `https://prodom-expert.com/404.php` при файле `404.html` — либо отдавать как `404.php`, либо canonical на тот URL, который реально открывается. `noindex` на 404 — норма.  
**Усилие:** S.

### 14. Проверить копирование `offers.js` после build
**Где:** `scripts/static/functions/go/offers.js` перезаписывается сборкой.  
**Что:** в процесс/чеклист: всегда `git checkout -- scripts/static/functions/go/offers.js` после build (уже в промптах). Не коммитить артефакт.  
**Усилие:** S (процесс).

### 15. Закрыть title калькуляторов через `seo_title` в meta (опционально)
**Где:** `includes/all-calculators-meta.php` + `calc.php` (сейчас только `du_page_title($calc['title'])`).  
**Что:** по аналогии со статьями — опциональный `seo_title`, чтобы не укорачивать H1.  
```php
$pageTitle = !empty($calc['seo_title']) ? $calc['seo_title'] : du_page_title($calc['title']);
```
**Усилие:** S + контент.

## Что проверено и чисто

1. Пустых и дублирующихся `<title>` нет; проблема только длина (119).  
2. Ровно один `<h1>`, без пропусков h2→h3 и пустых заголовков.  
3. Canonical есть у всех; всегда `https://prodom-expert.com/…` без query (кроме нюанса 404.php).  
4. `/embed/*` и `search.php` — `noindex`; остальные индексируемые; sitemap-записи имеют файлы; noindex не в sitemap.  
5. Партнёрские ссылки только через `href="#"` + `data-go`/`data-gop` + `rel="sponsored nofollow noopener"`; прямых `/go/` и хостов dhwnh/yknhc/… в HTML нет.  
6. Ссылки на сеть (izagorodnyi.dev и др.) с `nofollow`; `partner-card` только на главной и about.  
7. Блоки `data-geo="RU|NONRU"` с `hidden`.  
8. `lang="ru"`, viewport есть; inline width&gt;100% нет.  
9. Калькуляторы подключают `calc.js`; обычные страницы — `main.js` с `duTrack` для `affiliate_click` и `outbound_click`; утечек `search_term`/`q` в трекинг нет.  
10. JSON-LD валиден; на главной Organization.founder заполнен; у Article/BreadcrumbList пустых полей нет.  
11. Сиротских страниц (0 входящих ссылок) нет.

## Заголовки `_headers` (dist)

- `/*.php` → `Content-Type: text/html; charset=utf-8`
- `/rss.php` → `application/rss+xml`
- `/*` → `Strict-Transport-Security: max-age=31536000`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `/ads.txt` → короткий Cache-Control  
CSP отсутствует — см. пункт 11 топа.
