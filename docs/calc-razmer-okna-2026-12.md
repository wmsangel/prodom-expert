# Калькулятор `/calc/razmer-okna/` (2026-12)

Ветка: `cursor/calc-razmer-okna`.

Файлы: `calc-forms/razmer-okna.html`, `includes/all-calculators-meta.php`, `sitemap.xml`.

Формулы совпадают со статьёй `zamery-okon-dlya-zakaza` (блок «Шаг 3»).

## Примеры проверки

| # | Вход | Ожидаемый габарит рамы | Калькулятор | Примечания |
|---|---|---|---|---|
| 1 | Без четверти: 1500×1450, зазор 20, верх 20, профиль 30, низ 10 | 1460×1390 мм | 1460×1390 мм | Пример из статьи |
| 2 | С четвертью: свет 1400×1400, заход 25, верхний заход 25, профиль 30, внутр. 1500 | 1450×1395 мм | 1450×1395 мм | Контроль: запас 50 мм |
| 3 | Без четверти: 380×1200 + диагонали 1250 и 1270 | 340×1140 мм | 340×1140 мм | Предупреждения: проём &lt;400 мм; перекос диагоналей &gt;10 мм |

## Проверки

- `php -l includes/all-calculators-meta.php` → 0
- `node --check` на `<script>` → 0
- `bash scripts/static/build.sh` → 0; `offers.js` восстановлен
- dist: form `data-calc="razmer-okna"`, один h1, canonical `https://prodom-expert.com/calc/razmer-okna/`, title ≤60
- ссылка на `/calc/razmer-okna/` в `calculators/index.html` и в `izn-tools.json`
- на статьях related (`zamery-okon-dlya-zakaza`, `zamery-okon-chastye-voprosy`) ссылка на калькулятор есть
- внутренние ссылки лендинга существуют в dist
