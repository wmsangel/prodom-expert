<?php
/**
 * includes/affiliate.php
 * Партнёрские блоки (Admitad и др.) — «Где купить» на страницах с коммерческим
 * интентом: калькуляторы и статьи про материалы.
 *
 * Пока реестр пуст — на сайте НИЧЕГО не показывается (никаких заглушек).
 * Как появятся офферы: добавь строку в domexpert_affiliate_offers() с deeplink-
 * ссылкой из Admitad — блок появится сам на страницах с подходящим тегом.
 *
 * Ссылки идут с rel="sponsored nofollow noopener" и target="_blank" — это
 * правильная разметка партнёрских ссылок для поисковиков.
 *
 * Использование:
 *   require_once __DIR__ . '/affiliate.php';
 *   echo domexpert_affiliate_block(['materialy']);      // блок под тегом
 *   echo domexpert_affiliate_block(['plitka','materialy'], 2);
 */

if (!function_exists('domexpert_affiliate_offers')) {
  /**
   * Реестр партнёрских офферов. Каждый оффер:
   *   'id'    — короткий идентификатор
   *   'title' — название магазина/оффера
   *   'desc'  — короткое пояснение (1 строка)
   *   'cta'   — текст кнопки
   *   'url'   — ПАРТНЁРСКАЯ (deeplink) ссылка из Admitad
   *   'icon'  — эмодзи
   *   'tags'  — на каких страницах показывать: 'all' — везде, либо тематические
   *             теги ('materialy','plitka','kraska','oboi','laminat','kabel',
   *             'instrument','mebel','santehnika','okna','finansy','strahovanie')
   *
   * ПРИМЕР (раскомментируй и подставь свою deeplink-ссылку):
   *
   *   ['id' => 'ozon-materialy',
   *    'title' => 'Ozon',
   *    'desc'  => 'Стройматериалы, инструмент и техника с доставкой.',
   *    'cta'   => 'Смотреть на Ozon',
   *    'url'   => 'https://ad.admitad.com/g/ВАША_ССЫЛКА/',
   *    'icon'  => '🛒',
   *    'tags'  => ['all']],
   */
  function domexpert_affiliate_offers(): array {
    return [
      // Samura — premium-ножи для кухни (CPA /g/, 5.90% с заказа, средний чек 5000₽+,
      // EPC оффера 7647₽). Узкая ниша (кухонная утварь), поэтому теги — только статьи с
      // buyer-intent по кухне: профильная «как выбрать нож» + интерьер кухни + обеденная
      // зона. Стоит ПЕРВЫМ в реестре, чтобы на этих страницах занять слот раньше широких
      // interer-офферов (Евродом/Максидом), которые иначе заполнили бы лимит 2.
      [
        'id'    => 'samura',
        'title' => 'Samura',
        'desc'  => 'Профессиональные кухонные ножи из стали VG-10 и AUS-8.',
        'cta'   => 'Смотреть ножи Samura',
        'url'   => 'https://xmknb.com/g/4jfy3qmkf25593ebc048c0c6052a6b/?erid=2bL9aMPo2e49hMef4rqU6oVXgA',
        'icon'  => '🔪',
        'tags'  => ['kak-vybrat-kuhonnyy-nozh', 'interer-kuhni', 'obedennaya-zona-stol-i-stulya'],
      ],
      // Lu.ru — интернет-гипермаркет света (дом/улица), нац.доставка, средний чек 20000₽+,
      // EPC 466₽ → CPA (/g/, 6.71%). Специализированный магазин света: на статьях про
      // освещение он релевантнее AliExpress, поэтому стоит раньше в реестре.
      [
        'id'    => 'luru',
        'title' => 'Lu.ru',
        'desc'  => 'Гипермаркет света: люстры, светильники, LED и электроустановка.',
        'cta'   => 'Смотреть свет на Lu.ru',
        'url'   => 'https://thevospad.com/g/muxydgfucg5593ebc048ca00fd3984/?erid=5jtCeReNwxHpfQTDurBMqTr',
        'icon'  => '💡',
        'tags'  => ['osveshcheniye-v-kvartire', 'svetovye-stsenarii-v-kvartire',
                    'led-podsvetka-nishi-i-karnizov', 'dimmery-sveta-led-sovmestimost',
                    'garderobnaya-planirovanie-i-svet', 'zerkalo-v-prihozhey-razmer-i-svet'],
      ],
      // Аскона УБРАНА 2026-10-15: программа приостановлена (Program is suspended) в сети
      // SberMarketing — ссылка не монетизировалась (клики с ошибкой). Её теги (матрасы/сон,
      // детская, спальня) теперь ведёт ORMATEK (идёт ниже на ТЕХ ЖЕ тегах). Вернуть —
      // восстановив запись с рабочим deeplink.
      // ORMATEK — второй крупный производитель товаров для сна (матрасы, кровати),
      // прямой конкурент Асконы. CPA (/g/, Paid order 8.19%), доставка по РФ. Ставим
      // СРАЗУ после Асконы и на ТЕ ЖЕ теги: на sleep-страницах блок покажет обоих
      // (Аскона + ORMATEK, лимит 2) — читатель сравнивает два бренда, как Петрович+МЕГАСТРОЙ.
      [
        'id'    => 'ormatek',
        'title' => 'ORMATEK',
        'desc'  => 'Матрасы и кровати ведущего российского бренда товаров для сна. Доставка по РФ, рассрочка.',
        'cta'   => 'Смотреть матрасы ORMATEK',
        'url'   => 'https://bednari.com/g/fbbbdbef6e5593ebc0481e828be52d/?erid=F7NfYUJRWmqqH8Yw2oAC',
        'icon'  => '🛏',
        'tags'  => ['kak-vybrat-krovat-i-matras', 'mebel-dlya-detskoy-komnaty', 'malenkaya-spalnya-dizayn'],
      ],
      // Postel Deluxe — маркетплейс домашнего текстиля (постельное бельё, покрывала,
      // шторы), нац.доставка, CPA (/g/, 8.25–12.08%). Отдельной текстильной ниши у нас
      // не было — вешаем на текстиль/ковры/спальню/съёмную квартиру. Комплементарен
      // Асконе (матрас + бельё). Стоит рано, чтобы вести на текстильных страницах.
      [
        'id'    => 'postel',
        'title' => 'Postel Deluxe',
        'desc'  => 'Домашний текстиль: постельное бельё, покрывала, пледы и шторы. 150 брендов, доставка по РФ.',
        'cta'   => 'Смотреть текстиль Postel Deluxe',
        'url'   => 'https://dkfrh.com/g/4f5bbwmspn5593ebc0485e55659f09/?erid=2bL9aMPo2e49hMef4rqytKpfaC',
        'icon'  => '🛏',
        'tags'  => ['tekstil-shtory-v-gostinoy', 'kovry-v-interere-razmer-material',
                    'malenkaya-spalnya-dizayn', 'interer-semnoy-kvartiry'],
      ],
      // Мебель (мягкая): три нац.сети, CPA (/g/). Блок берёт 2 оффера по порядку массива,
      // поэтому ПЕРВЫМ ведёт Divan.ru — самый сильный по Admitad (eCPC 8.59 / CR 1.12),
      // затем в ротацию Цвет Диванов и divanboss (высокий чек 35000₽+). На общих мебельных
      // страницах блок покажет пару для сравнения (как Петрович+МЕГАСТРОЙ). У divanboss есть
      // свои уникальные теги (компьютерное кресло, комод, шкаф-купе) — там он выходит в топ-2.
      // Стоят раньше широких interer-офферов (Евродом/Максидом), чтобы занять мебельный слот.
      [
        'id'    => 'divanru',
        'title' => 'Divan.ru',
        'desc'  => 'Диваны, кровати и мягкая мебель федеральной сети. Доставка и подъём по РФ, рассрочка.',
        'cta'   => 'Смотреть на Divan.ru',
        'url'   => 'https://yknhc.com/g/uf1b8x6iow5593ebc048bdf11f4fb4/?erid=2bL9aMPo2e49hMef4piUHTPXWP',
        'icon'  => '🛋',
        'tags'  => ['kak-vybrat-divan', 'kak-vybrat-kreslo', 'kak-vybrat-krovat-i-matras', 'dizayn-gostinoy',
                    'kuhnya-gostinaya-planirovka-zonirovanie', 'zonirovanie-studii-odnokomnatnoy',
                    'interer-semnoy-kvartiry', 'malenkaya-spalnya-dizayn', 'mebel-dlya-detskoy-komnaty'],
      ],
      [
        'id'    => 'zvet',
        'title' => 'Цвет Диванов',
        'desc'  => 'Диваны, кровати и мягкая мебель федеральной сети. Рассрочка, доставка по РФ.',
        'cta'   => 'Смотреть в Цвет Диванов',
        'url'   => 'https://thevospad.com/g/67570bafb65593ebc04866146bcf1d/?erid=5jtCeReLm1S3Xx3Lfj3wyRM',
        'icon'  => '🛋',
        'tags'  => ['kak-vybrat-kreslo', 'kak-vybrat-divan', 'dizayn-gostinoy', 'kuhnya-gostinaya-planirovka-zonirovanie',
                    'zonirovanie-studii-odnokomnatnoy', 'interer-semnoy-kvartiry',
                    'kak-vybrat-krovat-i-matras'],
      ],
      [
        'id'    => 'divanboss',
        'title' => 'Divan BOSS',
        'desc'  => 'Мягкая и корпусная мебель от производителя: диваны, кресла, шкафы.',
        'cta'   => 'Смотреть в Divan BOSS',
        'url'   => 'https://zallj.com/g/b5fs3128w25593ebc048fb3b97602e/?erid=2bL9aMPo2e49hMef4peV7UGo33',
        'icon'  => '🛋',
        'tags'  => ['kak-vybrat-kompyuternoe-kreslo', 'komod-i-sistemy-hraneniya', 'mebel-dlya-detskoy-komnaty', 'kak-vybrat-divan', 'shkaf-kupe-planirovka-napolnenie', 'dizayn-gostinoy', 'kuhnya-gostinaya-planirovka-zonirovanie',
                    'zonirovanie-studii-odnokomnatnoy', 'malenkaya-spalnya-dizayn'],
      ],
      // Много Мебели (mnogomebeli.com) — бюджетный широкий магазин мебели (Indoleads, одобрен
      // 2026-10-08, ~8%). Мягкую мебель уже держат Divan.ru/Цвет Диванов/Divan BOSS (блок берёт 2),
      // поэтому теги — там, где свободно и где он реально выходит в топ-2: мебель на заказ/готовая,
      // прихожая, детская, комоды/хранение (Много Мебели торгует и корпусом, и прихожими).
      [
        'id'    => 'mnogomebeli',
        'title' => 'Много Мебели',
        'desc'  => 'Мебель для всей квартиры по доступным ценам: диваны, кровати, шкафы, комоды, прихожие. Доставка по РФ.',
        'cta'   => 'Смотреть в Много Мебели',
        'url'   => 'https://ru.i07o.xyz/6ac72d1cea1ee?erid=2SDnjdX8eQi',
        'icon'  => '🪑',
        'tags'  => ['mebel-na-zakaz-ili-gotovaya-sravnenie', 'mebel-dlya-prihozhey',
                    'dizayn-prihozhey-planirovka-hranenie', 'dizayn-detskoy-komnaty',
                    'komod-i-sistemy-hraneniya'],
      ],
      // Hansgrohe (shop.hansgrohe.ru) — премиум-бренд смесителей и душевых систем (Indoleads,
      // одобрен 2026-10-08, 4.53%). Профильный для страниц про смесители/души/термостаты →
      // стоит ПЕРЕД Сантехника Тут: на этих страницах ведёт бренд, Сантехника Тут — вторым.
      [
        'id'    => 'hansgrohe',
        'title' => 'Hansgrohe',
        'desc'  => 'Смесители, душевые системы и термостаты премиум-бренда. Гарантия, доставка по РФ.',
        'cta'   => 'Смотреть Hansgrohe',
        'url'   => 'https://ru.i07o.xyz/6ac72cb14e6e1?erid=2SDnjdpUriu',
        'icon'  => '🚰',
        'tags'  => ['kak-vybrat-smesitel', 'umnye-smesiteli-ekonomiya-vody', 'termostat-dlya-dusha-i-vanny',
                    'dushevaya-sistema-vybor', 'dushevaya-lejka-shlang-vybor',
                    'dushevoe-ograzhdenie-i-poddon-vybor', 'gigienicheskiy-dush-podklyucheniye',
                    'vynosnaya-kolonna-smestitelya-vanna'],
      ],
      // Aquanet (aquanet.ru) — мебель для ванной, раковины, ванны, зеркала (Indoleads, одобрен
      // 2026-10-08, 4.85%). Профильный для страниц про раковины/ванны/дизайн ванной → ПЕРЕД
      // Сантехника Тут. Теги не пересекаются с Hansgrohe (у того — смесители/души).
      [
        'id'    => 'aquanet',
        'title' => 'Aquanet',
        'desc'  => 'Мебель для ванной, раковины, ванны и зеркала. Доставка и сборка по РФ.',
        'cta'   => 'Смотреть Aquanet',
        'url'   => 'https://ru.gettracker.net/6ac72cd364948?erid=2SDnjdK8ZkK',
        'icon'  => '🛁',
        'tags'  => ['ustanovka-rakoviny-i-sifona', 'dizayn-vannoy', 'remont-vannoy-komnaty-s-nulya-gid',
                    'dush-ili-vanna-dlya-malogo-santeuzla'],
      ],
      // СМГ-Кухни (smg-kitchen.ru) — кухни на заказ (Indoleads, одобрен 2026-10-08, 4.84%).
      // Профильный для кухонных страниц (гарнитур, ремонт/интерьер кухни). Вертикаль «кухни»
      // раньше была пустой. Теги — только про кухонный гарнитур, без пересечения с мебелью/interer.
      [
        'id'    => 'smgkitchen',
        'title' => 'СМГ-Кухни',
        'desc'  => 'Кухни на заказ: фасады, столешницы, фурнитура. Замер, проект и доставка по РФ.',
        'cta'   => 'Смотреть кухни на заказ',
        'url'   => 'https://ru.z02o.xyz/6ac72cfba367e?erid=2SDnjboxQA5',
        'icon'  => '🍽',
        'tags'  => ['kuhonnyy-garnitur-fasady-stoleshnitsa', 'remont-kuhni-poryadok-rabot', 'interer-kuhni'],
      ],
      // KitchenTrade (kitchentrade.ru) — встраиваемая кухонная техника (Indoleads, одобрен
      // 2026-10-08, 3.09%). Не пересекается с СМГ-Кухни (та — гарнитуры на заказ): теги — про
      // встройку (варочная панель/духовка, посудомойка, вытяжка, встроенная техника).
      [
        'id'    => 'kitchentrade',
        'title' => 'KitchenTrade',
        'desc'  => 'Встраиваемая кухонная техника: варочные панели, духовые шкафы, вытяжки, посудомоечные машины. Доставка по РФ.',
        'cta'   => 'Смотреть кухонную технику',
        'url'   => 'https://ru.io10.info/6ac75c65623b0?erid=2SDnjcwzhKe',
        'icon'  => '🍳',
        'tags'  => ['vstroennaya-tehnika-dlya-kuhni', 'podklyuchenie-varochnoy-paneli-i-duhovki',
                    'podklyuchenie-posudomoechnoy-mashiny', 'vytyazhka-dlya-kuhni-vybor'],
      ],
      // Сантехника Тут — профильный интернет-гипермаркет сантехники, доставка по РФ,
      // средний чек 30000₽ → CPA (/g/, 3.36%). Стоит раньше Петровича: на статьях
      // про сантехнику (унитаз, раковина, смеситель, бойлер, душ) профильный магазин
      // релевантнее общего строймага. На сантех-страницах блок покажет обоих.
      [
        'id'    => 'santehnikatut',
        'title' => 'Сантехника Тут',
        'desc'  => 'Профильный гипермаркет сантехники: смесители, унитазы, ванны, душ. Доставка по РФ.',
        'cta'   => 'Смотреть в Сантехника Тут',
        'url'   => 'https://dorinebeaumont.com/g/nxgdto54265593ebc048eb6db1b093/?erid=25H8d7vbP8SRTvGZQfQ5kD',
        'icon'  => '🚿',
        'tags'  => ['santehnika'],
      ],
      // Мир Климата (mircli.ru) — профильный магазин климата/отопления (Indoleads, одобрен
      // 2026-10-08). Закрывает ранее ПУСТУЮ вертикаль: кондиционеры, обогреватели, тёплый пол,
      // водонагреватели, радиаторы, вентиляция. Теги — по статьям темы И по слагам профильных
      // калькуляторов (кондиционер, тёплый пол ×2, радиаторы, воздухообмен), блок рендерится и
      // в calc.php. Стоит ПЕРЕД широкими офферами (AliExpress/Петрович), чтобы вести на своих
      // страницах как профильный магазин (как Сантехника Тут на сантех-страницах).
      [
        'id'    => 'mircli',
        'title' => 'Мир Климата',
        'desc'  => 'Климатическая техника и отопление: кондиционеры, обогреватели, тёплый пол, водонагреватели, радиаторы, вентиляция. Доставка по РФ.',
        'cta'   => 'Смотреть в Мир Климата',
        'url'   => 'https://ru.z05o.xyz/6ac72b541437a?erid=2SDnjdZedpF',
        'icon'  => '🌡️',
        'tags'  => ['kak-vybrat-konditsioner', 'montazh-kondicionera-elektrika-trassa',
                    'obogrevatel-dlya-kvartiry-vybor', 'elektrokotel-dlya-doma-vybor',
                    'teplyy-pol', 'vodyanoy-teplyy-pol-v-kvartire', 'vodonagrevatel-boyler-vybor-montazh',
                    'zamena-radiatorov-otopleniya', 'rekuperator-pritochnaya-ventilyaciya-kvartiry',
                    'ventilyaciya-sanuzla-tyaga-i-ventilyator',
                    'moshchnost-kondicionera', 'elektricheskiy-teplyy-pol', 'vodyanoy-teplyy-pol',
                    'sekcii-radiatorov', 'vozduhoobmen'],
      ],
      // ВсеИнструменты (vseinstrumenti.ru) — лидер рынка инструмента/DIY (Indoleads, одобрен
      // 2026-10-08). Профильный магазин на инструментальных страницах → стоит ПЕРЕД AliExpress,
      // чтобы вести слот (AliExpress уходит на второй). Большие чеки компенсируют % (1–1.5%).
      [
        'id'    => 'vseinstrumenti',
        'title' => 'ВсеИнструменты',
        'desc'  => 'Крупнейший магазин инструмента и оборудования: дрели, перфораторы, уровни, крепёж, расходники. Доставка по РФ.',
        'cta'   => 'Смотреть во ВсеИнструменты',
        'url'   => 'https://ru.trackerpro.org/6ac72c96d7811?erid=2SDnjcJ8CBq',
        'icon'  => '🧰',
        'tags'  => ['instrumenty-dlya-remonta', 'krepezh-v-stenu-dyubeli-i-ankery',
                    'shtroblenie-sten-pod-provodku', 'elektrika', 'led-podsvetka-nishi-i-karnizov'],
      ],
      // Бигам (bigam.ru) — электро/садовая/климат-техника, генераторы, ИБП (Indoleads, одобрен
      // 2026-10-08, 2.58%). Теги — уникальные для него страницы, где не конкурирует с
      // ВсеИнструменты: генератор/ИБП для дома и повысительный насос.
      [
        'id'    => 'bigam',
        'title' => 'Бигам',
        'desc'  => 'Генераторы, ИБП, насосы, электро- и садовая техника. Доставка по РФ.',
        'cta'   => 'Смотреть в Бигам',
        'url'   => 'https://ru.i08o.xyz/6ac72d3482fa4?erid=2SDnjdZynVV',
        'icon'  => '🔌',
        'tags'  => ['ibp-i-generator-dlya-doma', 'povysitelnyy-nasos-v-kvartire'],
      ],
      // Мегамаркет (Сбер) УБРАН 2026-10-06 (программа приостановлена).
      // AliExpress УБРАН 2026-11-11 по правилу сети (AliExpress не используем; товарный
      // diplink не держал цель — уходил на главную). Электрические/LED/инструментальные
      // страницы теперь закрывает ВсеИнструменты (тег 'elektrika' добавлен выше).
      [
        'id'    => 'malare',
        'title' => 'Malare',
        'desc'  => 'Краски для дома от завода-производителя: интерьерные, фасадные, декоративные.',
        'cta'   => 'Выбрать краску',
        'url'   => 'https://hvjjg.com/g/km68poc2w35593ebc048e1ad5bc072/?erid=2bL9aMPo2e49hMef4rqUn6AAV2',
        'icon'  => '🎨',
        'tags'  => ['kraska', 'pokraska-sten-kvartiry-sovety', 'podgotovka-sten-pod-pokrasku',
                    'potolok-pod-pokrasku-vyravnivanie', 'dekorativnaya-shtukaturka-faktury',
                    'gruntovka-sten-osnovy'],
      ],
      // Williams et Oliver (williams-oliver.ru) — премиум-посуда/кухонная утварь (Indoleads,
      // одобрен 2026-10-08, 5.85–10%). Релевантная страница на ремонтном сайте по сути одна —
      // выбор кухонного ножа; ставим перед Евродомом, чтобы там вести слот. Объём заведомо малый.
      [
        'id'    => 'williamsoliver',
        'title' => 'Williams et Oliver',
        'desc'  => 'Премиальная посуда, ножи и кухонная утварь мировых брендов. Доставка по РФ.',
        'cta'   => 'Смотреть посуду',
        'url'   => 'https://ru.z02o.xyz/6ac72d4180378?erid=2SDnjdALgLp',
        'icon'  => '🍴',
        'tags'  => ['kak-vybrat-kuhonnyy-nozh'],
      ],
      [
        'id'    => 'eurodom',
        'title' => 'Евродом',
        'desc'  => 'Премиум-товары для дома: посуда, декор, текстиль. Бренды Zwilling, WMF, Peugeot.',
        'cta'   => 'Смотреть Евродом',
        'url'   => 'https://yynbx.com/g/wxsxy74ehc5593ebc0482a9bafdd81/?erid=MvGzQC98w3Z1gMq1mSxY8C15',
        'icon'  => '🏡',
        'tags'  => ['interer'],
      ],
      // Woodgrand — завод террасной доски из ДПК/МПК (декинг, фасады, ограждения).
      // Продукт уличный/полу-уличный → на нашем сайте бьётся в узкую, но точную нишу:
      // пол балкона и лоджии (декинг — популярный финиш). CPA (/g/, Per Sale): доставка
      // по РФ, аппрув 99%, EPC 21614 ₽, высокий интент «обустраиваю балкон». Ставим ПЕРЕД
      // Петровичем/МЕГАСТРОЙ, чтобы на балконных страницах выигрывал слот у широких сетей.
      [
        'id'    => 'woodgrand',
        'title' => 'Woodgrand',
        'desc'  => 'Террасная доска из ДПК для пола балкона и лоджии: не боится влаги, не требует ухода. Бесплатные образцы.',
        'cta'   => 'Смотреть террасную доску',
        'url'   => 'https://dbnua.com/g/6zx21qevom5593ebc048c253dd3ed1/?erid=2bL9aMPo2e49hMef4rqyCzAiCX',
        'icon'  => '🪵',
        'tags'  => ['pol-na-balkone-i-lodzhii', 'dizayn-balkona-kak-komnaty', 'uteplenie-lodzhii', 'holodnoe-i-teploe-osteklenie-balkona'],
      ],
      [
        'id'    => 'petrovich',
        'title' => 'Петрович',
        'desc'  => 'Стройматериалы, сухие смеси, сантехника и инструмент. Доставка за 2–4 часа.',
        'cta'   => 'Смотреть в Петровиче',
        'url'   => 'https://dhwnh.com/g/fjtv2ijs435593ebc0483d96fce434/?erid=25H8d7vbP8SRTvG4XfhAnc',
        'icon'  => '🧱',
        'tags'  => ['remont', 'santehnika', 'smeta', 'materialy',
                    'smeta-remonta-kvartiry', 'smeta-remonta-chastnogo-doma',
                    'byudzhet-kapitalnogo-remonta-raschet', 'raschet-materialov-dlya-remonta',
                    'chek-list-zakupok-do-nachala-remonta', 'instrumenty-dlya-remonta',
                    'zakupki-stroymaterialov-onlayn',
                    // окна: герметик, уплотнитель, подоконник, материалы для откосов и шумоизоляции (03.12.2026)
                    'steklopaket-tripleks-shumozashchita', 'zvukozashchita-okon-v-kvartire',
                    'germetik-montazhnyy-shov-okon', 'zamena-uplotnitelya-okon',
                    'podokonnnik-montazh-i-kondensat', 'otkosy-okon-shtukaturka-gkl-sendvich'],
      ],
      // Твой Дом (tvoydom.ru) — гипермаркет «дом/ремонт/сад», вся РФ, CPS 4.25–6.38% (Indoleads,
      // одобрен 2026-10-08). Прямой профиль сайта — ставим сразу ПОСЛЕ Петровича, чтобы на общих
      // ремонт/материальных страницах стабильно брать 2-й слот в паре с ним. МЕГАСТРОЙ сохраняет
      // свои уникальные теги (mebel, zakupki-stroymaterialov-onlayn), поэтому не вытесняется совсем.
      [
        'id'    => 'tvoydom',
        'title' => 'Твой Дом',
        'desc'  => 'Гипермаркет для дома и ремонта: стройматериалы, инструмент, сантехника, товары для дома и сада. Доставка по РФ.',
        'cta'   => 'Смотреть в Твой Дом',
        'url'   => 'https://ru.i07o.xyz/6ac75c3dbbe7e?erid=2SDnjek8Bjn',
        'icon'  => '🏬',
        'tags'  => ['remont', 'materialy', 'raschet-materialov-dlya-remonta',
                    'chek-list-zakupok-do-nachala-remonta', 'byudzhet-kapitalnogo-remonta-raschet',
                    'smeta-remonta-kvartiry', 'smeta-remonta-chastnogo-doma'],
      ],
      // Максидом — DIY-гипермаркет (мебель, товары для дома, инструмент). Ссылка
      // тарифа CPC (/c/, ₽8/клик по РФ), а НЕ CPA: магазин гео-ограничен (СПб+Москва),
      // покупок с всероссийского трафика мало, поэтому платим за клик, а не за заказ.
      // Ниша разведена с Петровичем: Максидом на интерьер/мебель/инструмент, Петрович
      // на ремонт/сантехнику/смету. CPA-запас (/g/) и коды баннеров — внизу файла.
      [
        'id'    => 'maxidom',
        'title' => 'Максидом',
        'desc'  => 'Гипермаркет для дома: мебель, инструмент, декор и товары для дачи.',
        'cta'   => 'Смотреть в Максидоме',
        'url'   => 'https://uuwgc.com/c/vw6dqabpgk5593ebc048b6a2cdd7f0/?erid=25H8d7vbP8SRTvH4HtSZJ1',
        'icon'  => '🔨',
        'tags'  => ['mebel', 'interer', 'instrumenty-dlya-remonta', 'obmer-kvartiry-svoimi-rukami',
                    'krepezh-v-stenu-dyubeli-i-ankery'],
      ],
      // Профи.ру — сервис поиска мастеров/специалистов. Ссылка CPA (/g/, Per Sale):
      // подтверждённая заявка 41–300 ₽, EPC оффера 358 ₽, работает по РФ+Казахстану,
      // интент на статьях «нужен мастер» высокий — тут CPA кратно выгоднее CPC ₽8.
      // Уникальная категория (услуги), с остальными офферами не пересекается.
      [
        'id'    => 'profi',
        'title' => 'Профи.ру',
        'desc'  => 'Проверенные мастера и бригады для ремонта под конкретную задачу.',
        'cta'   => 'Найти мастера на Профи.ру',
        'url'   => 'https://dkfrh.com/g/zqyi8ot6o25593ebc0487e4bf1243c/?erid=MvGzQC98w3Z1gMq1kwWR4fyN',
        'icon'  => '🛠',
        'tags'  => ['vybor-remontnoj-brigady', 'chto-vhodit-v-remont-pod-klyuch',
                    'brigada-brosila-obekt-chto-delat', 'sroki-remonta-kvartiry-po-etapam',
                    'otkuda-berutsya-ceny-na-remont'],
      ],
      // МЕГАСТРОЙ — федеральная DIY-сеть (стройка/ремонт/декор/сад), доставка по всей РФ
      // (в отличие от гео-ограниченного Максидома) → CPA (/g/, Per Sale, 1.55–3.61%),
      // EPC оффера 501 ₽. Ставим В РОТАЦИЮ к Петровичу на строй-материальных страницах:
      // на пересекающихся тегах блок покажет обоих (Петрович + МЕГАСТРОЙ, лимит 2) —
      // читатель сравнивает две сети. Имя МЕГАСТРОЙ узнаваемо в Поволжье/Татарстане.
      [
        'id'    => 'megastroy',
        'title' => 'МЕГАСТРОЙ',
        'desc'  => 'Строительный DIY-гипермаркет: материалы, инструмент, декор и сад.',
        'cta'   => 'Смотреть в МЕГАСТРОЙ',
        'url'   => 'https://bednari.com/g/xcawb6ikii5593ebc048161cbbe6df/?erid=5jtCeReNwxHpfQTEQWKMenp',
        'icon'  => '🏬',
        'tags'  => ['mebel', 'remont', 'materialy', 'raschet-materialov-dlya-remonta',
                    'zakupki-stroymaterialov-onlayn', 'chek-list-zakupok-do-nachala-remonta'],
      ],
    ];
  }
}

