<?php
/** Имитация сбоев: php scripts/tg-net-test.php. Ни одного реального запроса; код возврата 0 = всё как задумано. */
require __DIR__ . '/tg-net.php';
$token = '123456789:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
$fail = 0;
function check(string $name, bool $cond): void { global $fail; echo ($cond ? 'ok   ' : 'FAIL ') . $name . "\n"; if (!$cond) { $fail++; } }
function seq(array $steps, int &$calls): callable {
    return function (string $url, array $p) use (&$steps, &$calls) { $calls++; return array_shift($steps); };
}
$nosleep = function (int $s) use (&$slept) { $slept[] = $s; };
$dns = ['body' => '', 'errno' => 6, 'error' => "Could not resolve host: api.telegram.org", 'http' => 0, 'connect' => 0.0];
$okr = ['body' => '{"ok":true,"result":{}}', 'errno' => 0, 'error' => '', 'http' => 200, 'connect' => 0.05];

// 1. DNS не поднялся дважды, затем успех: два повтора, один успешный ответ
$calls = 0; $slept = [];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], seq([$dns, $dns, $okr], $calls), $nosleep); $out = ob_get_clean();
echo $out;
check('DNS: итог ok', !empty($r['ok'])); check('DNS: 3 обращения, 2 паузы 10 и 20 с', $calls === 3 && $slept === [10, 20]);
check('DNS: причина в логе (errno=6, Could not resolve)', str_contains($out, 'errno=6') && str_contains($out, 'Could not resolve'));
check('DNS: токена в логе нет', !str_contains($out, $token));

// 2. Таймаут после соединения: повтора нет (запрос мог дойти)
$calls = 0; $slept = [];
$to = ['body' => '', 'errno' => 28, 'error' => 'Operation timed out after 25001 ms', 'http' => 0, 'connect' => 0.12];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], seq([$to, $okr], $calls), $nosleep); $out = ob_get_clean();
echo $out;
check('таймаут после соединения: один запрос, без повтора', $calls === 1 && $slept === [] && empty($r['ok']) && !empty($r['sent_unknown']));

// 3. Таймаут при установке соединения: повтор разрешён
$calls = 0; $slept = [];
$ct = ['body' => '', 'errno' => 28, 'error' => 'Connection timed out', 'http' => 0, 'connect' => 0.0];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], seq([$ct, $okr], $calls), $nosleep); ob_end_clean();
check('таймаут соединения: повтор и успех', $calls === 2 && !empty($r['ok']));

// 4. Ответ не JSON (502 HTML): код и тело в логе, без повтора и без токена
$calls = 0; $slept = [];
$bad = ['body' => "<html>502 Bad Gateway https://api.telegram.org/bot{$token}/x</html>", 'errno' => 0, 'error' => '', 'http' => 502, 'connect' => 0.1];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], seq([$bad, $okr], $calls), $nosleep); $out = ob_get_clean();
echo $out;
check('не JSON: http=502 и тело в логе, без повтора, без токена', $calls === 1 && str_contains($out, 'http=502') && str_contains($out, '502 Bad Gateway') && !str_contains($out, $token));

// 5. Попытки исчерпаны: ровно count(delays)+1 обращений
$calls = 0; $slept = [];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], function ($u, $p) use ($dns, &$calls) { $calls++; return $dns; }, $nosleep, [1, 1]); ob_end_clean();
check('исчерпание: 3 обращения, ошибка сети', $calls === 3 && empty($r['ok']) && !empty($r['net']) && empty($r['sent_unknown']));

// 6. Ошибка Telegram (ok=false) возвращается как есть, не повторяется
$calls = 0;
$tgerr = ['body' => '{"ok":false,"error_code":400,"description":"Bad Request: chat not found"}', 'errno' => 0, 'error' => '', 'http' => 400, 'connect' => 0.1];
ob_start(); $r = tg_net_call($token, 'sendMessage', [], seq([$tgerr], $calls), $nosleep); ob_end_clean();
check('ответ Telegram ok=false: один запрос, описание сохранено', $calls === 1 && ($r['description'] ?? '') === 'Bad Request: chat not found');

// 7. Неясный исход: проверка по публичной ленте
$post = fn (string $body, int $t) => '<div data-post="c/1">' . $body . '<time datetime="' . date('c', $t) . '"></time></div>';
$p = ['chat_id' => '@c'];
$run = function (array $steps, string $html, string $needle = '/article/x/') use ($token, $p, $nosleep, &$calls) {
    $calls = 0;
    ob_start(); $r = tg_net_send($token, 'sendMessage', $p, $needle, seq($steps, $calls), $nosleep, fn ($u) => $html); ob_end_clean();
    return $r;
};
$r = $run([$to], $post('<a href="https://s/article/x/?u=1">x</a>', time()));
check('лента: пост есть — успех без повтора', !empty($r['ok']) && $calls === 1);
$r = $run([$to, $okr], $post('другое', time()));
check('лента: поста нет — один повтор', !empty($r['ok']) && $calls === 2);
$r = $run([$to, $okr], $post('<a href="https://s/article/x/">x</a>', time() - 86400));
check('лента: старый пост с той же ссылкой не считается', $calls === 2);
$r = $run([$to, $okr], '');
check('лента не читается — без повтора', empty($r['ok']) && $calls === 1);
$r = $run([$to, $to], $post('другое', time()));
check('повтор тоже неясен — не больше двух отправок', empty($r['ok']) && $calls === 2);
$r = $run([$to], $post('<i><b>🧮</b></i> Калькулятор в&nbsp;деле:<br/>ещё', time()), '🧮 Калькулятор в деле:');
check('лента: поиск по тексту с эмодзи и тегами', !empty($r['ok']) && $calls === 1);
exit($fail ? 1 : 0);
