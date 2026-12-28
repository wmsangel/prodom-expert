<?php
/**
 * includes/article-embed-calc.php — рабочий калькулятор прямо в тексте статьи.
 *
 * Зачем: у статьи должно быть что-то своё, чего нет у таких же статей в выдаче.
 * Читатель считает на своих цифрах, не уходя со страницы.
 *
 * Правила карты:
 *  - только калькуляторы с блоком sources в реестре (цифры без источника не встраиваем);
 *  - связь по смыслу, а не по упоминанию слова; одна статья — один калькулятор;
 *  - вводная фраза своя для каждой статьи: что именно посчитать после этого текста.
 */

require_once __DIR__ . '/all-calculators-meta.php';

/** slug статьи => [slug калькулятора, вводная]. */
function domexpert_article_embeds(): array
{
  return [
    'podgotovka-sten-pod-pokrasku' => ['kraska', 'Когда стены готовы, считайте краску и финишный грунт: подставьте размеры своей комнаты и расход с банки.'],
    'pokraska-sten-kvartiry-sovety' => ['kraska', 'Подставьте размеры комнаты и расход с банки, чтобы взять весь объём одной партией.'],
    'potolok-pod-pokrasku-vyravnivanie' => ['kraska', 'Выберите в поле «Поверхность» потолок и посчитайте краску под свои размеры.'],
    'zamena-provodki-v-kvartire' => ['sechenie-kabelya', 'Этап 2 на своих цифрах: сечение кабеля и номинал автомата для каждой группы по её нагрузке и длине.'],
    'podklyuchenie-varochnoy-paneli-i-duhovki' => ['sechenie-kabelya', 'Возьмите мощность из паспорта панели и духового шкафа и проверьте, какое сечение и автомат нужны их линии.'],
    'vybivaet-avtomat-poisk-prichiny' => ['sechenie-kabelya', 'Если автомат отключается под нагрузкой, сложите мощность приборов на этой линии и сравните результат с тем, что стоит в щитке. Увеличивать номинал автомата без замены кабеля нельзя.'],
    'raschet-secheniya-kabelya-tablicy' => ['sechenie-kabelya', 'То же, что в таблицах, но сразу для вашей мощности, длины и способа прокладки.'],
    'avtomaticheskie-vyklyuchateli-kak-vybrat' => ['sechenie-kabelya', 'Номинал автомата выбирают вместе с кабелем: посчитайте пару для своей линии.'],
    'elektrika-na-kuhne-raschet-liniy' => ['sechenie-kabelya', 'Посчитайте каждую кухонную линию отдельно: мощность приборов и длину до щитка.'],
    'zamena-provodki-v-chastnom-dome' => ['sechenie-kabelya', 'Длины в доме больше квартирных, поэтому проверьте падение напряжения на своих линиях.'],
    'vodyanoy-teplyy-pol-v-kvartire' => ['vodyanoy-teplyy-pol', 'Прикиньте длину трубы и число контуров для своей площади.'],
    'zamena-radiatorov-otopleniya' => ['sekcii-radiatorov', 'Перед покупкой посчитайте, сколько секций нужно комнате при вашей температуре в системе.'],
    'ukladka-laminata' => ['laminat', 'Сколько пачек взять на вашу комнату с учётом подрезки и способа укладки.'],
    'napolnye-pokrytiya-sravnenie-2026' => ['laminat', 'Если выбрали ламинат, посчитайте пачки и подложку на свою площадь.'],
    'ukladka-plitki-v-vannoy' => ['plitochnyy-kley', 'Расход клея зависит от формата плитки: подставьте свою площадь и размер.'],
    'keramogranit-na-pol-ukladka' => ['plitochnyy-kley', 'Крупный формат берёт больше клея: посчитайте мешки под свою плитку.'],
    'kuhonnyy-fartuk-plitka-skinali' => ['plitochnyy-kley', 'Фартук небольшой, и клей легко взять с лишним: посчитайте по его площади.'],
    'gidroizolyatsiya-vannoy' => ['gidroizolyaciya', 'Подставьте размеры пола и мокрых зон и получите килограммы состава и метры ленты.'],
    'dushevoy-trap-i-uklon-pola' => ['gidroizolyaciya', 'Зона трапа гидроизолируется первой: посчитайте состав на свой санузел.'],
    'remont-vannoy-komnaty-s-nulya-gid' => ['gidroizolyaciya', 'Гидроизоляцию покупают до плитки: посчитайте, сколько состава и ленты нужно.'],
    'gipsokarton-peregorodki-i-potolki' => ['gipsokarton', 'Листы, профиль и крепёж на вашу перегородку или потолок.'],
  ];
}

/** HTML блока или '' — если статьи нет в карте либо калькулятор без источников. */
function domexpert_article_embed_block(string $articleSlug): string
{
  $map = domexpert_article_embeds();
  if (!isset($map[$articleSlug])) { return ''; }
  [$calcSlug, $intro] = $map[$articleSlug];
  $all  = domexpert_all_calculators_meta();
  $calc = $all[$calcSlug] ?? null;
  $path = domexpert_calculator_html_path($calcSlug);
  if (!$calc || empty($calc['sources']) || !is_readable($path)) { return ''; }

  // Берём только форму, результат и скрипт расчёта: текст калькулятора живёт на его странице.
  $html = preg_replace('#<section class="calc-article">.*?</section>#su', '', (string) file_get_contents($path), 1);
  $html = preg_replace('#<form class="calc"#', '<form class="calc" data-placement="article"', $html, 1);

  $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
  $sources = '';
  foreach ($calc['sources'] as $src) {
    $sources .= '<li>' . (!empty($src['url'])
      ? '<a href="' . $e($src['url']) . '" rel="nofollow noopener" target="_blank">' . $e($src['text']) . '</a>'
      : $e($src['text'])) . '</li>';
  }

  return '<section class="article-calc" data-article-calc="' . $e($calcSlug) . '" aria-label="Расчёт по теме статьи">'
    . '<h2 id="raschet">Посчитайте для себя: ' . $e(mb_strtolower(mb_substr($calc['h1'], 0, 1)) . mb_substr($calc['h1'], 1)) . '</h2>'
    . '<p>' . $e($intro) . '</p>'
    . '<script src="' . $e(du_asset('/assets/js/calc.js')) . '"></script>'
    . $html
    . '<details class="article-calc-sources"><summary>Источники расчёта, проверены ' . $e($calc['sources_checked'] ?? '') . '</summary><ul>' . $sources . '</ul></details>'
    . '<p><a href="/calc/' . $e($calcSlug) . '/">Как устроен расчёт: формулы, коэффициенты и пример →</a></p>'
    . '</section>';
}
