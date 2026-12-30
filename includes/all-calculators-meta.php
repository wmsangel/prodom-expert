<?php
declare(strict_types=1);

/**
 * Реестр калькуляторов (раздел /calculators/, страницы /calc/<slug>/).
 *
 * При добавлении калькулятора правится только этот файл плюс кладётся разметка
 * в calculators/<slug>.html — листинг, роутер, sitemap и перелинковка со
 * статьями строятся из реестра автоматически.
 *
 * Поле related — слаги статей, к которым калькулятор относится. Оно работает
 * в обе стороны: на странице калькулятора это блок «Разобраться подробнее»,
 * а на странице статьи — блок «Посчитать» (см. includes/article-calculators.php).
 */

/** Группы раздела в порядке вывода. */
function domexpert_calculator_groups(): array
{
  return [
    'smeta'      => ['label' => 'Смета и деньги',    'icon' => '💰',
                     'desc'  => 'Сколько стоит ремонт целиком, за квадратный метр и по этапам работ.'],
    'materialy'  => ['label' => 'Материалы',          'icon' => '📦',
                     'desc'  => 'Сколько купить обоев, краски, плитки и сухих смесей с запасом на подрезку.'],
    'elektrika'  => ['label' => 'Электрика',          'icon' => '💡',
                     'desc'  => 'Сечение кабеля, номиналы автоматов, мощность квартиры и тёплый пол.'],
    'santehnika' => ['label' => 'Сантехника и климат', 'icon' => '🚿',
                     'desc'  => 'Радиаторы, водонагреватель и воздухообмен по площади помещения.'],
  ];
}

