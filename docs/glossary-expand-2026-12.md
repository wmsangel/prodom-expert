# Словарь: расширение 12 терминов (2026-12)

Файл: `includes/all-glossary-meta.php`. Ветка: `cursor/glossary-expand`.

Подсчёт слов — `str_word_count(strip_tags(body))` с кириллицей (как в промпте).

| Термин | Слов до | Слов после | Добавленные ссылки |
|---|---:|---:|---|
| profil-gkl | 66 | 273 | `/calc/gipsokarton/`, `/article/gipsokarton-peregorodki-i-potolki/`, `/article/provodka-v-gipsokartone-normy/` |
| reduktor-davleniya | 49 | 231 | `/article/reduktor-davleniya-vody-v-kvartire/`, `/article/filtry-dlya-vody-v-kvartiru/`, `/slovar/kollektor/` |
| gruntovka | 68 | 237 | `/article/gruntovka-sten-osnovy/`, `/slovar/shpaklevka/`, `/calc/shpaklevka/` |
| mayaki | 65 | 239 | `/article/shtukaturka-sten/`, `/article/samovyiravnivayushayasya-styazhka-i-mayaki/`, `/calc/shtukaturka/`, `/calc/styazhka/` |
| styazhka-pola | 86 | 242 | `/article/styazhka-pola-suhaya-ili-mokraya/`, `/article/samovyiravnivayushayasya-styazhka-i-mayaki/`, `/calc/styazhka/` |
| nalivnoy-pol | 74 | 230 | `/article/samovyiravnivayushayasya-styazhka-i-mayaki/`, `/article/styazhka-pola-suhaya-ili-mokraya/`, `/slovar/gruntovka/` |
| gidroizolyaciya | 68 | 222 | `/article/gidroizolyatsiya-vannoy/`, `/article/dushevoy-trap-i-uklon-pola/`, `/calc/gidroizolyaciya/` |
| zatirka | 63 | 220 | `/article/ukladka-plitki-v-vannoy/`, `/calc/plitka/`, `/calc/plitochnyy-kley/` |
| plintus | 69 | 221 | `/article/moldingi-i-plintusy-stykovka/`, `/calc/plintus/`, `/slovar/laminat/` |
| laminat | 72 | 266 | `/article/ukladka-laminata/`, `/article/napolnye-pokrytiya-sravnenie-2026/`, `/calc/laminat/` |
| kollektor | 51 | 264 | `/article/kollektornaya-razvodka-vody/`, `/slovar/reduktor-davleniya/`, `/calc/vodyanoy-teplyy-pol/` |
| penopleks | 54 | 253 | `/article/kak-vybrat-uteplitel-dlya-sten/`, `/article/uteplenie-sten-kvartiry-iznutri/`, `/calc/uteplitel-tolshchina/`, `/calc/tochka-rosy/`, `/slovar/minvata/` |

## SEO (добавлены, если не было)

- profil-gkl, reduktor-davleniya, gruntovka, styazhka-pola, nalivnoy-pol, laminat, kollektor, penopleks — новые `seo_title`/`seo_desc` (≤60 / ≤160).
- mayaki, gidroizolyaciya, zatirka, plintus — уже имели SEO, не переписывались.

## Проверки

- `php -l includes/all-glossary-meta.php` → 0
- все 12 терминов ≥ 220 слов
- все новые `href` на `/article|calc|slovar/` существуют в реестрах
- `bash scripts/static/build.sh` → 0; `offers.js` восстановлен; в логе нет Fatal/Warning
