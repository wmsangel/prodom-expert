<?php
/**
 * calc.php — Страница калькулятора
 * GET параметр: ?slug=smeta-remonta   (ЧПУ: /calc/smeta-remonta/)
 *
 * Мета берётся из includes/all-calculators-meta.php, разметка формы —
 * из calculators/<slug>.html. Логика счёта живёт в самом файле разметки,
 * общий каркас (сбор полей, пересчёт, форматирование) — в assets/js/calc.js.
 */

require_once __DIR__ . '/includes/load-seo.php';
require_once __DIR__ . '/includes/all-calculators-meta.php';
require_once __DIR__ . '/includes/all-articles-meta.php';
require_once __DIR__ . '/includes/affiliate.php';

$rawSlug = isset($_GET['slug']) ? $_GET['slug'] : '';
$slug    = preg_replace('/[^a-z0-9\-]/', '', strtolower($rawSlug));

$allCalcs = domexpert_all_calculators_meta();
$groups   = domexpert_calculator_groups();

if ($slug === '' || !isset($allCalcs[$slug])) {
  // Неизвестный калькулятор — честный 404, а не пустая страница с кодом 200.
  http_response_code(404);
  $robotsMeta = 'noindex, follow';
  $calc = [
    'group' => 'smeta',
    'title' => 'Калькулятор не найден',
    'h1'    => 'Калькулятор не найден',
    'desc'  => 'Такого калькулятора на сайте нет. Посмотрите весь раздел расчётов.',
    'lead'  => '',
    'level' => '',
    'related' => [],
  ];
  $calcFile = null;
} else {
  $calc     = $allCalcs[$slug];
  $calcPath = domexpert_calculator_html_path($slug);
  $calcFile = is_readable($calcPath) ? $calcPath : null;
  if ($calcFile === null) {
    http_response_code(404);
    $robotsMeta = 'noindex, follow';
  }
}

$group      = $groups[$calc['group']] ?? ['label' => 'Калькуляторы', 'icon' => '🧮'];
$allArticles = domexpert_all_articles_meta();

// Статьи по теме калькулятора
$relatedArticles = [];
foreach ($calc['related'] as $relSlug) {
  if (isset($allArticles[$relSlug])) {
    $relatedArticles[$relSlug] = $allArticles[$relSlug];
  }
}
// Соседние калькуляторы той же группы
$siblings = array_filter(
  domexpert_calculators_by_group($calc['group']),
  static fn(string $s): bool => $s !== $slug,
  ARRAY_FILTER_USE_KEY
);

// === SEO ===
$siteName  = 'ДомЭксперт';
$pageTitle = du_page_title($calc['title']);
$pageDesc  = $calc['desc'];
$pageUrl   = $slug !== '' && isset($allCalcs[$slug])
  ? du_calculator_url($slug)
  : SITE_CANONICAL . '/calculators/';
$ogTitle   = $pageTitle;
$ogDesc    = $pageDesc;
if (!empty($calc['og'])) {
  $ogImage = SITE_CANONICAL . $calc['og'];
  [$ogImageWidth, $ogImageHeight] = $calc['og_size'];
}

