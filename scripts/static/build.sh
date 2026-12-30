#!/usr/bin/env bash
# build.sh — статическая сборка сайта для Cloudflare Pages (prodom-expert.com).
# Обходит локальный PHP-рендер (router.php) по всем URL из sitemap.xml + embeds,
# копирует статику, меняет домен .ru→.com в sitemap/robots, кладёт _headers/_redirects.
# Запуск:  bash scripts/static/build.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
OUT="$ROOT/scripts/static/dist"
PORT=8099
NEW="prodom-expert.com"
OLD="prodom-expert.ru"
BASE="http://127.0.0.1:$PORT"

cd "$ROOT"
rm -rf "$OUT"; mkdir -p "$OUT"

# 1) Локальный сервер с canonical=.com
SITE_CANONICAL="https://$NEW" php -S 127.0.0.1:$PORT -t . scripts/static/router.php >/tmp/static-build.log 2>&1 &
SRV=$!
trap 'kill $SRV 2>/dev/null || true' EXIT
sleep 1.5

fetch() { # $1 = path, $2 = outfile
  local code; code=$(curl -s -o "$2" -w "%{http_code}" "$BASE$1")
  [ "$code" = "200" ] || echo "  ⚠ $1 → $code"
}

# 1b) Тесты расчётов инструментов
node scripts/static/test-smeta-check.js
node scripts/static/test-shield.js

# 2) Список путей: из sitemap.xml (352) + embed-страницы калькуляторов + /search.php.
PATHS=$(grep -oE '<loc>[^<]+</loc>' sitemap.xml | sed -E 's#</?loc>##g; s#https://'"$OLD"'##')
CALCS=$(php -r 'require "includes/all-calculators-meta.php"; foreach(array_keys(domexpert_all_calculators_meta()) as $s) echo "/embed/calc/$s/\n";')

n=0
while IFS= read -r p; do
  [ -z "$p" ] && continue
  case "$p" in
    */) out="$OUT$p"index.html ;;         # чистый URL → index.html
    *.php) out="$OUT$p" ;;                  # .php-страница → файл как есть
    *) out="$OUT$p/index.html" ;;
  esac
  mkdir -p "$(dirname "$out")"
  fetch "$p" "$out"
  n=$((n+1))
done <<< "$PATHS
$CALCS
/search.php"

