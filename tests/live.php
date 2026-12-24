<?php
// php tests/live.php — opens the main pages of the live site behind the PIN curtain, after a deploy.
$c = require __DIR__ . '/../app/config.php';
$cookie = 'ax_gate=' . hash_hmac('sha256', 'axmadoff-gate', $c['gate_pin']);
$fail = 0;
$get = function (string $p) use ($c, $cookie): array {
    $ch = curl_init($c['url'] . $p);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIE => $cookie]);
    $body = (string) curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body];
};
foreach (['/', '/ru/', '/about/', '/ru/ishlar/arzonbek/', '/sayt-yaratish/', '/ru/sayt-narxi/'] as $p) {
    [$st, $html] = $get($p);
    $ok = $st === 200 && str_contains($html, '<link rel="canonical" href="' . $c['url'] . $p . '">');
    echo $ok ? 'ok   ' : 'FAIL ', "$p $st\n";
    $fail += !$ok;
}
foreach (['/robots.txt' => 'robots.txt', '/assets/style.css?v=' . time() => 'assets/style.css', '/assets/app.js?v=' . time() => 'assets/app.js'] as $p => $f) {
    $ok = $get($p)[1] === file_get_contents(__DIR__ . "/../$f");
    echo $ok ? 'ok   ' : 'FAIL ', "$f is the new version\n";
    $fail += !$ok;
}
foreach (['/nope/' => 404, '/sitemap.xml' => 200, '/storage/secret.key' => 403, '/app/config.php' => 403, '/admin/' => 200, '/storage/crm/leads.json' => 403] as $p => $want) {
    $st = $get($p)[0];
    echo $st === $want ? 'ok   ' : 'FAIL ', "$p $st (want $want)\n";
    $fail += $st !== $want;
}
exit($fail ? 1 : 0);