/* ── Финансовые офферы (Leads.su): кешбэк-карты и ипотека ──────────────────────
 * Отдельный модуль от «Где купить»: своя разметка и ОБЯЗАТЕЛЬНАЯ маркировка
 * (Реклама + рекламодатель + erid; маркировку ОРД сдаёт Leads). Гео-гейт на RU —
 * офферы российские, не-RU читателям блок не показываем (data-geo="RU", скрытие
 * до проверки страны в main.js). Клик идёт через /go/<id> (фильтр ботов); sub-id
 * страницы шлюз добавляет как aff_sub1 (трекер order.zaim-srochno24.ru).
 * События: affiliate_click{network:"leadssu", placement}. Ссылки собраны из
 * кабинета Leads (площадка 1343118 «ДомЭксперт»).
 */
if (!function_exists('domexpert_finance_offers')) {
  function domexpert_finance_offers(): array {
    // Общие теги страниц для кешбэк-карт: смета/бюджет/материалы (оплата стройки).
    $cardTags = [
      'smeta', 'materialy',
      'smeta-remonta-kvartiry', 'smeta-remonta-chastnogo-doma',
      'otkuda-berutsya-ceny-na-remont', 'chto-vhodit-v-remont-pod-klyuch',
      'raschet-materialov-dlya-remonta', 'chek-list-zakupok-do-nachala-remonta',
      'zakupki-stroymaterialov-onlayn',
    ];
    return [
      // Ипотека — на страницах про покупку/капремонт квартиры (крупная трата).
      [
        'id'    => 'alfa-ipoteka',
        'kind'  => 'ipoteka',
        'title' => 'Ипотека в Альфа-Банке',
        'desc'  => 'Новостройка, вторичка и рефинансирование. Предварительное решение онлайн — чтобы спланировать бюджет покупки и ремонта.',
        'cta'   => 'Рассчитать ипотеку',
        'url'   => 'https://order.zaim-srochno24.ru/click/a6a5159ccf659cfa57090f935486a02b?erid=2W5zFJR6Pqb',
        'erid'  => '2W5zFJR6Pqb',
        'adv'   => 'АО «Альфа-Банк»',
        'icon'  => '🏦',
        'tags'  => ['remont-v-novostroyke-s-chego-nachat', 'remont-vtorichki-chto-menyat',
                    'kapitalnyy-remont-kvartiry-polnyy-gid', 'byudzhet-kapitalnogo-remonta-raschet',
                    'dizayn-proekt-kvartiry-sostav-cena'],
      ],
      // Кешбэк-карты — на страницах про смету/материалы («кешбэк на стройматериалы»).
      [
        'id'    => 'alfa-card',
        'kind'  => 'card',
        'title' => 'Альфа-Карта с кэшбэком',
        'desc'  => 'Кэшбэк на покупки и бесплатное обслуживание — удобно платить за стройматериалы и возвращать часть трат.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/50387b594f6e7d1e4adb766783e80b90?erid=2W5zFJsuZWH',
        'erid'  => '2W5zFJsuZWH',
        'adv'   => 'АО «Альфа-Банк»',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
      [
        'id'    => 'psb-card',
        'kind'  => 'card',
        'title' => 'ПСБ «Твой кешбэк»',
        'desc'  => 'Дебетовая карта с кешбэком до 5% в выбранных категориях и бесплатным обслуживанием.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/6f036a2a9b617bc2556a3d23c96540d3?erid=2W5zFFyE2ME',
        'erid'  => '2W5zFFyE2ME',
        'adv'   => 'ПАО «Промсвязьбанк»',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
      [
        'id'    => 'mts-card',
        'kind'  => 'card',
        'title' => 'МТС Деньги — дебетовая карта',
        'desc'  => 'Кэшбэк на повседневные покупки и бесплатное обслуживание. Выпуск и доставка по России.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/0b28a6f830379afdd3309a2f8b23459b?erid=2W5zFGWDkkh',
        'erid'  => '2W5zFGWDkkh',
        'adv'   => 'ПАО «МТС-Банк»',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
      [
        'id'    => 'akbars-card',
        'kind'  => 'card',
        'title' => 'Ак Барс — дебетовая карта',
        'desc'  => 'Кэшбэк на покупки и бесплатное обслуживание от надёжного банка. Выпуск и доставка по России.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/514bebb3e1cae79466a44ab907f63b0a?erid=2W5zFJEyZdj',
        'erid'  => '2W5zFJEyZdj',
        'adv'   => 'ПАО «АК БАРС» БАНК',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
      [
        // ⚠️ Оффер ОТП требует написание «Кэшбэк» через «э» (правило рекламодателя).
        'id'    => 'otp-card',
        'kind'  => 'card',
        'title' => 'ОТП — дебетовая карта',
        'desc'  => 'Кэшбэк на повседневные и обязательные расходы, бесплатное обслуживание. Доставка по России.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/7bbd0343f4b63415d690c098cfe2f26f?erid=2W5zFK65sSZ',
        'erid'  => '2W5zFK65sSZ',
        'adv'   => 'АО «ОТП Банк»',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
      [
        'id'    => 'mtsbank-card',
        'kind'  => 'card',
        'title' => 'МТС Банк «Скидка везде»',
        'desc'  => 'Скидка на покупки в интернете и магазинах вместо кэшбэка. Бесплатное обслуживание, доставка по России.',
        'cta'   => 'Оформить карту',
        'url'   => 'https://order.zaim-srochno24.ru/click/846c326b177612a26fcd2ac2f9a99465?erid=2W5zFK35WgR',
        'erid'  => '2W5zFK35WgR',
        'adv'   => 'ПАО «МТС-Банк»',
        'icon'  => '💳',
        'tags'  => $cardTags,
      ],
    ];
  }
}

if (!function_exists('domexpert_finance_pick')) {
  /**
   * Выбор финансовых офферов под теги страницы. Ипотека приоритетнее: если
   * страница про покупку/капремонт — показываем её (1 оффер). Иначе кешбэк-карты
   * (до 2). Так на странице один связный блок одного вида, без мешанины.
   */
  function domexpert_finance_pick(array $tags = []): array {
    $all = domexpert_finance_offers();
    foreach ($all as $o) {
      if (($o['kind'] ?? '') === 'ipoteka' && array_intersect($o['tags'] ?? [], $tags)) {
        return [$o];
      }
    }
    // Кешбэк-карты: равномерная ротация по странице, чтобы все карты получали
    // сопоставимый показ и EPC можно было сравнить. Собираем все подходящие, берём
    // 2 со сдвигом от хэша страницы (детерминированно для статики — на одной странице
    // всегда одна пара, но разные страницы крутят разные пары через весь набор).
    $cards = [];
    foreach ($all as $o) {
      if (($o['kind'] ?? '') === 'card' && array_intersect($o['tags'] ?? [], $tags)) {
        $cards[] = $o;
      }
    }
    $n = count($cards);
    if ($n <= 2) { return $cards; }
    $pageSlug = $tags[0] ?? '';
    $off = abs(crc32($pageSlug)) % $n;
    $out = [];
    for ($i = 0; $i < 2; $i++) { $out[] = $cards[($off + $i) % $n]; }
    return $out;
  }
}

if (!function_exists('domexpert_finance_block')) {
  /**
   * Рендерит финансовый блок (кешбэк-карты или ипотека) под теги страницы.
   * Пусто, если подходящих офферов нет. Скрыт (hidden, data-geo="RU") до проверки
   * страны — показываем только RU-читателям. Каждый оффер несёт свою маркировку
   * «Реклама · <рекламодатель> · erid», data-net="leadssu" и data-placement.
   */
  function domexpert_finance_block(array $tags = []): string {
    $offers = domexpert_finance_pick($tags);
    if (!$offers) { return ''; }

    $kind      = $offers[0]['kind'] ?? 'card';
    $pageSlug  = $tags[0] ?? '';
    $heading   = $kind === 'ipoteka' ? 'Ипотека на квартиру' : 'Кэшбэк-карта на стройматериалы';
    $placement = $kind === 'ipoteka' ? 'finance_ipoteka' : 'finance_card';
    $rel = 'sponsored nofollow noopener';

    $items = '';
    foreach ($offers as $o) {
      $url   = htmlspecialchars(domexpert_go_href($o['id'] ?? '', $pageSlug), ENT_QUOTES, 'UTF-8');
      $goAttrs = domexpert_go_attrs($o['id'] ?? '', $pageSlug);
      $title = htmlspecialchars($o['title'], ENT_QUOTES, 'UTF-8');
      $desc  = htmlspecialchars($o['desc'] ?? '', ENT_QUOTES, 'UTF-8');
      $cta   = htmlspecialchars($o['cta'] ?? 'Перейти', ENT_QUOTES, 'UTF-8');
      $icon  = htmlspecialchars($o['icon'] ?? '💳', ENT_QUOTES, 'UTF-8');
      $id    = htmlspecialchars($o['id'] ?? '', ENT_QUOTES, 'UTF-8');
      $erid  = htmlspecialchars($o['erid'] ?? '', ENT_QUOTES, 'UTF-8');
      $adv   = htmlspecialchars($o['adv'] ?? '', ENT_QUOTES, 'UTF-8');
      $mark  = 'Реклама' . ($adv !== '' ? ' · ' . $adv : '') . ($erid !== '' ? ' · erid: ' . $erid : '');
      $items .= <<<HTML
    <a class="fin-item" {$goAttrs} target="_blank" rel="{$rel}" data-ad="{$id}" data-net="leadssu" data-placement="{$placement}">
      <span class="fin-icon" aria-hidden="true">{$icon}</span>
      <span class="fin-text"><strong class="fin-title">{$title}</strong><span class="fin-desc">{$desc}</span><span class="fin-mark">{$mark}</span></span>
      <span class="fin-cta">{$cta} →</span>
    </a>

HTML;
    }
    $h = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<aside class="fin-block" data-geo="RU" hidden aria-label="Финансовые предложения">
  <p class="fin-head">{$h}</p>
{$items}</aside>
HTML;
  }
}

/* ── Зарубежные офферы (показ ТОЛЬКО вне РФ, решение владельца 18.11) ──────────
 * Planner 5D (Affise, RevShare 25%, оффер #4 Web Offer, принят 30.11.2026). Блок скрыт
 * (hidden, data-geo="NONRU") до проверки страны: main.js показывает его только если
 * страна известна и не RU, иначе удаляет из DOM. Ссылка — через /go с подписью (B'),
 * sub1=prodom-<страница>. Маркировка: «Реклама · зарубежный сервис, на английском». */
if (!function_exists('domexpert_foreign_offers')) {
  function domexpert_foreign_offers(): array {
    return [[
      'id'    => 'planner5d',
      'title' => 'Planner 5D',
      'desc'  => 'Онлайн-планировщик: нарисуйте план квартиры и обставьте её в 2D и 3D. Сервис на английском, есть бесплатный тариф.',
      'cta'   => 'Открыть Planner 5D',
      'url'   => 'https://go.planner5d.com/click?pid=2921&offer_id=4',
      'icon'  => '🏠',
      'tags'  => ['planirovshchik-remonta', 'obmer-kvartiry-svoimi-rukami', 'plan-kvartiry-gde-vzyat',
                  'dizayn-proekt-kvartiry-sostav-cena', 'kuhnya-gostinaya-planirovka-zonirovanie',
                  'dizayn-prihozhey-planirovka-hranenie', 'shkaf-kupe-planirovka-napolnenie'],
    ]];
  }
}

if (!function_exists('domexpert_foreign_block')) {
  function domexpert_foreign_block(array $tags = []): string {
    $o = null;
    foreach (domexpert_foreign_offers() as $c) { if (array_intersect($c['tags'], $tags)) { $o = $c; break; } }
    if (!$o) { return ''; }
    $goAttrs = domexpert_go_attrs($o['id'], $tags[0] ?? '');
    $t = htmlspecialchars($o['title'], ENT_QUOTES, 'UTF-8'); $d = htmlspecialchars($o['desc'], ENT_QUOTES, 'UTF-8');
    $c = htmlspecialchars($o['cta'], ENT_QUOTES, 'UTF-8'); $i = htmlspecialchars($o['icon'], ENT_QUOTES, 'UTF-8');
    return <<<HTML
<aside class="fin-block" data-geo="NONRU" hidden aria-label="Предложение для читателей вне России">
  <p class="fin-head">Нарисовать план онлайн</p>
    <a class="fin-item" {$goAttrs} target="_blank" rel="sponsored nofollow noopener" data-ad="planner5d" data-net="planner5d" data-placement="foreign_planner">
      <span class="fin-icon" aria-hidden="true">{$i}</span>
      <span class="fin-text"><strong class="fin-title">{$t}</strong><span class="fin-desc">{$d}</span><span class="fin-mark">Реклама · зарубежный сервис, на английском</span></span>
      <span class="fin-cta">{$c} →</span>
    </a>
</aside>
HTML;
  }
}

if (!function_exists('domexpert_aff_network')) {
  /**
   * Партнёрская сеть по хосту реального deeplink (для data-net в разметке →
   * корректный параметр network в affiliate_click). Зеркало affPlatform() из
   * main.js, плюс leadssu (финансовые офферы).
   */
  function domexpert_aff_network(string $url): string {
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if ($host === '') { return 'admitad'; }
    if (strpos($host, 'zaim-srochno24') !== false) { return 'leadssu'; }
    if (strpos($host, 'planner5d') !== false) { return 'planner5d'; }
    if (preg_match('/^ru\.|\.xyz$|trackerpro|gettracker|io0\d|io10|z0\d|i0\d/', $host)) { return 'indoleads'; }
    if (strpos($host, 'ytebb.com') !== false) { return 'sbermarketing'; }
    return 'admitad';
  }
}

if (!function_exists('domexpert_go_targets')) {
  /**
   * Карта id → партнёрский deeplink для редиректора /go/<id>.
   * Единственный источник целей: сами офферы + инлайновые баннеры сайдбара.
   * Её же билд выгружает в JSON для Cloudflare Pages Function (.com).
   */
  function domexpert_go_targets(): array {
    $map = [];
    foreach (domexpert_affiliate_offers() as $o) {
      if (!empty($o['id']) && !empty($o['url'])) { $map[$o['id']] = $o['url']; }
    }
    // Финансовые офферы (Leads.su) — тоже через /go/<id> (шлюз добавит aff_sub1).
    foreach (domexpert_finance_offers() as $o) {
      if (!empty($o['id']) && !empty($o['url'])) { $map[$o['id']] = $o['url']; }
    }
    foreach (domexpert_foreign_offers() as $o) { $map[$o['id']] = $o['url']; }
    // Баннеры сайдбара (у них своя ссылка с ?i=4, не из реестра офферов):
    $map['banner-divanboss'] = 'https://zallj.com/g/g3odrskrah5593ebc048fb3b97602e/?i=4&erid=2bL9aMPo2e49hMef4rqUKy1pYL';
    $map['banner-profi']     = 'https://dkfrh.com/g/9oieanlurm5593ebc0487e4bf1243c/?i=4&erid=2bL9aMPo2e49hMef4rqyCujmBL';
    return $map;
  }
}

if (!function_exists('domexpert_affiliate_url_by_id')) {
  /** Deeplink по id оффера/баннера, либо null. Используется go.php (.ru). */
  function domexpert_affiliate_url_by_id(string $id): ?string {
    $map = domexpert_go_targets();
    return $map[$id] ?? null;
  }
}

if (!function_exists('domexpert_go_deeplinks')) {
  /**
   * Категорийные диплинки (24.12.2026): оффер → слаг страницы-источника (?p= из /go) →
   * целевая страница магазина. Без записи клик ведёт на главную магазина, как раньше.
   * Адреса категорий проверены в браузере 24.12.2026; ссылки через сеть проверены кликом
   * (Admitad — параметр ulp, Indoleads — параметр url; sub-id сохраняется).
   * Адреса — с обычными (не процентными) символами: редиректор кодирует их сам, один раз.
   * Твой Дом: категорий стройматериалов в каталоге нет, но товары есть — ведём в поиск
   * по сайту; обоев там нет (поиск «обои» → 404), поэтому для oboi записи нет.
   */
  function domexpert_go_deeplinks(): array {
    return [
      'petrovich' => [
        'oboi'        => 'https://petrovich.ru/catalog/12102/',
        'laminat'     => 'https://petrovich.ru/catalog/1550/',
        'plitka'      => 'https://petrovich.ru/catalog/1351/',
        'shtukaturka' => 'https://petrovich.ru/catalog/1447/',
      ],
      'megastroy' => [
        'oboi'        => 'https://megastroy.com/catalog/dekorativnye-oboi',
        'laminat'     => 'https://megastroy.com/catalog/laminat',
        'plitka'      => 'https://megastroy.com/catalog/plitka',
        'shtukaturka' => 'https://megastroy.com/catalog/shtukaturka',
      ],
      'tvoydom' => [
        'laminat'     => 'https://tvoydom.ru/search/?q=ламинат',
        'plitka'      => 'https://tvoydom.ru/search/?q=плитка',
        'shtukaturka' => 'https://tvoydom.ru/search/?q=штукатурка',
      ],
    ];
  }
}

if (!function_exists('domexpert_go_attrs')) {
  /**
   * Вариант B' (сетевой стандарт 27.11): в статическом HTML нет ни /go-URL, ни
   * партнёрских URL — только id оффера и слаг страницы. Адрес /go/<id>?p=<слаг>
   * подставляет main.js в момент нажатия (pointerdown/focus/click). Без JS ссылка
   * никуда не ведёт — это и отсекает ботов, читающих статический HTML.
   */
  function domexpert_go_attrs(string $id, string $pageSlug = ''): string {
    $ps = preg_replace('/[^A-Za-z0-9_-]/', '', $pageSlug);
    return 'href="#" data-go="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"'
         . ($ps !== '' ? ' data-gop="' . htmlspecialchars($ps, ENT_QUOTES, 'UTF-8') . '"' : '');
  }
}

if (!function_exists('domexpert_go_href')) {
  /**
   * Внутренняя ссылка-редиректор вместо прямого deeplink в разметке.
   * Все партнёрские клики идут через /go/<id> — так боты, которые ходят по
   * ссылкам из своего списка URL, не доходят до партнёра (go.php/Function
   * отдаёт им 204 без Location), и сеть не засчитывает их как клики людей.
   * $pageSlug подмешивается как ?p=<slug> → subid на стороне редиректора.
   */
  function domexpert_go_href(string $id, string $pageSlug = ''): string {
    $href = '/go/' . rawurlencode($id);
    $ps = preg_replace('/[^A-Za-z0-9_-]/', '', $pageSlug);
    if ($ps !== '') { $href .= '?p=' . rawurlencode($ps); }
    return $href;
  }
}

if (!function_exists('domexpert_affiliate_pick')) {
  /**
   * Выбор офферов под теги страницы. Оффер подходит, если у него есть тег 'all'
   * или пересечение с $tags. Порядок реестра сохраняется.
   */
  function domexpert_affiliate_pick(array $tags = [], int $limit = 2): array {
    $picked = [];
    foreach (domexpert_affiliate_offers() as $o) {
      if (empty($o['url'])) { continue; }
      $ot = $o['tags'] ?? ['all'];
      if (in_array('all', $ot, true) || array_intersect($ot, $tags)) {
        $picked[] = $o;
        if (count($picked) >= $limit) { break; }
      }
    }
    return $picked;
  }
}

if (!function_exists('domexpert_affiliate_block')) {
  /**
   * Рендерит блок «Где купить». Возвращает '' если подходящих офферов нет —
   * поэтому вызов безопасен на любой странице.
   */
  function domexpert_affiliate_block(array $tags = [], int $limit = 2): string {
    $offers = domexpert_affiliate_pick($tags, $limit);
    if (!$offers) { return ''; }

    $pageSlug = $tags[0] ?? '';
    $rel = 'sponsored nofollow noopener';
    $items = '';
    foreach ($offers as $o) {
      // href — внутренний /go/<id> (фильтр ботов), а не прямой deeplink.
      $url   = htmlspecialchars(domexpert_go_href($o['id'] ?? '', $pageSlug), ENT_QUOTES, 'UTF-8');
      $goAttrs = domexpert_go_attrs($o['id'] ?? '', $pageSlug);
      $title = htmlspecialchars($o['title'], ENT_QUOTES, 'UTF-8');
      $desc  = htmlspecialchars($o['desc'] ?? '', ENT_QUOTES, 'UTF-8');
      $cta   = htmlspecialchars($o['cta'] ?? 'Перейти', ENT_QUOTES, 'UTF-8');
      $icon  = htmlspecialchars($o['icon'] ?? '🛒', ENT_QUOTES, 'UTF-8');
      $id    = htmlspecialchars($o['id'] ?? '', ENT_QUOTES, 'UTF-8');
      $net   = htmlspecialchars(domexpert_aff_network($o['url'] ?? ''), ENT_QUOTES, 'UTF-8');
      $items .= <<<HTML
    <a class="aff-item" {$goAttrs} target="_blank" rel="{$rel}" data-ad="{$id}" data-net="{$net}">
      <span class="aff-icon" aria-hidden="true">{$icon}</span>
      <span class="aff-text"><strong class="aff-title">{$title}</strong><span class="aff-desc">{$desc}</span></span>
      <span class="aff-cta">{$cta} →</span>
    </a>

HTML;
    }

    return <<<HTML
<aside class="aff-block" aria-label="Партнёрские магазины">
  <span class="aff-label">Реклама · где купить</span>
{$items}</aside>
HTML;
  }
}

if (!function_exists('domexpert_sidebar_banner')) {
  /**
   * Контекстный баннер 300×250 в сайдбаре — монетизирует ранее пустой слот.
   * На мебельных страницах показывает Divan BOSS (в тему), на остальных —
   * Профи.ру (релевантен любому ремонту, «нужен мастер»). $tags — теги страницы
   * ([slug, catSlug]); если среди подходящих офферов есть мебельный — баннер мебельный.
   * Картинка адаптивная, erid в ссылке, метка «Реклама» — маркировка соблюдена.
   */
  function domexpert_sidebar_banner(array $tags = []): string {
    // Мебельный баннер — на всей рубрике «Мебель» (catSlug) и на интерьерных
    // страницах, где подходит мягкая мебель (совпал оффер divanboss/zvet).
    $isFurniture = in_array('mebel', $tags, true);
    if (!$isFurniture) {
      foreach (domexpert_affiliate_pick($tags, 5) as $o) {
        if (in_array($o['id'], ['divanboss', 'zvet', 'divanru'], true)) { $isFurniture = true; break; }
      }
    }
    // href — внутренний /go/<id> (фильтр ботов). Картинка баннера грузится
    // напрямую с aflink.ru (это показ, не клик); сам клик идёт через /go.
    $pageSlug = $tags[0] ?? '';
    if ($isFurniture) {
      $href = domexpert_go_href('banner-divanboss', $pageSlug);
      $img  = 'https://aflink.ru/b/g3odrskrah5593ebc048fb3b97602e/';
      $alt  = 'Divan BOSS — мягкая и корпусная мебель от производителя';
    } else {
      $href = domexpert_go_href('banner-profi', $pageSlug);
      $img  = 'https://aflink.ru/b/9oieanlurm5593ebc0487e4bf1243c/';
      $alt  = 'Профи.ру — проверенные мастера для ремонта';
    }
    $h = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
    $goAttrs = domexpert_go_attrs($isFurniture ? 'banner-divanboss' : 'banner-profi', $pageSlug);
    $i = htmlspecialchars($img,  ENT_QUOTES, 'UTF-8');
    $a = htmlspecialchars($alt,  ENT_QUOTES, 'UTF-8');
    return <<<HTML
<div class="sidebar-widget aff-banner-widget">
  <span class="aff-banner-label">Реклама</span>
  <a class="aff-banner" {$goAttrs} target="_blank" rel="sponsored nofollow noopener">
    <img src="{$i}" width="300" height="250" alt="{$a}" loading="lazy" decoding="async">
  </a>
</div>
HTML;
  }
}

/* ── Полки рекомендованных товаров (deeplink на конкретные товары) ────────── */

if (!function_exists('domexpert_product_shelves')) {
  /**
   * Полки товаров под тему статьи. Каждая: title (заголовок), tags (на каких
   * страницах), items (товары: icon, name, url — deeplink Admitad на товар).
   * Пустой url у товара — пропускается.
   */
  function domexpert_product_shelves(): array {
    return [
      [
        'id'    => 'instrument-zamer',
        'title' => 'Инструмент для замеров',
        'tags'  => ['zamery-okon-dlya-zakaza', 'instrumenty-dlya-remonta', 'obmer-kvartiry-svoimi-rukami'],
        'items' => [
          ['icon' => '🔦', 'name' => 'Лазерный уровень',   'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D0%BB%D0%B0%D0%B7%D0%B5%D1%80%D0%BD%D1%8B%D0%B9%2B%D1%83%D1%80%D0%BE%D0%B2%D0%B5%D0%BD%D1%8C'],
          ['icon' => '📏', 'name' => 'Рулетка 5 м',        'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D1%80%D1%83%D0%BB%D0%B5%D1%82%D0%BA%D0%B0%2B%D0%B8%D0%B7%D0%BC%D0%B5%D1%80%D0%B8%D1%82%D0%B5%D0%BB%D1%8C%D0%BD%D0%B0%D1%8F%2B5%D0%BC'],
          ['icon' => '🎯', 'name' => 'Лазерный дальномер', 'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D0%BB%D0%B0%D0%B7%D0%B5%D1%80%D0%BD%D1%8B%D0%B9%2B%D0%B4%D0%B0%D0%BB%D1%8C%D0%BD%D0%BE%D0%BC%D0%B5%D1%80'],
        ],
      ],
      [
        'id'    => 'led',
        'title' => 'Всё для LED-подсветки',
        'tags'  => ['led-podsvetka-nishi-i-karnizov', 'dimmery-sveta-led-sovmestimost',
                    'svetovye-stsenarii-v-kvartire', 'led-lenta-montazh-pitanie-profil'],
        'items' => [
          ['icon' => '💡', 'name' => 'Светодиодная лента 12 В', 'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D1%81%D0%B2%D0%B5%D1%82%D0%BE%D0%B4%D0%B8%D0%BE%D0%B4%D0%BD%D0%B0%D1%8F%2B%D0%BB%D0%B5%D0%BD%D1%82%D0%B0%2B12%D0%B2'],
          ['icon' => '📐', 'name' => 'Профиль для ленты',       'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D0%BF%D1%80%D0%BE%D1%84%D0%B8%D0%BB%D1%8C%2B%D0%B4%D0%BB%D1%8F%2B%D1%81%D0%B2%D0%B5%D1%82%D0%BE%D0%B4%D0%B8%D0%BE%D0%B4%D0%BD%D0%BE%D0%B9%2B%D0%BB%D0%B5%D0%BD%D1%82%D1%8B'],
          ['icon' => '🔌', 'name' => 'Блок питания 12 В',        'url' => 'https://rzekl.com/g/1e8d1144945593ebc04816525dc3e8/?ulp=https%3A%2F%2Faliexpress.ru%2Fwholesale%3FSearchText%3D%D0%B1%D0%BB%D0%BE%D0%BA%2B%D0%BF%D0%B8%D1%82%D0%B0%D0%BD%D0%B8%D1%8F%2B12%D0%B2'],
        ],
      ],
    ];
  }
}

if (!function_exists('domexpert_product_shelf_block')) {
  /** Рендерит первую подходящую полку под теги страницы, иначе ''. */
  function domexpert_product_shelf_block(array $tags = []): string {
    // ⚠️ ВРЕМЕННО ОТКЛЮЧЕНО. Deeplink текущей ссылки AliExpress (программа WW) не
    // пробрасывают целевую страницу: параметр ulp игнорируется, все ведут на
    // главную (общий редирект 8ej4e1d). Убрать этот return, когда появятся рабочие
    // deeplink — из программы RU&CIS (заточена под aliexpress.ru) или на конкретный
    // товар (product.html), а не на страницу поиска.
    return '';

    $shelf = null;
    foreach (domexpert_product_shelves() as $s) {
      if (array_intersect($s['tags'], $tags)) { $shelf = $s; break; }
    }
    if (!$shelf || empty($shelf['items'])) { return ''; }
    $rel = 'sponsored nofollow noopener';
    $items = '';
    foreach ($shelf['items'] as $it) {
      if (empty($it['url'])) { continue; }
      $url  = htmlspecialchars($it['url'],  ENT_QUOTES, 'UTF-8');
      $name = htmlspecialchars($it['name'], ENT_QUOTES, 'UTF-8');
      $icon = htmlspecialchars($it['icon'] ?? '🛒', ENT_QUOTES, 'UTF-8');
      $items .= "<a class=\"shelf-item\" href=\"{$url}\" target=\"_blank\" rel=\"{$rel}\">"
              . "<span class=\"shelf-ic\" aria-hidden=\"true\">{$icon}</span>"
              . "<span class=\"shelf-name\">{$name}</span>"
              . "<span class=\"shelf-go\" aria-hidden=\"true\">→</span></a>";
    }
    if ($items === '') { return ''; }
    $title = htmlspecialchars($shelf['title'], ENT_QUOTES, 'UTF-8');
    return "<aside class=\"shelf\" aria-label=\"Товары по теме\">"
         . "<span class=\"shelf-label\">Реклама · рекомендуем купить</span>"
         . "<p class=\"shelf-title\">{$title}</p>"
         . "<div class=\"shelf-grid\">{$items}</div></aside>";
  }
}

/* ── Запас: Максидом ─────────────────────────────────────────────────────────
 * В проде используется CPC-ссылка (/c/, см. оффер 'maxidom' выше). Здесь лежат
 * запасные материалы на случай отдельного display-блока (они идут по CPA /g/):
 *
 * CPA (Per Sale): https://uuwgc.com/g/vw6dqabpgk5593ebc048b6a2cdd7f0/?erid=25H8d7vbP8SRTvH4HtSZJ1
 * CPC (Per Click): https://uuwgc.com/c/vw6dqabpgk5593ebc048b6a2cdd7f0/?erid=25H8d7vbP8SRTvH4HtSZJ1  ← в проде
 *
 * Баннеры (Admitad, тариф CPA — на нашем гео-ограниченном трафике почти пустые):
 *   300×250: https://uuwgc.com/g/kboop4ys9y5593ebc048b6a2cdd7f0/?i=4&erid=2bL9aMPo2e49hMef4piUd2z2s9  img: https://aflink.ru/b/kboop4ys9y5593ebc048b6a2cdd7f0/
 *   728×90:  https://uuwgc.com/g/59tnhpjact5593ebc048b6a2cdd7f0/?i=4&erid=2bL9aMPo2e49hMef4piUd2z2s3  img: https://aflink.ru/b/59tnhpjact5593ebc048b6a2cdd7f0/
 *   160×600: https://uuwgc.com/g/g55ahs9es95593ebc048b6a2cdd7f0/?i=4&erid=2bL9aMPo2e49hMef4piUd2z2s8  img: https://aflink.ru/b/g55ahs9es95593ebc048b6a2cdd7f0/
 * ─────────────────────────────────────────────────────────────────────────── */