/** Все калькуляторы: slug => мета. */
function domexpert_all_calculators_meta(): array
{
  return [
    'planirovshchik-remonta' => [
      'group'    => 'smeta',
      'title'    => 'Планировщик ремонта: план квартиры, смета и материалы',
      'h1'       => 'Планировщик ремонта',
      'desc'     => 'Нарисуйте план квартиры на холсте — планировщик посчитает площади пола, стен и потолков, подберёт материалы с запасом и соберёт смету по этапам со сроками.',
      'lead'     => 'Рисуете комнаты, двери и окна — получаете объёмы, материалы и смету. Считает по геометрии плана, а не по общей квадратуре.',
      'level'    => 'сложный',
      // Своя разметка и своё состояние: общие style.css и calc.js этим тянуть
      // не стоит. Подключаются в calc.php с меткой версии.
      'assetsCss' => ['/assets/css/planner.css'],
      'assetsJs'  => ['/assets/js/planner.js'],
      'related'  => ['obmer-kvartiry-svoimi-rukami', 'plan-kvartiry-gde-vzyat',
                     'vysota-potolka-chistovaya-otmetka', 'skolko-rozetok-nuzhno-v-kvartire',
                     'chto-vhodit-v-remont-pod-klyuch', 'otkuda-berutsya-ceny-na-remont',
                     'smeta-remonta-kvartiry', 'byudzhet-kapitalnogo-remonta-raschet',
                     'raschet-materialov-dlya-remonta', 'posledovatelnost-remonta-chek-list',
                     'chernovaya-otdelka-kvartiry-etapy', 'kapitalnyy-remont-kvartiry-polnyy-gid',
                     'sroki-remonta-kvartiry-po-etapam', 'kontrol-smety-remonta-po-etapam'],
    ],
    'proverka-smety' => [
      'group'    => 'smeta',
      'title'    => 'Проверить смету на ремонт: арифметика, повторы, единицы',
      'h1'       => 'Проверить смету ремонта',
      'desc'     => 'Вставьте позиции сметы: инструмент пересчитает строки и итог, найдёт повторы и несогласованные единицы. Бесплатно, смета не покидает браузер.',
      'lead'     => 'Пересчитывает строки и итог, находит повторы работ и путаницу в единицах. Смета остаётся в вашем браузере.',
      'lead_links' => [
        ['text' => 'Составить свою смету по комнатам', 'url' => '/calc/smeta-po-komnatam/'],
      ],
      'level'    => 'простой',
      // Не калькулятор: без партнёрских блоков и без оговорки «насколько точен расчёт».
      'check'    => true,
      'og'       => '/assets/img/tools/proverka-smety-primer.png',
      'og_size'  => [900, 1020],
      'assetsJs' => ['/assets/js/smeta-check.js'],
      'related'  => ['kontrol-smety-remonta-po-etapam', 'smeta-remonta-kvartiry',
                     'chto-vhodit-v-remont-pod-klyuch', 'otkuda-berutsya-ceny-na-remont'],
    ],
    'smeta-remonta' => [
      'group'    => 'smeta',
      'title'    => 'Калькулятор сметы на ремонт квартиры: по комнатам и этапам',
      'h1'       => 'Смета на ремонт квартиры',
      'desc'     => 'Расчёт сметы по комнатам и этапам работ: демонтаж, черновая отделка, инженерия, чистовая. Отдельно работы и материалы, три уровня отделки, цены 2026 года.',
      'lead'     => 'Считает работы и материалы по этапам для каждой комнаты. Уровень отделки задаёт цену за м², набор этапов — их состав.',
      'lead_links' => [
        ['text' => 'Ремонт частного дома: смета по этапам', 'url' => '/article/smeta-remonta-chastnogo-doma/'],
        ['text' => 'Смета по комнатам с выгрузкой в таблицу', 'url' => '/calc/smeta-po-komnatam/'],
        ['text' => 'Проверить готовую смету', 'url' => '/calc/proverka-smety/'],
      ],
      'level'    => 'сложный',
      'related'  => ['smeta-remonta-kvartiry', 'byudzhet-kapitalnogo-remonta-raschet',
                     'kontrol-smety-remonta-po-etapam', 'raschet-materialov-dlya-remonta',
                     'chernovaya-otdelka-kvartiry-etapy',
                     'sroki-remonta-kvartiry-po-etapam',
                     'remont-pod-sdachu-v-arendu'],
    ],
    'stoimost-remonta-za-m2' => [
      'group'    => 'smeta',
      'title'    => 'Стоимость ремонта за м² — быстрая оценка бюджета',
      'h1'       => 'Быстрая оценка стоимости ремонта',
      'desc'     => 'Прикидка бюджета по площади и типу ремонта: косметический, капитальный, с перепланировкой. Отдельно работы, материалы и запас на непредвиденное.',
      'lead'     => 'Оценка за минуту: площадь, тип жилья и уровень отделки. Для детального расчёта — калькулятор сметы по этапам.',
      'level'    => 'простой',
      'related'  => ['smeta-remonta-kvartiry', 'kak-sekonomit-na-remonte',
                     'remont-v-novostroyke-s-chego-nachat', 'remont-vtorichki-chto-menyat',
                     'remont-pod-sdachu-v-arendu',
                     'sroki-remonta-kvartiry-po-etapam'],
    ],
    'byudzhet-po-etapam' => [
      'group'    => 'smeta',
      'title'    => 'Распределение бюджета ремонта по этапам — калькулятор',
      'h1'       => 'Бюджет ремонта по этапам',
      'desc'     => 'Как разложить общий бюджет на демонтаж, инженерию, черновую и чистовую отделку, двери, мебель и технику. Доли этапов и остаток на непредвиденное.',
      'lead'     => 'Показывает, сколько денег должно приходиться на каждый этап и какая часть бюджета остаётся на мебель и технику.',
      'level'    => 'средний',
      'related'  => ['byudzhet-kapitalnogo-remonta-raschet', 'posledovatelnost-remonta-chek-list',
                     'kak-profinansirovat-remont-kredit-rassrochka', 'kontrol-smety-remonta-po-etapam',
                     'sroki-remonta-kvartiry-po-etapam',
                     'dveri-nevidimki-skrytogo-montazha'],
    ],

    'oboi' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор обоев: сколько рулонов нужно на комнату',
      'h1'       => 'Расчёт обоев',
      'desc'     => 'Количество рулонов по периметру, высоте потолка и раппорту рисунка. Учитывает окна, двери и подгонку узора.',
      'lead'     => 'Считает по полосам, а не по площади: именно так обои и режут. Раппорт рисунка учитывается отдельно.',
      'level'    => 'простой',
      'related'  => ['poklejka-oboev-tehnologiya', 'kak-vibrat-oboi',
                     'raschet-materialov-dlya-remonta', 'podgotovka-sten-pod-pokrasku'],
    ],
    'kraska' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор краски: сколько литров нужно на стены и потолок',
      'h1'       => 'Расчёт краски',
      'desc'     => 'Литры краски по площади, числу слоёв и укрывистости. Отдельно грунт, стены и потолок, с поправкой на впитывающее основание.',
      'lead'     => 'Расход зависит не от площади, а от числа слоёв и основания. Калькулятор учитывает и то, и другое.',
      'level'    => 'простой',
      'related'  => ['pokraska-sten-kvartiry-sovety', 'podgotovka-sten-pod-pokrasku',
                     'potolok-pod-pokrasku-vyravnivanie', 'gruntovka-sten-osnovy',
                     'ciklevka-parketa-svoimi-rukami'],
      'sources'  => [
        ['text' => 'Tikkurila, технический лист Prof Euro 7 (PDS от 09.06.2022): расход 10–14 м²/л на гладкой невпитывающей и 7–9 м²/л на шероховатой впитывающей поверхности; сухость до перекрытия 1,5–2 ч при 20 °C; класс стойкости к мокрому истиранию I по SFS-EN 13300.', 'url' => 'https://tikkurila.com/sites/default/files/prof-euro-7-en-pds-tikkurila-1655905744.pdf'],
        ['text' => 'Henkel/Ceresit, технический лист CT 17 PROFI (2025): расход грунта 0,1–0,2 л/м² за слой, сушка 4–6 ч при +20 °C и влажности 60%.', 'url' => 'https://datasheets.tdx.henkel.com/CERESIT-CT-17-ru_KZ.pdf'],
        ['text' => 'EN 13300 / ISO 11998: классы стойкости к мокрому истиранию 1–5, класс 1 — наивысший (по описанию Brillux: класс R ≥ 3 нельзя заявлять как очищаемое от загрязнений (cleanable)). Текст стандарта платный, формулировки взяты из пояснения производителя.', 'url' => 'https://www.brillux.com/applications/interior/interior-paints-for-every-requirement/en-13300-standard/'],
        ['text' => 'Коэффициенты основания (1,0 / 1,1 / 1,35), снижение расхода последующих слоёв на 15% и цена краски по умолчанию — допущения автора калькулятора, а не опубликованные нормативы.'],
      ],
      'sources_checked' => '10 декабря 2026 года',
    ],
    'gidroizolyaciya' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор гидроизоляции: пол, стены, лента, грунт',
      'h1'       => 'Расчёт гидроизоляции санузла',
      'desc'     => 'Площадь пола и захода на стены, расход обмазочной или рулонной гидроизоляции, гидроизоляционная лента и грунт — с запасом и стоимостью.',
      'lead'     => 'Считается пол плюс заход на стены и мокрая зона душа. Отдельно лента на углы — там протекает первым.',
      'level'    => 'средний',
      'sources'  => [
        ['text' => 'СП 29.13330.2011 «Полы», п. 7.2: в местах примыкания пола к стенам и трубам гидроизоляция непрерывна и поднимается не менее чем на 200 мм.', 'url' => 'https://meganorm.ru/mega_doc/norm/pravila/0/sp_29_13330_2011_svod_pravil_poly_aktualizirovannaya.html'],
        ['text' => 'Ceresit CR 65, технический лист (редакция для Казахстана): при высокой влажности слой 2,0–2,5 мм, расход около 3,5 кг/м² — отсюда 1,75 кг на слой для цементной.', 'url' => 'https://datasheets.tdx.henkel.com/CERESIT-CR-65-ru_KZ.pdf'],
        ['text' => 'Ceresit CL 51, технический лист: около 1,4 кг/м² за два слоя — отсюда 0,7 кг на слой для полимерной.', 'url' => 'https://datasheets.tdx.henkel.com/CERESIT-CL-51-ru_KZ.pdf'],
        ['text' => 'Расход битумной мастики 1,2 кг на слой, нахлёст рулонной 15%, запас 8%, грунт 8 м²/л, душевая стена до 2 м и расчёт ленты — допущения автора; цены по умолчанию — ориентиры. Расход вашего материала берите с упаковки.'],
      ],
      'sources_checked' => '27 декабря 2026 года',
      'related'  => ['gidroizolyatsiya-vannoy', 'dushevoy-trap-i-uklon-pola',
                     'ukladka-plitki-v-vannoy', 'styazhka-pola-suhaya-ili-mokraya',
                     'remont-vannoy-komnaty-s-nulya-gid'],
    ],
    'plintus' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор плинтуса: планки и фурнитура на комнату',
      'h1'       => 'Расчёт напольного плинтуса',
      'desc'     => 'Периметр за вычетом проёмов, число планок, соединители, углы, заглушки и крепёж — с запасом на подрезку и стоимостью.',
      'lead'     => 'Считается по периметру за вычетом дверей. Калькулятор добавит фурнитуру и крепёж, которые легко забыть.',
      'level'    => 'простой',
      'related'  => ['moldingi-i-plintusy-stykovka', 'ukladka-laminata',
                     'keramogranit-na-pol-ukladka', 'kabel-kanaly-i-koroby'],
    ],
    'shtukaturka' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор штукатурки: сколько мешков смеси нужно на стены',
      'h1'       => 'Расчёт штукатурки и шпаклёвки',
      'desc'     => 'Сколько сухой смеси и мешков уйдёт на стены по площади, толщине слоя и типу смеси. Гипсовая и цементная штукатурка, шпаклёвка — с запасом и стоимостью.',
      'lead'     => 'Расход зависит не от площади, а от толщины слоя и типа смеси. Калькулятор считает вес, мешки и стоимость.',
      'level'    => 'простой',
      'related'  => ['podgotovka-sten-pod-pokrasku', 'gruntovka-sten-osnovy',
                     'dekorativnaya-shtukaturka-faktury', 'otkosy-okon-shtukaturka-gkl-sendvich',
                     'vysota-potolka-chistovaya-otmetka'],
    ],

    'shpaklevka' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор шпаклёвки под покраску: старт, финиш, грунт',
      'h1'       => 'Расчёт шпаклёвки под покраску',
      'desc'     => 'Сколько стартовой и финишной шпаклёвки, грунтовки и шлифовальной сетки нужно под покраску — по площади, толщине стартового слоя и числу финишных слоёв. Отдельно для стен, потолка и гипсокартона.',
      'lead'     => 'Под покраску шпаклёвка идёт в два материала: старт выравнивает, финиш создаёт гладкость. Калькулятор считает каждый отдельно — в килограммах и мешках.',
      'level'    => 'простой',
      'related'  => ['shpaklevka-sten-start-finish-sravnenie', 'shpaklevka-sten-pod-oboi-i-pokrasku', 'podgotovka-sten-pod-pokrasku',
                     'potolok-pod-pokrasku-vyravnivanie', 'gipsokarton-peregorodki-i-potolki',
                     'gruntovka-sten-osnovy'],
    ],

    'lak-dlya-pola' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор лака для паркета и пола: литры на слои',
      'h1'       => 'Расчёт лака для пола',
      'desc'     => 'Сколько литров паркетного лака и грунт-лака нужно на пол по площади и числу слоёв. Расход 10 м²/л, запас на первый слой по голому дереву, шлифовка между слоями и стоимость.',
      'lead'     => 'Износ пола держит верхний слой лака, а не дерево. Калькулятор считает литры под 2–4 слоя, грунт-лак и число проходов шлифовки.',
      'level'    => 'простой',
      'related'  => ['ciklevka-parketa-svoimi-rukami', 'parketnaya-doska-montazh-i-uhod',
                     'napolnye-pokrytiya-sravnenie-2026', 'probkovyy-pol-plyusy-minusy',
                     'styk-napolnyh-pokrytiy-porogi'],
    ],
    'plitka' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор плитки: количество, подрезка, клей и затирка',
      'h1'       => 'Расчёт плитки и керамогранита',
      'desc'     => 'Сколько плитки купить с запасом на подрезку, сколько уйдёт клея по размеру гребёнки и сколько затирки по ширине шва.',
      'lead'     => 'Запас зависит от раскладки: прямая, со смещением или по диагонали. Клей и затирка считаются отдельно.',
      'level'    => 'средний',
      'related'  => ['ukladka-plitki-v-vannoy', 'keramogranit-na-pol-ukladka',
                     'gidroizolyatsiya-vannoy', 'remont-vannoy-komnaty-s-nulya-gid',
                     'ustanovka-rakoviny-i-sifona'],
    ],
    'plitochnyy-kley' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор плиточного клея и затирки: расход на м²',
      'h1'       => 'Расчёт плиточного клея и затирки',
      'desc'     => 'Сколько плиточного клея и затирки нужно по площади, размеру плитки и ширине шва — в килограммах и мешках по 25 кг, с запасом. Расход клея по рекомендованной гребёнке, затирка по формуле.',
      'lead'     => 'Клей считается по размеру плитки (он задаёт гребёнку), затирка — по ширине шва и толщине плитки. Оба с запасом 10%.',
      'level'    => 'простой',
      'sources'  => [
        ['text' => 'Ceresit CM 11, технический лист (редакция для Казахстана): расход по размеру плитки и зубу шпателя — до 15 см около 3,0 кг/м², до 30 см 4,2 кг/м², до 40 см 5,2 кг/м².', 'url' => 'https://datasheets.tdx.henkel.com/CERESIT-CM-11-ru_KZ.pdf'],
        ['text' => 'Для сторон больше 40 см лист CM 11 значений не даёт: 5,2 кг/м² для 30×60 и 60×60 и 6,5 кг/м² для крупного формата — оценка автора. Надбавка 25% на перепады, запас 10%, толщина плитки и плотность затирки 1,6 в формуле шва — тоже допущения автора.'],
      ],
      'sources_checked' => '27 декабря 2026 года',
      'related'  => ['ukladka-plitki-v-vannoy', 'keramogranit-na-pol-ukladka',
                     'kuhonnyy-fartuk-plitka-skinali', 'gidroizolyatsiya-vannoy',
                     'remont-vannoy-komnaty-s-nulya-gid'],
    ],
    'smeta-po-komnatam' => [
      'group'    => 'smeta',
      'title'    => 'Смета на ремонт по комнатам: калькулятор и образцы',
      'h1'       => 'Смета ремонта по комнатам',
      'desc'     => 'Составьте смету ремонта по комнатам: площади стен, пола и потолка, объёмы работ и стоимость по вашим расценкам. Скачайте в Excel или PDF, есть образцы смет для 1-, 2- и 3-комнатной квартиры.',
      'lead'     => 'Вводите размеры комнат и свои расценки — получаете объёмы и стоимость по комнатам и видам работ, выгрузка в Excel, CSV и PDF, образцы смет.',
      'level'    => 'средний',
      'related'  => ['posledovatelnost-remonta-chek-list', 'zamena-provodki-v-kvartire', 'podgotovka-sten-pod-pokrasku',
                     'chernovaya-otdelka-kvartiry-etapy'],
    ],
    'zamena-provodki' => [
      'group'    => 'elektrika',
      'title'    => 'Калькулятор замены проводки: сколько нужно кабеля',
      'h1'       => 'Расчёт замены проводки в квартире',
      'desc'     => 'Сколько кабеля, подрозетников и автоматов нужно, чтобы заменить проводку в квартире: по площади, числу розеток, светильников и приборов. Пример для однушки.',
      'lead'     => 'Задаёте площадь, розетки, свет и мощные приборы — получаете метраж кабеля по сечениям, подрозетники, штробы и линии щитка.',
      'level'    => 'простой',
      'related'  => ['zamena-provodki-v-kvartire', 'proekt-elektriki-kvartiry-polnyy', 'shtroblenie-sten-pod-provodku',
                     'shtroblenie-bez-pyli', 'zamena-provodki-v-chastnom-dome'],
    ],
    'uteplenie-pola-lodzhii' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор утепления пола лоджии: толщина и материалы',
      'h1'       => 'Расчёт утепления пола лоджии и балкона',
      'desc'     => 'Сколько утеплителя нужно на пол лоджии или балкона: плиты XPS, пенопласт или минвата по толщине, плюс лаги и OSB или стяжка. Сопротивление теплопередаче слоя.',
      'lead'     => 'Задаёте размеры лоджии, утеплитель и толщину — получаете плиты, R слоя и материалы под сухой пол или стяжку.',
      'level'    => 'простой',
      'related'  => ['uteplenie-lodzhii', 'pol-na-balkone-i-lodzhii', 'holodnoe-i-teploe-osteklenie-balkona',
                     'dizayn-balkona-kak-komnaty', 'zamena-balkonnogo-bloka-uteplenie'],
    ],
    'styazhka' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор стяжки и штукатурки: объём смеси и мешки',
      'h1'       => 'Расчёт стяжки и штукатурки',
      'desc'     => 'Объём раствора и количество мешков по площади и толщине слоя. Отдельно цементная стяжка, наливной пол и гипсовая штукатурка.',
      'lead'     => 'Считает по расходу сухой смеси на м² при слое 1 мм — так, как расход указан на мешке.',
      'level'    => 'средний',
      'related'  => ['styazhka-pola-suhaya-ili-mokraya', 'samovyiravnivayushayasya-styazhka-i-mayaki',
                     'shtukaturka-sten',
                     'poly-po-lagam-v-kvartire'],
    ],

    'peregorodka-bloki' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор перегородки из блоков: газобетон, ПГП, кирпич',
      'h1'       => 'Расчёт перегородки из блоков',
      'desc'     => 'Количество блоков, клея или раствора и армирования по размерам перегородки. Отдельно газобетон, пазогребень и кирпич, плюс вес и нагрузка на перекрытие.',
      'lead'     => 'Задаёте размеры, материал и толщину — получаете количество блоков, вяжущее, армирование и вес готовой стенки.',
      'level'    => 'средний',
      'related'  => ['peregorodki-gazobeton-pazogreben-kirpich', 'gipsokarton-peregorodki-i-potolki',
                     'demontazh-sten-i-peregorodok', 'shtukaturka-sten',
                     'krepezh-v-stenu-dyubeli-i-ankery'],
    ],

    'natyazhnoy-potolok' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор натяжного потолка: полотно, багет, светильники',
      'h1'       => 'Расчёт натяжного потолка',
      'desc'     => 'Площадь полотна, длина багета по периметру, термокольца и платформы под светильники и обход труб. ПВХ и тканевое полотно, шов у широких комнат.',
      'lead'     => 'Задаёте размеры комнаты, число светильников и обходов труб — получаете площадь полотна, багет и врезки.',
      'level'    => 'простой',
      'related'  => ['natyazhnye-potolki', 'reechnye-potolki-montazh',
                     'potolok-pod-pokrasku-vyravnivanie', 'gipsokarton-peregorodki-i-potolki',
                     'osveshcheniye-v-kvartire'],
    ],

    'sechenie-kabelya' => [
      'group'    => 'elektrika',
      'title'    => 'Калькулятор сечения кабеля и номинала автомата',
      'h1'       => 'Сечение кабеля и автомат',
      'desc'     => 'Подбор сечения по мощности и току с учётом способа прокладки, длины линии и падения напряжения. Сразу подбирает номинал автомата.',
      'lead'     => 'Сечение выбирается по току нагрузки, а проверяется по потере напряжения на длине линии — калькулятор делает оба шага.',
      'level'    => 'сложный',
      'related'  => ['raschet-secheniya-kabelya-tablicy', 'zamena-provodki-v-kvartire',
                     'avtomaticheskie-vyklyuchateli-kak-vybrat', 'proekt-elektriki-kvartiry-polnyy',
                     'zamena-provodki-v-chastnom-dome',
                     'ibp-i-generator-dlya-doma'],
      'sources'  => [
        ['text' => 'ПУЭ, глава 1.3 (из 6-го издания, в 7-м не переиздавалась; текст по зеркалу etp-perm.ru), табл. 1.3.4 «Допустимый длительный ток для проводов и шнуров с резиновой и поливинилхлоридной изоляцией с медными жилами»: для 1,5 / 2,5 / 4 / 6 / 10 / 16 мм² открыто — 23 / 30 / 41 / 50 / 80 / 100 А; в одной трубе, один трёхжильный — 15 / 21 / 27 / 34 / 50 / 70 А; три одножильных — 17 / 25 / 35 / 42 / 60 / 80 А. Токи приняты для температур жил +65 °C, воздуха +25 °C (п. 1.3.10). Зеркало может расходиться с официальным текстом.', 'url' => 'https://etp-perm.ru/el/pue/razdel-1.-obshhie-pravila/pue-glava-1.3.-vyibor-provodnikov-po-nagrevu,-ekonomicheskoj-plotnosti-toka-i-po-usloviyam-koronyi'],
        ['text' => 'Допустимые токи для сечения 25 мм² и для алюминиевых жил, предел потери напряжения 5% (3% для чувствительной техники), cos φ = 0,95 и удельное сопротивление жил 0,0175 / 0,028 Ом·мм²/м — значения автора калькулятора, по первоисточникам (ПУЭ 1.3.5, ГОСТ 32144-2013) не сверялись.'],
        ['text' => 'Столбцы «В трубе» и «Открыто» в таблице на странице заданы с запасом ниже значений ПУЭ, поэтому калькулятор может выбрать сечение на ступень больше табличного минимума.'],
      ],
      'sources_checked' => '16 декабря 2026 года',
    ],
    'moshchnost-i-gruppy' => [
      'group'    => 'elektrika',
      'title'    => 'Калькулятор мощности квартиры и числа групп',
      'h1'       => 'Мощность квартиры и группы',
      'desc'     => 'Рассчитайте мощность квартиры с коэффициентом спроса, ток ввода, номинал вводного автомата и число групп в щите. Расчёт идёт в браузере.',
      'lead'     => 'Приборы не работают одновременно, поэтому ввод считают с коэффициентом спроса, а не по сумме мощностей.',
      'level'    => 'сложный',
      'related'  => ['proekt-elektriki-kvartiry-polnyy', 'kvartirnyy-schitok-sborka-i-markirovka',
                     'elektrika-na-kuhne-raschet-liniy', 'uzo-i-avr-v-schitke',
                     'zamena-provodki-v-chastnom-dome',
                     'ibp-i-generator-dlya-doma'],
      'assetsJs' => ['/assets/js/shield.js'],
      'sources'  => [
        ['text' => 'ПУЭ, глава 1.3 (из 6-го издания, в 7-м не переиздавалась; текст по зеркалу etp-perm.ru), табл. 1.3.4 «Допустимый длительный ток для проводов и шнуров с резиновой и поливинилхлоридной изоляцией с медными жилами»: для 1,5 / 2,5 / 4 / 6 / 10 / 16 мм² открыто — 23 / 30 / 41 / 50 / 80 / 100 А; в одной трубе, один трёхжильный — 15 / 21 / 27 / 34 / 50 / 70 А; три одножильных — 17 / 25 / 35 / 42 / 60 / 80 А. Токи приняты для температур жил +65 °C, воздуха +25 °C (п. 1.3.10). Зеркало может расходиться с официальным текстом.', 'url' => 'https://etp-perm.ru/el/pue/razdel-1.-obshhie-pravila/pue-glava-1.3.-vyibor-provodnikov-po-nagrevu,-ekonomicheskoj-plotnosti-toka-i-po-usloviyam-koronyi'],
        ['text' => 'ПУЭ, 7-е издание, п. 7.1.79: в групповых сетях, питающих штепсельные розетки, применяют УЗО с номинальным током срабатывания не более 30 мА; одно УЗО может защищать несколько линий через отдельные автоматы. Текст по зеркалу meganorm.ru.', 'url' => 'https://meganorm.ru/mega_doc/dop_fire/kassatsionnoe_opredelenie_sakhalinskogo_oblastnogo_suda_ot/0/pravila_ustroystva_elektroustanovok_pue_sedmoe_izdanie.html'],
        ['text' => 'Коэффициенты спроса, удельная нагрузка розеток и света, паспортные мощности техники и правила разбивки на группы — значения автора калькулятора, это упрощённая оценка, а не расчёт по нормам проектирования.'],
      ],
      'sources_checked' => '30 декабря 2026 года',
    ],
    'elektricheskiy-teplyy-pol' => [
      'group'    => 'elektrika',
      'title'    => 'Калькулятор электрического тёплого пола: мощность и расход',
      'h1'       => 'Электрический тёплый пол',
      'desc'     => 'Посчитайте мощность электрического тёплого пола по свободной площади, покрытию и режиму обогрева, а также расход кВт·ч и затраты в месяц.',
      'lead'     => 'Считается по свободной площади без мебели, а мощность на м² зависит от того, основной это обогрев или комфортный.',
      'level'    => 'средний',
      'related'  => ['teplyy-pol', 'keramogranit-na-pol-ukladka',
                     'kvarcvinil-spc-lvt-ukladka', 'raschet-secheniya-kabelya-tablicy',
                     'poly-po-lagam-v-kvartire'],
    ],

    'sekcii-radiatorov' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор радиаторов: сколько секций нужно на комнату',
      'h1'       => 'Секции радиатора',
      'desc'     => 'Тепловая мощность по площади, высоте потолка, числу наружных стен и окон. Перевод мощности в секции по паспортной теплоотдаче.',
      'lead'     => 'Формула «100 Вт на м²» работает только для типовой комнаты. Калькулятор учитывает угловое расположение, окна и остекление.',
      'level'    => 'средний',
      'sources'  => [
        ['text' => 'Rifar, технический паспорт радиаторов Base (19.08.2025): секция Base 500 отдаёт 197 Вт при напоре 70 °C, 161,2 Вт при 60 °C и 127,2 Вт при 50 °C — отсюда доли 82% для 90/70 и 65% для 75/65.', 'url' => 'https://rifar.ru/upload/iblock/6ab/21n1j24oqvix15ac6wo98p0ya3zxb0kx/Pasport_BASE-19.08.2025.pdf'],
        ['text' => 'Доля 33% для 55/45 (напор 30 °C) — пересчёт по той же зависимости: в паспортной таблице значения начинаются с 40 °C.'],
        ['text' => 'База 100 Вт/м², поправки на стены, окна, остекление, этаж, утепление, подключение и экран, запас 10% и мощности секций в списке — допущения автора для прикидки, не теплотехнический расчёт.'],
      ],
      'sources_checked' => '27 декабря 2026 года',
      'related'  => ['zamena-radiatorov-otopleniya', 'uteplenie-sten-kvartiry-iznutri',
                     'energoeffektivnye-okna-teplo', 'uteplenie-lodzhii',
                     'poly-po-lagam-v-kvartire'],
    ],
    'obem-boylera' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор объёма водонагревателя по числу жильцов',
      'h1'       => 'Объём водонагревателя',
      'desc'     => 'Нужный литраж накопительного бойлера по составу семьи и точкам разбора, время нагрева и запас горячей воды на душ и ванну.',
      'lead'     => 'Объём определяет не число людей, а сценарий разбора: ванна на 160 литров и душ на 40 — разные задачи.',
      'level'    => 'простой',
      'related'  => ['vodonagrevatel-boyler-vybor-montazh', 'bojler-nakopitelnyj-ili-protochnyj',
                     'razvodka-santehniki-kvartira-gid', 'vybor-i-ustanovka-vanny',
                     'povysitelnyy-nasos-v-kvartire',
                     'ustanovka-rakoviny-i-sifona'],
    ],
    'vozduhoobmen' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор воздухообмена и мощности вытяжки',
      'h1'       => 'Воздухообмен и вытяжка',
      'desc'     => 'Норма притока по площади и числу жильцов, кратность воздухообмена для кухни и санузла, подбор производительности кухонной вытяжки.',
      'lead'     => 'Приток считают по людям и площади, вытяжку — по кратности обмена. Для кухни добавляется запас на длину воздуховода.',
      'level'    => 'средний',
      'related'  => ['rekuperator-pritochnaya-ventilyaciya-kvartiry', 'pritochnye-klapany-na-okna',
                     'plesen-v-kvartire-prichiny-i-borba', 'remont-kuhni-poryadok-rabot'],
    ],

    'laminat' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор ламината: упаковки, подложка и плинтус',
      'h1'       => 'Расчёт ламината и подложки',
      'desc'     => 'Сколько упаковок ламината или кварцвинила купить с запасом на раскладку, сколько нужно подложки, плёнки, плинтуса и порожков.',
      'lead'     => 'Запас на подрезку задаёт схема укладки: у прямой это 5%, у ёлочки — 18%. Считает заодно подложку, плинтус и порожки.',
      'level'    => 'простой',
      'sources'  => [
        ['text' => 'СП 71.13330.2017, п. 8.10.12: ламинированное покрытие укладывают на подложку из рулонных или листовых материалов с проклейкой стыков.', 'url' => 'https://meganorm.ru/mega_doc/norm/akt_forma/0/sp_71_13330_2017_svod_pravil_izolyatsionnye_i_otdelochnye.html'],
        ['text' => 'Tarkett, инструкция по укладке ламината (2017, англ.): плёнка не менее 0,2 мм на всех основаниях, кроме деревянных.', 'url' => 'https://media.tarkett-image.com/docs/IN_EN_TARKETT_LAMINATE_INSTALLATION_2017.pdf'],
        ['text' => 'Запас на подрезку по раскладке (5–18%), число порожков, цены подложки и плинтуса — допущения автора и ориентиры; проверьте инструкцию своего покрытия.'],
      ],
      'sources_checked' => '27 декабря 2026 года',
      'related'  => ['ukladka-laminata', 'kvarcvinil-spc-lvt-ukladka',
                     'napolnye-pokrytiya-sravnenie-2026', 'parketnaya-doska-montazh-i-uhod',
                     'styazhka-pola-suhaya-ili-mokraya', 'zvukoizolyaciya-pola-plovuchiy-pol',
                     'poly-po-lagam-v-kvartire'],
    ],
    'gipsokarton' => [
      'group'    => 'materialy',
      'title'    => 'Расчёт гипсокартона: перегородка из ГКЛ, потолок, стена',
      'h1'       => 'Расчёт гипсокартона',
      'desc'     => 'Онлайн-расчёт гипсокартона: сколько листов ГКЛ, профиля, подвесов, саморезов и шпаклёвки нужно на перегородку, облицовку стены или подвесной потолок.',
      'lead'     => 'Листы дают около трети сметы: остальное — профиль, крепёж и шпаклёвка. Калькулятор считает всё сразу, по типу конструкции.',
      'level'    => 'средний',
      'sources'  => [
        ['text' => 'Knauf, перегородка С 112 (knauf.ru/systems/peregorodki/s-112/): состав системы и количество материалов на 1 м² для высоты 2,75 м, длины 4,00 м, площади 11 м² без проёмов и потерь на раскрой — листы 4,0 м², ПС 2,0 пог. м, ПН 0,7 пог. м, шурупы 13 и 29 шт., дюбель-гвоздь 1,6 шт., лента 1,5 [2,2] пог. м, минвата 1,0 м². Страница открыта 13 декабря 2026 года.', 'url' => 'https://knauf.ru/systems/peregorodki/s-112/'],
        ['text' => 'Запас 12% на подрезку, число саморезов на лист (30 и 34), шаг дюбелей 500 мм и расход шпаклёвки 0,4 и 1,3 кг/м² — допущения автора калькулятора, а не нормы производителя; цены по умолчанию — ориентиры.'],
      ],
      'sources_checked' => '13 декабря 2026 года',
      'related'  => ['gipsokarton-peregorodki-i-potolki', 'suhaya-otdelka-sten-paneli-reyki',
                     'shpaklevka-sten-pod-oboi-i-pokrasku', 'akusticheskaya-izolyaciya-kvartiry',
                     'natyazhnye-potolki', 'otkosy-okon-shtukaturka-gkl-sendvich'],
    ],
    'razmer-okna' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор размера окна по замеру проёма',
      'h1'       => 'Размер окна по замеру проёма',
      'desc'     => 'Габарит рамы ПВХ-окна по ширине и высоте проёма: с четвертями и без, монтажный зазор, заход за четверть и подставочный профиль. Формулы как в статье про замеры.',
      'lead'     => 'Проём и размер окна — разные числа. Калькулятор вычитает зазоры или добавляет заход за четверть и учитывает подставочный профиль.',
      'level'    => 'простой',
      'related'  => ['zamery-okon-dlya-zakaza', 'zamery-okon-chastye-voprosy',
                     'kak-vybrat-plastikovye-okna', 'zamena-okon-polnoe-rukovodstvo',
                     'zamena-steklopaketa-bez-zameny-okna'],
    ],
    'osveshchenie' => [
      'group'    => 'elektrika',
      'title'    => 'Калькулятор освещения: люмены на м² и число светильников',
      'h1'       => 'Расчёт освещения',
      'desc'     => 'Сколько люмен нужно комнате: норма освещённости по типу помещения, поправки на высоту потолка, отделку и плафон, число светильников и три слоя света.',
      'lead'     => 'Считать надо в люменах, а не в ваттах: у светодиодов отдача различается в полтора раза. Нормы освещённости — по своду правил.',
      'level'    => 'простой',
      'related'  => ['osveshcheniye-v-kvartire', 'svetovye-stsenarii-v-kvartire',
                     'led-podsvetka-nishi-i-karnizov', 'dimmery-sveta-led-sovmestimost',
                     'proekt-elektriki-kvartiry-polnyy', 'dizayn-detskoy-komnaty'],
    ],
    'moshchnost-kondicionera' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор мощности кондиционера для комнаты',
      'h1'       => 'Мощность кондиционера',
      'desc'     => 'Тепловая нагрузка по площади, остеклению, числу людей и технике. Подбор типоразмера сплит-системы от 07 до 24 с запасом на пиковую жару.',
      'lead'     => 'Правило «киловатт на десять квадратов» перестаёт работать на последнем этаже, на кухне и при окнах на юг. Здесь считается приток тепла.',
      'level'    => 'средний',
      'related'  => ['montazh-kondicionera-elektrika-trassa', 'energoeffektivnye-okna-teplo',
                     'panoramnye-okna-v-pol', 'uteplenie-lodzhii',
                     'rekuperator-pritochnaya-ventilyaciya-kvartiry',
                     'elektrika-na-kuhne-raschet-liniy'],
    ],
    'vodyanoy-teplyy-pol' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор водяного тёплого пола: шаг и длина трубы',
      'h1'       => 'Водяной тёплый пол',
      'desc'     => 'Онлайн-расчёт и проектирование водяного тёплого пола: раскладка (змейка или улитка) и шаг трубы, длина и число контуров по пределу петли, выходы коллектора и теплоотдача под плитку, ламинат и паркет.',
      'lead'     => 'Длина петли ограничена: 90 м для трубы 16 мм и 120 м для 20 мм. Площадь сверх предела делится на контуры примерно равной длины.',
      'level'    => 'сложный',
      'related'  => ['vodyanoy-teplyy-pol-v-kvartire', 'teplyy-pol',
                     'styazhka-pola-suhaya-ili-mokraya', 'keramogranit-na-pol-ukladka',
                     'kollektornaya-razvodka-vody', 'samovyiravnivayushayasya-styazhka-i-mayaki'],
      'sources'  => [
        ['text' => 'VALTEC, «Водяной тёплый пол: проектирование, монтаж, настройка» (6-я редакция, 2025): табл. 2.3.2 — максимальная длина петли при шаге 150 мм и потерях до 20 кПа: для трубы 16×2,0 при температуре пола 26 °C — 91 м (перепад теплоносителя 5 °C) и 142 м (10 °C), для 20×2,0 — 152 и 233 м; стяжка над трубами не тоньше 30 мм; змеевик не более 30 м² при стороне до 8 м (СП 41-102-98 в приложении каталога); заливка при давлении в трубах не ниже 3 бар.', 'url' => 'https://valtec.ru/document/technical/techdoc/tepliy_pol_a5_2025_2026.pdf'],
        ['text' => 'СП 60.13330.2020, п. 14.18 (по приложению к каталогу Valtec): средняя температура пола не выше 29 °C при постоянном пребывании людей и 31 °C при временном; по оси нагревательного элемента — не выше 35 °C. Первоисточник (текст СП) автор не открывал, цифры взяты из пересказа производителя.', 'url' => 'https://valtec.ru/document/technical/techdoc/tepliy_pol_a5_2025_2026.pdf'],
        ['text' => 'ГОСТ Р 70834-2023 (по тому же каталогу): пробное давление не менее 1,5 максимального рабочего, при заливке стяжки давление в контурах не менее 0,3 МПа. АВОК 4.4-2013, п. 7.5.7: тепловое испытание через 20–28 суток после стяжки, начиная с 25 °C, с ежедневным подъёмом на 5 °C.', 'url' => 'https://valtec.ru/document/technical/techdoc/tepliy_pol_a5_2025_2026.pdf'],
        ['text' => 'Пределы петли 90 м (труба 16 мм) и 120 м (труба 20 мм), шаги раскладки, запас 10% на повороты и мощность 95–110 Вт/м² — допущения автора калькулятора: 90 м соответствует строке Valtec для 16×2,0 при перепаде 5 °C, 120 м взято с запасом к 152 м.'],
      ],
      'sources_checked' => '16 декабря 2026 года',
    ],
    'uteplitel-tolshchina' => [
      'group'    => 'materialy',
      'title'    => 'Калькулятор толщины утеплителя по теплосопротивлению',
      'h1'       => 'Толщина утеплителя',
      'desc'     => 'Расчёт слоя ЭППС, ПИР, минваты и пенопласта по нормируемому сопротивлению теплопередаче с учётом существующего основания, климата и типа конструкции.',
      'lead'     => 'Считает не «на глаз в сантиметрах», а по R: из нормы вычитается вклад существующей стены, остаток закрывает утеплитель.',
      'level'    => 'средний',
      'related'  => ['uteplenie-lodzhii', 'uteplenie-sten-kvartiry-iznutri',
                     'energoeffektivnye-okna-teplo', 'plesen-v-kvartire-prichiny-i-borba',
                     'zamena-balkonnogo-bloka-uteplenie', 'holodnoe-i-teploe-osteklenie-balkona'],
    ],
    'tochka-rosy' => [
      'group'    => 'santehnika',
      'title'    => 'Калькулятор точки росы и риска конденсата на стене',
      'h1'       => 'Точка росы и риск конденсата',
      'desc'     => 'Точка росы по температуре и влажности, температура внутренней поверхности стены, угла, откоса или стеклопакета и вердикт: сухо, риск плесени или конденсат.',
      'lead'     => 'Сравнивает два числа: точку росы воздуха в комнате и температуру самой поверхности. Отдельно считает угол и откос — там холоднее.',
      'level'    => 'средний',
      'related'  => ['plesen-v-kvartire-prichiny-i-borba', 'uteplenie-sten-kvartiry-iznutri',
                     'podokonnnik-montazh-i-kondensat', 'ventilyaciya-sanuzla-tyaga-i-ventilyator',
                     'energoeffektivnye-okna-teplo', 'pritochnye-klapany-na-okna',
                     'uteplenie-lodzhii'],
    ],
  ];
}

