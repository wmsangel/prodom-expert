<?php
/**
 * Единый канонический домен для canonical, Open Graph, JSON-LD, RSS и sitemap.
 * При смене основного домена правьте только значение ниже.
 */
if (!defined('SITE_CANONICAL')) {
  // env SITE_CANONICAL позволяет собрать статику под другой домен (prodom-expert.com)
  // без правки файла; на проде переменной нет — остаётся .ru.
  define('SITE_CANONICAL', getenv('SITE_CANONICAL') ?: 'https://prodom-expert.com');
}

/* Google AdSense удалён 21.11.2026 (решение владельца: AdSense отказал в
 * монетизации). Весь код загрузчика/слотов снят; доход сайта — партнёрские
 * блоки (Admitad, Leads.su, Indoleads). Consent Mode для GA4 оставлен. */

/**
 * Профили сайта во внешних сервисах — уходят в sameAs у Organization.
 * Яндекс использует их для связки сайта с соцсетями и подтверждения принадлежности.
 * Впишите реальные адреса (VK, Telegram, Дзен, YouTube). Пустой список ничего не ломает:
 * свойство sameAs просто не попадает в разметку.
 */
if (!defined('DOMEXPERT_SOCIAL_PROFILES')) {
  define('DOMEXPERT_SOCIAL_PROFILES', json_encode([
    'https://t.me/prodom_expert',
    // 'https://vk.com/…',
    // 'https://dzen.ru/…',
  ]));
}

/** Публичный контактный адрес — печатается в разметке Organization. */
if (!defined('DOMEXPERT_CONTACT_EMAIL')) {
  define('DOMEXPERT_CONTACT_EMAIL', 'info@prodom-expert.com');
}

/** Список профилей как массив; пустой, если ничего не задано. */
if (!function_exists('domexpert_social_profiles')) {
  function domexpert_social_profiles(): array {
    $list = json_decode(DOMEXPERT_SOCIAL_PROFILES, true);
    return is_array($list) ? array_values(array_filter($list)) : [];
  }
}

if (!function_exists('du_page_title')) {
  /** Заголовок <title>: бренд в хвосте только если вся строка помещается в ~60 знаков
   *  (длиннее Google всё равно обрезает, а бренд отнимает место у запроса). */
  function du_page_title(string $title): string {
    $full = $title . ' | ДомЭксперт';
    return mb_strlen($full) <= 60 ? $full : $title;
  }
}