// header.php умеет $articleJsonLd, $breadcrumbJsonLd, $listingJsonLd, $faqJsonLd —
// калькулятор отдаём как WebApplication через $articleJsonLd.
$articleJsonLd = json_encode([
  '@context'            => 'https://schema.org',
  '@type'               => 'WebApplication',
  'name'                => $calc['h1'],
  'description'         => $calc['desc'],
  'url'                 => $pageUrl,
  'applicationCategory' => 'UtilitiesApplication',
  'operatingSystem'     => 'Any',
  'browserRequirements' => 'Требуется JavaScript',
  'isAccessibleForFree' => true,
  'inLanguage'          => 'ru-RU',
  'publisher'           => ['@type' => 'Organization', 'name' => $siteName, '@id' => domexpert_org_id()],
  'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'RUB'],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

// Калькулятор может попросить свои стиль и скрипт полями assetsCss/assetsJs —
// так делает планировщик, у которого разметки и логики слишком много для общих
// файлов. Оба подключаются с меткой версии (du_asset), иначе обновление не
// доедет до тех, у кого старая копия лежит в кэше на год вперёд.
$extraCss = $calc['assetsCss'] ?? [];
$extraJs  = $calc['assetsJs'] ?? [];

$breadcrumbJsonLd = json_encode([
  '@context'        => 'https://schema.org',
  '@type'           => 'BreadcrumbList',
  'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная',       'item' => SITE_CANONICAL . '/'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Калькуляторы',  'item' => SITE_CANONICAL . '/calculators/'],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $calc['h1'],     'item' => $pageUrl],
  ],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

// Разметку формы читаем один раз: из неё же берём блок «Частые вопросы» для
// FAQPage-схемы (у калькуляторов он есть в .calc-article, но раньше не размечался).
$calcHtml = $calcFile ? (string) file_get_contents($calcFile) : '';
$calcFaq  = $calcHtml !== '' ? domexpert_extract_faq($calcHtml) : [];
if (!empty($calcFaq)) {
  $faqJsonLd = json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'inLanguage' => 'ru-RU',
    'mainEntity' => array_map(static function (array $qa): array {
      return [
        '@type'          => 'Question',
        'name'           => $qa['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa['a']],
      ];
    }, $calcFaq),
  ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

include __DIR__ . '/includes/header.php';
?>

<nav class="breadcrumbs" aria-label="Навигационная цепочка">
  <div class="container">
    <ol itemscope itemtype="https://schema.org/BreadcrumbList">
      <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
        <a href="/" itemprop="item"><span itemprop="name">Главная</span></a>
        <meta itemprop="position" content="1">
      </li>
      <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
        <a href="/calculators/" itemprop="item"><span itemprop="name">Калькуляторы</span></a>
        <meta itemprop="position" content="2">
      </li>
      <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
        <span itemprop="name"><?= htmlspecialchars($calc['h1'], ENT_QUOTES, 'UTF-8') ?></span>
        <meta itemprop="position" content="3">
      </li>
    </ol>
  </div>
</nav>

<main id="main-content">
  <div class="container">
    <div class="content-wrapper">
      <div class="main-content">

        <header class="article-header">
          <span class="article-category-badge"><?= $group['icon'] ?> <?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></span>
          <h1 class="article-title"><?= htmlspecialchars($calc['h1'], ENT_QUOTES, 'UTF-8') ?></h1>
          <?php if ($calc['lead'] !== ''): ?>
            <p class="calc-lead"><?= htmlspecialchars($calc['lead'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
          <?php if (!empty($calc['lead_links'])): ?>
            <p class="calc-lead-links"><strong>Смотрите также:</strong>
              <?php foreach ($calc['lead_links'] as $k => $l): ?><?= $k ? ' · ' : ' ' ?><a href="<?= htmlspecialchars($l['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($l['text'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
            </p>
          <?php endif; ?>
          <?php if ($calc['level'] !== ''): ?>
            <p class="article-meta"><span>🧮 <?= empty($calc['check']) ? 'Калькулятор' : 'Проверка' ?> · <?= htmlspecialchars($calc['level'], ENT_QUOTES, 'UTF-8') ?> · <?= empty($calc['check']) ? 'считает' : 'работает' ?> в браузере, ничего не отправляется</span></p>
          <?php endif; ?>
        </header>

        <?php if ($calcFile): ?>
          <!-- Каркас подключается ДО разметки калькулятора и без defer: внутри
               фрагмента стоит инлайн-вызов DomCalc.register(), который выполняется
               прямо при разборе страницы. С defer каркас грузился уже после него,
               и регистрация падала с «DomCalc is not defined» — расчёт не запускался. -->
          <script src="<?= htmlspecialchars(du_asset('/assets/js/calc.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
          <?= $calcHtml ?>
          <?php foreach ($extraJs as $jsSrc): ?>
            <script src="<?= htmlspecialchars(du_asset($jsSrc), ENT_QUOTES, 'UTF-8') ?>" defer></script>
          <?php endforeach; ?>

          <!-- Партнёрский блок «Где купить» (пусто, пока в реестре нет офферов) -->
          <?php if (empty($calc['check'])): ?>
          <?= domexpert_affiliate_block([$slug, $calc['group'] ?? ''], 2) ?>

          <!-- Финансовый блок (Leads.su): кешбэк-карты на сметных калькуляторах.
               Скрыт до проверки страны — показывается только RU-читателям. -->
          <?= domexpert_finance_block([$slug, $calc['group'] ?? '']) ?>
          <?= domexpert_foreign_block([$slug, $calc['group'] ?? '']) ?>
          <?php endif; ?>
        <?php else: ?>
          <div class="empty-state">
            <div class="icon">🧮</div>
            <h3>Калькулятор не найден</h3>
            <p>Возможно, адрес изменился. Откройте раздел расчётов и выберите нужный.</p>
            <br>
            <a href="/calculators/" class="btn btn-primary" style="display:inline-flex;">Все калькуляторы</a>
          </div>
        <?php endif; ?>

        <?php if ($calcFile): ?>
        <?php if (!empty($calc['sources'])): ?>
        <section class="calc-sources" aria-label="Источники и нормативы">
          <h2 class="section-title">Источники и нормативы</h2>
          <ul>
            <?php foreach ($calc['sources'] as $src): ?>
            <li><?= htmlspecialchars($src['text'], ENT_QUOTES, 'UTF-8') ?><?php if (!empty($src['url'])): ?> — <a href="<?= htmlspecialchars($src['url'], ENT_QUOTES, 'UTF-8') ?>" rel="noopener" target="_blank">документ</a><?php endif; ?></li>
            <?php endforeach; ?>
          </ul>
          <p class="calc-sources-date">Источники проверены <?= htmlspecialchars($calc['sources_checked'] ?? '10 декабря 2026 года', ENT_QUOTES, 'UTF-8') ?>.</p>
        </section>
        <?php endif; ?>
        <?php if (empty($calc['check'])): ?>
        <section class="calc-disclaimer" aria-label="Как пользоваться расчётом">
          <h2 class="section-title">Насколько точен этот расчёт</h2>
          <p>
            Калькулятор даёт <strong>ориентир для планирования</strong>, а не готовую смету или проект.
            Формула и коэффициенты описаны выше — вы можете проверить логику и пересчитать вручную.
            Если в расчёте есть цены, это подставленные по умолчанию ориентиры, а не прайс магазина:
            укажите свои. Нормы расхода зависят от конкретного материала и состояния основания.
          </p>
          <p>
            Всё считается прямо в браузере: введённые значения никуда не отправляются и нигде
            не сохраняются. Работы, связанные с газовым оборудованием, несущими конструкциями
            и подключением к электросетям, выполняются только специалистами с допуском —
            расчёт помогает поставить задачу, но не заменяет проект.
            Заметили ошибку в цифрах? Напишите на <a href="mailto:info@prodom-expert.com">info@prodom-expert.com</a>.
          </p>
        </section>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($calcFile):
          $embedSnippet = du_embed_snippet($slug, $calc['h1']);
        ?>
        <section class="calc-embed-cta" aria-label="Встроить калькулятор на свой сайт">
          <h2 class="section-title">🧩 Встроить калькулятор на свой сайт</h2>
          <p>Бесплатно и с активной ссылкой на источник. Вставьте код на свою страницу, в статью или на форум — калькулятор будет считать прямо у вас, а высота подстроится автоматически.</p>
          <textarea class="embed-code" readonly rows="6" spellcheck="false" onclick="this.select()"><?= htmlspecialchars($embedSnippet, ENT_QUOTES, 'UTF-8') ?></textarea>
          <button type="button" class="btn btn-primary" data-embed-copy>Скопировать код</button>
          <p class="calc-links-note" style="margin-top:12px;"><a href="/vidzhety/">Все калькуляторы-виджеты для сайта →</a></p>
        </section>
        <script>
        (function () {
          var btn = document.querySelector('[data-embed-copy]');
          var ta  = document.querySelector('.embed-code');
          if (!btn || !ta) return;
          btn.addEventListener('click', function () {
            ta.focus(); ta.select();
            var ok = false;
            try {
              if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(ta.value); ok = true; }
              else { ok = document.execCommand('copy'); }
            } catch (e) {}
            var old = btn.textContent;
            btn.textContent = ok ? 'Скопировано ✓' : 'Выделено — нажмите Ctrl+C';
            setTimeout(function () { btn.textContent = old; }, 1800);
            if (window.duTrack) window.duTrack('embed_copy', { calc: <?= json_encode($slug) ?> });
          });
        })();
        </script>
        <?php endif; ?>

        <?php if ($relatedArticles): ?>
        <section class="calc-links" aria-label="Статьи по теме">
          <h2 class="section-title">Разобраться подробнее</h2>
          <p class="calc-links-note">Калькулятор даёт цифру, статьи объясняют, откуда она берётся и где ошибаются чаще всего.</p>
          <ul class="calc-link-list">
            <?php foreach ($relatedArticles as $relSlug => $relMeta): ?>
              <li>
                <a href="<?= htmlspecialchars(du_article_path($relSlug), ENT_QUOTES, 'UTF-8') ?>">
                  <strong><?= htmlspecialchars($relMeta['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <span><?= htmlspecialchars($relMeta['desc'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
        <?php endif; ?>

        <?php if ($siblings): ?>
        <section class="calc-links" aria-label="Другие калькуляторы раздела">
          <h2 class="section-title">Ещё в разделе «<?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?>»</h2>
          <ul class="calc-link-list calc-link-list--compact">
            <?php foreach ($siblings as $sibSlug => $sib): ?>
              <li>
                <a href="/calc/<?= htmlspecialchars($sibSlug, ENT_QUOTES, 'UTF-8') ?>/">
                  <strong><?= htmlspecialchars($sib['h1'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <span><?= htmlspecialchars($sib['lead'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="calc-links-note"><a href="/calculators/">Все калькуляторы сайта →</a></p>
        </section>
        <?php endif; ?>

      </div>
      <?php include __DIR__ . '/includes/sidebar.php'; ?>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
