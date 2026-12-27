<?php
/**
 * includes/self-promo.php — собственные промо-блоки ДомЭксперт.
 * Подсвечивают СВОИ разделы (калькуляторы, словарь, виджеты, донат, TG) — это и
 * удержание на сайте, и внутренняя перелинковка (do-follow на важные страницы).
 *
 * Ротация по неделям: всю неделю показывается одна цель, со следующей недели — другая
 * (детерминированно по номеру ISO-недели, дружелюбно к кэшу). Текущая страница из
 * показа исключается (не рекламируем страницу на ней же).
 *
 * Отличие от прежний partner-ads.php (убран 27.12.2026): тот вёл на ДРУГИЕ сайты сети (nofollow, увод трафика),
 * а этот — на НАШИ страницы (do-follow, удержание).
 */

require_once __DIR__ . '/load-seo.php';

if (!function_exists('domexpert_self_promo_targets')) {
  /** Цели промо в порядке ротации. Правьте здесь. */
  function domexpert_self_promo_targets(): array {
    return [
      ['icon' => '🧮', 'title' => 'Планировщик ремонта',
       'desc' => 'Нарисуйте план квартиры — получите площади, материалы и смету по этапам.',
       'cta'  => 'Открыть планировщик', 'url' => '/calc/planirovshchik-remonta/'],
      ['icon' => '💰', 'title' => 'Смета на ремонт',
       'desc' => 'Прикиньте стоимость ремонта по комнатам и этапам работ за пару минут.',
       'cta'  => 'Посчитать смету', 'url' => '/calc/smeta-remonta/'],
      ['icon' => '📖', 'title' => 'Словарь терминов',
       'desc' => 'Стяжка, УЗО, керамогранит и другие слова ремонта — простыми словами.',
       'cta'  => 'Открыть словарь', 'url' => '/slovar/'],
      ['icon' => '🧩', 'title' => 'Калькуляторы для сайта',
       'desc' => 'Встройте наши калькуляторы к себе на сайт — бесплатно, одним кодом.',
       'cta'  => 'Посмотреть виджеты', 'url' => '/vidzhety/'],
      ['icon' => '✈️', 'title' => 'Телеграм-канал',
       'desc' => 'Новые разборы, расчёты и лайфхаки по ремонту — коротко, в Telegram.',
       'cta'  => 'Подписаться', 'url' => 'https://t.me/prodom_expert', 'ext' => true],
      ['icon' => '☕', 'title' => 'Поддержать проект',
       'desc' => 'ДомЭксперт держится на энтузиазме. Если материалы помогли — спасибо.',
       'cta'  => 'Поддержать', 'url' => '/podderzhat.php'],
    ];
  }
}

if (!function_exists('domexpert_self_promo_pin')) {
  /**
   * РУЧНОЙ PIN: переопределяет недельную ротацию на одну выбранную страницу —
   * точечное внутреннее do-follow усиление near-ranking (страница на поз. ~8–20,
   * которой не хватает веса). Пин показывается во всём промо-блоке на ВСЕХ
   * страницах, кроме самой пин-страницы.
   *
   * Чтобы ЗАКРЕПИТЬ: верни массив ['icon','title','desc','cta','url'] (url — путь
   * на сайте, с ведущим «/»). Чтобы СНЯТЬ пин: верни null (обычная ротация).
   * Правь только эту функцию.
   */
  function domexpert_self_promo_pin(): ?array {
    // ПИН активен (с 27.10): посудомойка на поз. 8.6 — on-page докручен, не хватает веса.
    // Снять пин — вернуть null (ниже закомментировано).
    return [
      'icon' => '🍽️', 'title' => 'Подключение посудомойки',
      'desc' => 'Кран с аквастопом, антисифонная петля и линия 16 А с УЗО — как подключить без протечек.',
      'cta'  => 'Читать инструкцию', 'url' => '/article/podklyuchenie-posudomoechnoy-mashiny/',
    ];
    // return null; // ← обычная недельная ротация
  }
}

if (!function_exists('domexpert_self_promo_pick')) {
  /** Пин (если задан) переопределяет ротацию; иначе — цель недели по ISO-неделе. */
  function domexpert_self_promo_pick(string $currentPath = ''): array {
    $cur = rtrim($currentPath, '/');
    // Ручной пин имеет приоритет (кроме самой пин-страницы).
    $pin = domexpert_self_promo_pin();
    if (is_array($pin) && !empty($pin['url']) && rtrim($pin['url'], '/') !== $cur) {
      return $pin;
    }
    $t = domexpert_self_promo_targets();
    $n = count($t);
    if ($n === 0) { return []; }
    $idx = ((int) date('W')) % $n;
    for ($i = 0; $i < $n; $i++) {
      $cand = $t[($idx + $i) % $n];
      if ($cur === '' || rtrim($cand['url'], '/') !== $cur) {
        return $cand;
      }
    }
    return $t[$idx];
  }
}

if (!function_exists('domexpert_self_promo_block')) {
  /**
   * Рендер промо-блока.
   * @param string $currentPath путь текущей страницы (для исключения самопромо)
   * @param bool   $sticky      липнуть при прокрутке (для сайдбара на десктопе)
   */
  function domexpert_self_promo_block(string $currentPath = '', bool $sticky = true): string {
    $p = domexpert_self_promo_pick($currentPath);
    if (empty($p)) { return ''; }
    $ext  = !empty($p['ext']);
    $rel  = $ext ? ' target="_blank" rel="noopener"' : '';
    $cls  = 'selfpromo' . ($sticky ? ' selfpromo--sticky' : '');
    $url  = htmlspecialchars($p['url'],   ENT_QUOTES, 'UTF-8');
    $icon = htmlspecialchars($p['icon'],  ENT_QUOTES, 'UTF-8');
    $ttl  = htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars($p['desc'],  ENT_QUOTES, 'UTF-8');
    $cta  = htmlspecialchars($p['cta'],   ENT_QUOTES, 'UTF-8');
    return <<<HTML
<aside class="{$cls}" aria-label="Рекомендуем на ДомЭксперт">
  <span class="selfpromo-badge">Рекомендуем</span>
  <span class="selfpromo-icon" aria-hidden="true">{$icon}</span>
  <span class="selfpromo-title">{$ttl}</span>
  <span class="selfpromo-desc">{$desc}</span>
  <a class="selfpromo-cta" href="{$url}"{$rel} data-track="selfpromo_click" data-net="{$url}">{$cta} →</a>
</aside>
HTML;
  }
}