/** Калькуляторы одной группы. */
function domexpert_calculators_by_group(string $group): array
{
  return array_filter(
    domexpert_all_calculators_meta(),
    static fn(array $c): bool => $c['group'] === $group
  );
}

/**
 * Обратный индекс: какие калькуляторы показать на странице статьи.
 * Строится из поля related, поэтому связь всегда двусторонняя и не расходится.
 */
/**
 * Карта ключевых стемов для АВТО-матчинга калькулятора к статье по её тексту
 * (дополняет курированное поле related). Стемы — в нижнем регистре, ищутся как
 * подстрока в тексте статьи, поэтому берём усечённую основу (склонения ловятся сами).
 * Калькуляторы с размытыми ключами (планировщик, смета за м², бюджет, мощность/группы)
 * оставлены ТОЛЬКО на related, чтобы не ловить ложные совпадения.
 */
function domexpert_calculator_match_keywords(): array
{
  return [
    'smeta-remonta'             => ['смет'],
    'oboi'                      => ['обоев', 'оклейк', 'поклейк'],
    'kraska'                    => ['краск'],
    'gidroizolyaciya'           => ['гидроизоляц'],
    'plintus'                   => ['плинтус'],
    'shtukaturka'               => ['штукатур'],
    'shpaklevka'                => ['шпаклёвк', 'шпаклевк', 'шпатлёвк', 'шпатлевк'],
    'lak-dlya-pola'             => ['лакиров', 'циклёвк', 'циклевк', 'паркетн'],
    'plitka'                    => ['плитк', 'керамогранит', 'кафел'],
    'styazhka'                  => ['стяжк', 'наливн'],
    'peregorodka-bloki'         => ['перегородк', 'газоблок', 'пеноблок', 'газобетон'],
    'natyazhnoy-potolok'        => ['натяжн'],
    'sechenie-kabelya'          => ['сечени'],
    'elektricheskiy-teplyy-pol' => ['нагреват мат', 'тёплый пол', 'тёплого пол'],
    'sekcii-radiatorov'         => ['радиатор'],
    'obem-boylera'              => ['водонагрев', 'бойлер'],
    'vozduhoobmen'              => ['воздухообмен', 'вытяжк', 'вентиляц'],
    'laminat'                   => ['ламинат', 'подложк'],
    'gipsokarton'               => ['гипсокартон'],
    'razmer-okna'               => ['замер окон', 'размер окон', 'размер проём', 'четверт'],
    'osveshchenie'              => ['освещени', 'светильник', 'люмен'],
    'moshchnost-kondicionera'   => ['кондиционер', 'сплит-систем'],
    'uteplitel-tolshchina'      => ['утеплител', 'утеплен'],
    'tochka-rosy'               => ['точк рос', 'конденсат'],
  ];
}

