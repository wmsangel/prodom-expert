<?php
/**
 * tg-net.php — вызов Telegram Bot API с диагностикой и безопасным повтором.
 *
 * Зачем. launchd запускает скрипт сразу после пробуждения Mac, пока сеть не поднялась;
 * раньше любой сбой превращался в «bad response» без причины. Теперь в лог идёт время,
 * номер и текст ошибки curl, HTTP-код и начало тела ответа (токен вырезается).
 *
 * Повтор только там, где ТОЧНО известно, что запрос до Telegram не дошёл: DNS не
 * разрешился, соединение не установилось. Таймаут ответа, обрыв после отправки,
 * 5xx и любые другие ответы НЕ повторяются: пост мог уйти, повтор дал бы дубль.
 * Паузы между повторами 10..120 с, всего около 5 минут. Пропущенные посты пачкой
 * не публикуются: повторяется только текущий запрос.
 *
 * Неясный исход (таймаут ответа и т.п.) разбирает tg_net_send: смотрит публичную ленту
 * t.me/s/<канал>. Пост там есть — считаем отправленным; ленту прочитали дважды и поста
 * нет — один повтор; ленту прочитать не удалось — не повторяем.
 */

/** Коды curl «запрос не отправлен»: 5/6 — не разрешился прокси/хост, 7 — нет соединения. */
const TG_NET_NOT_SENT_ERRNO = [5, 6, 7];

function tg_net_redact(string $text, string $token = ''): string {
    if ($token !== '') { $text = str_replace($token, '<token>', $text); }
    return (string) preg_replace('/bot\d{6,}:[A-Za-z0-9_-]{20,}/', 'bot<token>', $text);
}

/** Транспорт по умолчанию. Возвращает body, errno, error, http, connect (сек до установки соединения). */
function tg_net_transport(string $url, array $params): array {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $params,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 15,
        ]);
        $body = curl_exec($ch);
        $r = [
            'body' => $body === false ? '' : (string) $body,
            'errno' => curl_errno($ch), 'error' => curl_error($ch),
            'http' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'connect' => (float) curl_getinfo($ch, CURLINFO_CONNECT_TIME),
        ];
        curl_close($ch);
        return $r;
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'timeout' => 60, 'ignore_errors' => true,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($params),
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    $http = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) { $http = (int) $m[1]; }
    return ['body' => $body === false ? '' : $body, 'errno' => $body === false ? -1 : 0,
            'error' => $body === false ? 'file_get_contents failed' : '', 'http' => $http, 'connect' => 0.0];
}

/** Запрос точно не дошёл до сервера. */
function tg_net_not_sent(array $r): bool {
    if (in_array($r['errno'], TG_NET_NOT_SENT_ERRNO, true)) { return true; }
    // таймаут до установки соединения (connect == 0): тело не уходило
    return $r['errno'] === 28 && $r['connect'] <= 0.0;
}

/**
 * Вызов метода Bot API. Возвращает массив ответа Telegram; при сетевом сбое —
 * ['ok'=>false,'description'=>…,'net'=>true,'sent_unknown'=>bool].
 * $transport и $sleep подменяются в тестах.
 */