# 2b) Пагинация категорий (/category/<рубрика>/page/N/): ссылки берём из уже собранных страниц рубрик.
for cf in "$OUT"/category/*/index.html; do
  [ -f "$cf" ] || continue
  for pg in $(grep -oE '/category/[a-z0-9-]+/page/[0-9]+/' "$cf" | sort -u); do
    mkdir -p "$OUT$pg"; fetch "$pg" "$OUT${pg}index.html"
  done
done
# 2c) RSS-лента и манифест (на них ссылается <head> каждой страницы)
fetch "/rss.php" "$OUT/rss.php"
cp site.webmanifest "$OUT/" 2>/dev/null || true

# 3) Статика: assets, favicon, ads.txt (ads.txt пустой — AdSense снят 21.11.2026)
cp -R assets "$OUT/assets"
cp favicon.ico ads.txt "$OUT/" 2>/dev/null || true
cp llms.txt bdc0699bb43e072d7f5351a49c7f95f3.txt "$OUT/"
# Адресов старого домена в выдаче быть не должно: его выкупят другие.
# (проверка — ниже, после сборки)

# 3-404) Страница 404. Cloudflare Pages отдаёт dist/404.html со статусом 404 на
# любой несуществующий путь (иначе Pages отдавал бы главную 200 = soft-404).
# Рендерим 404.php локально (сервер отдаёт её с кодом 404 — пишем тело как есть).
curl -s "$BASE/404.php" -o "$OUT/404.html"

# 3a) Cloudflare Pages Functions (форма → Telegram) НЕ кладём в dist: wrangler
# ищет ./functions рядом с папкой ассетов. Деплой — из scripts/static/:
#   cd scripts/static && npx wrangler pages deploy dist --project-name=prodom-expert
# JS формы на статике шлёт на /api/feedback (Function), а не на PHP.
sed -i '' 's#/feedback\.php#/api/feedback#g' "$OUT/assets/js/main.js" 2>/dev/null || \
  sed -i 's#/feedback\.php#/api/feedback#g' "$OUT/assets/js/main.js"

# 3a-bis) Карта партнёрских целей для Function /go/<id> — выгружаем из affiliate.php,
# чтобы .com редиректил на те же deeplink, что и .ru (единый источник правды).
php -r '
require "includes/affiliate.php";
$m = domexpert_go_targets();
$json = json_encode($m, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
$out = "// АВТО-ГЕНЕРАЦИЯ build.sh из includes/affiliate.php — руками не править.\n";
$out .= "// Карта id → партнёрский deeplink для functions/go/[id].js (.com).\n";
$out .= "export const OFFERS = ".$json.";\n";
$dl = json_encode(domexpert_go_deeplinks(), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
$out .= "// Категорийные диплинки: оффер → слаг страницы (?p=) → адрес категории магазина.\n";
$out .= "export const DEEPLINKS = ".$dl.";\n";
file_put_contents("scripts/static/functions/go/offers.js", $out);
fwrite(STDERR, "  ✓ offers.js: ".count($m)." партнёрских целей для /go\n");
'

# 3a-ter) Словарь инструментов для сетевого маячка: /izn-tools.json (slug → название).
IZN_OUT="$OUT" php -r '
require "includes/all-calculators-meta.php";
$calcs = domexpert_all_calculators_meta();
$tools = [];
foreach ($calcs as $slug => $c) {
  if (!is_array($c) || $slug === "related") { continue; }
  $tools[$slug] = $c["h1"] ?? $c["title"] ?? $slug;
}
$json = json_encode(["site"=>"prodom-expert.com","tools"=>$tools], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
file_put_contents(getenv("IZN_OUT")."/izn-tools.json", $json);
fwrite(STDERR, "  ✓ izn-tools.json: ".count($tools)." инструментов\n");
'

# 3b) Поиск: статический индекс Pagefind + его UI на странице /search.php.
if npx -y pagefind --site "$OUT" >/tmp/pagefind.log 2>&1 && [ -f "$OUT/search.php" ]; then
  python3 - "$OUT/search.php" <<'PY'
import sys
f = sys.argv[1]
snip = '''<link href="/pagefind/pagefind-ui.css" rel="stylesheet">
<script src="/pagefind/pagefind-ui.js"></script>
<div id="pagefind-search" class="container" style="margin:24px auto;max-width:880px"></div>
<script>addEventListener("DOMContentLoaded",function(){var q=(new URLSearchParams(location.search)).get("q")||"";new PagefindUI({element:"#pagefind-search",showImages:false,showSubResults:true,translations:{placeholder:"Поиск по сайту ДомЭксперт",zero_results:"Ничего не найдено: «[SEARCH_TERM]»"}});var t=null;document.getElementById("pagefind-search").addEventListener("input",function(e){var n=(e.target.value||"").trim().length;clearTimeout(t);if(n<3)return;var tries=0;t=setTimeout(function send(){var m=document.querySelector("#pagefind-search .pagefind-ui__message"),x=m?m.textContent:"",done=/результат|не найдено/i.test(x);if(!done&&tries++<10){t=setTimeout(send,700);return}var r=done&&!/не найдено/i.test(x)&&/\\d+/.exec(x);if(window.duTrack)window.duTrack("search",{kind:"site",len:n,results:r?+r[0]:0})},1500)});if(q){var i=document.querySelector("#pagefind-search input");if(i){i.value=q;i.dispatchEvent(new Event("input"));}}});</script>'''
s = open(f, encoding='utf-8').read()
s = s.replace('</body>', snip + '\n</body>', 1)
open(f, 'w', encoding='utf-8').write(s)
PY
  echo "  ✓ Pagefind проиндексирован, UI внедрён в /search.php"
else
  echo "  ⚠ Pagefind/search не отработал (см. /tmp/pagefind.log) — поиск добавить отдельно"
fi

# 4) sitemap/robots/rss — с доменом .com
for f in sitemap.xml sitemap-feeds.xml sitemap_index.xml; do
  [ -f "$f" ] && sed "s#$OLD#$NEW#g" "$f" > "$OUT/$f"
done
# lastmod в sitemap_index — самая свежая дата из самих карт, а не вписанная руками
python3 scripts/static/sitemap-index-lastmod.py "$OUT"
grep -v -e "sitemap-move" -e "Только на .ru" robots.txt | sed "s#$OLD#$NEW#g" > "$OUT/robots.txt"

# 5) Cloudflare Pages: .php отдаём как HTML; rss.php — как XML
cat > "$OUT/_headers" <<'HED'
# 301-катовер выполнен 31.10.2026: .com — основной домен, индексируется.
# (Редиректор /go/ ставит свой X-Robots-Tag: noindex в самой Function.)
/*.php
  Content-Type: text/html; charset=utf-8
/rss.php
  Content-Type: application/rss+xml; charset=utf-8
# Заголовки безопасности (аудит 13.11): HSTS на год, без preload и includeSubDomains.
/*
  Strict-Transport-Security: max-age=31536000
  X-Content-Type-Options: nosniff
  Referrer-Policy: strict-origin-when-cross-origin
# ads.txt — короткий кэш: чтобы изменения (снятие AdSense) не висели на краю CF.
/ads.txt
  Cache-Control: public, max-age=300, s-maxage=300
HED

# 5b) Заглушки и демо-данные (правило владельца 08.12.2026): код возврата 1 роняет сборку (set -e)
python3 -I "$ROOT/scripts/static/check-stubs.py" "$OUT"

# 6) Отчёт
kill $SRV 2>/dev/null || true; trap - EXIT
html=$(find "$OUT" -name '*.html' | wc -l | tr -d ' ')
php=$(find "$OUT" -name '*.php' | wc -l | tr -d ' ')
# Старый домен .ru истечёт и достанется другому: в выдаче на .com его быть не должно.
if grep -rIl "prodom-expert\.ru" "$OUT" >/tmp/ru-refs.log 2>/dev/null; then
  echo "ОШИБКА: ссылки на prodom-expert.ru в выдаче:"; head -20 /tmp/ru-refs.log; exit 1
fi
echo "Готово: $html .html + $php .php страниц, обойдено $n маршрутов → $OUT"