/**
 * Калькуляторы для статьи: сначала курированные (related), затем авто-матчинг по
 * тексту статьи через карту ключевых слов. Результат ограничен $limit, related в приоритете.
 *
 * @param string $articleSlug слаг статьи
 * @param string $text        текст/HTML статьи для авто-матчинга (можно пустой)
 * @param int    $limit       максимум калькуляторов в блоке
 */
function domexpert_calculators_for_article(string $articleSlug, string $text = '', int $limit = 4): array
{
  $all   = domexpert_all_calculators_meta();
  $found = [];

  // Уровень 1 — курированные related (приоритет, порядок реестра).
  foreach ($all as $slug => $calc) {
    if (in_array($articleSlug, $calc['related'], true)) {
      $found[$slug] = $calc;
    }
  }

  // Уровень 2 — авто-матчинг по ключевым стемам в тексте статьи. Кандидаты ранжируем
  // по числу упоминаний (центральная тема статьи выходит вперёд), затем добираем до лимита.
  if ($text !== '' && count($found) < $limit) {
    $low = mb_strtolower(strip_tags($text), 'UTF-8');
    $scored = [];
    foreach (domexpert_calculator_match_keywords() as $slug => $stems) {
      if (isset($found[$slug]) || !isset($all[$slug])) {
        continue;
      }
      $score = 0;
      foreach ($stems as $stem) {
        $score += substr_count($low, $stem);
      }
      if ($score > 0) {
        $scored[$slug] = $score;
      }
    }
    arsort($scored);
    foreach ($scored as $slug => $score) {
      if (count($found) >= $limit) {
        break;
      }
      $found[$slug] = $all[$slug];
    }
  }

  return $limit > 0 ? array_slice($found, 0, $limit, true) : $found;
}