function tg_net_call(string $token, string $method, array $params, ?callable $transport = null,
                     ?callable $sleep = null, array $delays = [10, 20, 40, 60, 90, 120]): array {
    $transport = $transport ?? 'tg_net_transport';
    $sleep = $sleep ?? static function (int $s): void { sleep($s); };
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    for ($attempt = 0; ; $attempt++) {
        $r = $transport($url, $params);
        $when = date('Y-m-d H:i:s');
        if ($r['errno'] !== 0) {
            $notSent = tg_net_not_sent($r);
            $info = tg_net_redact("curl errno={$r['errno']} «{$r['error']}» http={$r['http']} connect={$r['connect']}s", $token);
            if ($notSent && $attempt < count($delays)) {
                $w = $delays[$attempt];
                echo "[tg-net {$when}] {$method}: запрос не дошёл ({$info}); повтор " . ($attempt + 1) . '/' . count($delays) . " через {$w} с\n";
                $sleep($w);
                continue;
            }
            $why = $notSent ? 'попытки исчерпаны' : 'неясно, дошёл ли запрос, повтор не делаем (был бы дубль)';
            echo "[tg-net {$when}] {$method}: сбой ({$info}); {$why}\n";
            return ['ok' => false, 'description' => "сеть: {$info}; {$why}", 'net' => true, 'sent_unknown' => !$notSent];
        }
        $j = json_decode($r['body'], true);
        if (is_array($j)) {
            if (empty($j['ok'])) {
                echo "[tg-net {$when}] {$method}: ответ Telegram ok=false http={$r['http']} " . tg_net_redact((string) ($j['description'] ?? ''), $token) . "\n";
            }
            return $j;
        }
        $snippet = tg_net_redact(mb_substr(trim(preg_replace('/\s+/', ' ', $r['body'])), 0, 300), $token);
        $msg = "ответ не JSON, http={$r['http']}, тело: «{$snippet}»";
        echo "[tg-net {$when}] {$method}: {$msg}\n";
        // 5xx/неJSON не повторяем: запрос мог быть принят
        return ['ok' => false, 'description' => "bad response ({$msg})", 'net' => true, 'sent_unknown' => true];
    }
}

/** Текст без тегов, сущностей и пробелов — для сравнения с лентой. */
function tg_net_plain(string $html): string {
    return (string) preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/** Публичная лента канала; '' если не прочиталась. */
function tg_net_feed_fetch(string $url): string {
    $ctx = stream_context_create(['http' => ['timeout' => 25, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
    return (string) @file_get_contents($url, false, $ctx);
}

/**
 * Есть ли в ленте пост не старше $since с $needle (кусок ссылки или текста).
 * null — ленту прочитать или разобрать не удалось.
 */
function tg_net_feed_has(string $html, string $needle, int $since): ?bool {
    $seen = false;
    $plainNeedle = tg_net_plain($needle);
    foreach (array_slice(explode('data-post="', $html), 1) as $block) {
        if (!preg_match('/<time[^>]*datetime="([^"]+)"/', $block, $m)) { continue; }
        $seen = true;
        if (strtotime($m[1]) < $since) { continue; }
        if (str_contains($block, $needle)) { return true; }
        // атрибуты первого тега (до «>») не текст поста
        $text = substr($block, (int) strpos($block, '>') + 1);
        if ($plainNeedle !== '' && str_contains(tg_net_plain($text), $plainNeedle)) { return true; }
    }
    return $seen ? false : null;
}

/** Отправка с проверкой по ленте после неясного исхода. Только для каналов вида @name. */
function tg_net_send(string $token, string $method, array $params, string $needle, ?callable $transport = null,
                     ?callable $sleep = null, ?callable $feed = null): array {
    $sleep = $sleep ?? static function (int $s): void { sleep($s); };
    $feed = $feed ?? 'tg_net_feed_fetch';
    $since = time() - 120;
    $channel = (string) ($params['chat_id'] ?? '');
    $url = 'https://t.me/s/' . ltrim($channel, '@');
    $res = tg_net_call($token, $method, $params, $transport, $sleep);
    if (empty($res['sent_unknown']) || $needle === '' || ($channel[0] ?? '') !== '@') { return $res; }

    for ($retried = false; ; $retried = true) {
        for ($check = 1; $check <= 2; $check++) {
            $sleep(60);
            $has = tg_net_feed_has($feed($url), $needle, $since);
            if ($has === true) {
                echo "[tg-net] {$method}: пост найден в ленте канала — считаем отправленным\n";
                return ['ok' => true, 'confirmed_by_feed' => true];
            }
            if ($has === null) {
                echo "[tg-net] {$method}: ленту канала прочитать не удалось — не повторяем\n";
                return $res;
            }
        }
        if ($retried) { return $res; }
        echo "[tg-net] {$method}: в ленте поста нет — повторяем один раз\n";
        $res = tg_net_call($token, $method, $params, $transport, $sleep);
        if (empty($res['sent_unknown'])) { return $res; }
    }
}