/**
 * Файл разметки калькулятора.
 *
 * Каталог называется calc-forms, а не calculators или calc: последние два заняты
 * под ЧПУ (/calculators/ и /calc/<slug>/), и физический каталог с таким именем
 * конфликтовал бы с правилами mod_rewrite.
 */
function domexpert_calculator_html_path(string $slug): string
{
  return dirname(__DIR__) . '/calc-forms/' . $slug . '.html';
}

/** Канонический адрес калькулятора. */
function du_calculator_url(string $slug): string
{
  return SITE_CANONICAL . '/calc/' . $slug . '/';
}

/** Адрес встраиваемой (iframe) версии калькулятора. */
function du_calculator_embed_url(string $slug): string
{
  return SITE_CANONICAL . '/embed/calc/' . $slug . '/';
}

/**
 * Готовый код для встраивания калькулятора на чужой сайт: iframe + do-follow
 * ссылка-атрибуция (беклинк) + мини-скрипт авто-высоты. Используется и на странице
 * калькулятора (calc.php), и на лендинге виджетов (vidzhety.php).
 */
function du_embed_snippet(string $slug, string $h1): string
{
  $embedUrl = du_calculator_embed_url($slug);
  $calcUrl  = du_calculator_url($slug);
  return
    '<!-- Калькулятор «' . $h1 . '» — ДомЭксперт (prodom-expert.com) -->' . "\n" .
    '<iframe src="' . $embedUrl . '" title="' . $h1 . '" loading="lazy" data-prodom="' . $slug . '" style="width:100%;max-width:680px;border:0;height:760px"></iframe>' . "\n" .
    '<p style="font:13px/1.4 sans-serif;max-width:680px">Калькулятор от <a href="' . $calcUrl . '" target="_blank" rel="noopener">ДомЭксперт</a> — ремонт в цифрах.</p>' . "\n" .
    '<script>window.addEventListener("message",function(e){if(e.data&&e.data.type==="prodom-embed"&&e.data.slug==="' . $slug . '"){var f=document.querySelector(\'iframe[data-prodom="' . $slug . '"]\');if(f&&e.data.height)f.style.height=e.data.height+"px";}});</script>';
}
