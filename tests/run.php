<?php
// php tests/run.php — renders every page in a child PHP process, no network.
declare(strict_types=1);

$fail = 0;
function check(bool $ok, string $msg): void { global $fail; echo ($ok ? "ok   " : "FAIL ") . $msg . "\n"; if (!$ok) $fail++; }

/** Render a path; returns [status, html]. */
function render(string $path, bool $in = true, array $post = []): array {
    $cfg = require __DIR__ . '/../app/config.php';
    $cookie = $in ? hash_hmac('sha256', 'axmadoff-gate', $cfg['gate_pin']) : '';
    $code = '$_SERVER["REQUEST_URI"]=' . var_export($path, true) . '; $_COOKIE["ax_gate"]=' . var_export($cookie, true)
        . ($post ? '; $_SERVER["REQUEST_METHOD"]="POST"; $_SERVER["REMOTE_ADDR"]="203.0.113.9"; $_POST=' . var_export($post, true) : '') . '; ob_start(); require ' . var_export(__DIR__ . '/../index.php', true)
        . '; $o=ob_get_clean(); echo http_response_code() ?: 200, "\n", $o;';
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
    [$status, $html] = explode("\n", $out, 2) + [1 => ''];
    return [(int) $status, $html];
}

foreach (['/' => 'uz', '/ru/' => 'ru', '/ishlar/kurstoday/' => 'uz', '/ru/ishlar/kurstoday/' => 'ru', '/ishlar/arzonbek/' => 'uz', '/ru/ishlar/arzonbek/' => 'ru', '/about/' => 'uz', '/ru/about/' => 'ru', '/privacy/' => 'uz', '/ru/privacy/' => 'ru'] as $p => $lang) {
    [$st, $html] = render($p);
    check($st === 200, "$p: 200");
    check(str_contains($html, "<html lang=\"$lang\" class=\"no-js\">"), "$p: lang $lang");
    check(!preg_match('~(Warning|Notice|Fatal|Deprecated)~', $html), "$p: no PHP errors");
    check(str_contains($html, '<link rel="canonical" href="https://3kunda.uz' . $p . '">'), "$p: canonical");
    check(substr_count($html, 'hreflang=') >= 3, "$p: hreflang");
    preg_match('~<title>(.*?)</title>~', $html, $m);
    check(isset($m[1]) && mb_strlen(html_entity_decode($m[1])) <= 60, "$p: title <= 60 (" . mb_strlen(html_entity_decode($m[1] ?? '')) . ')');
}

[$st, $html] = render('/');
check(str_contains($html, "599\u{A0}000"), 'home: price shown');
preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $ld);
$j = json_decode($ld[1] ?? '', true);
check(($j['@graph'][1]['makesOffer']['price'] ?? '') === '599000', 'home: JSON-LD offer');

foreach (['/nope/', '/ru/nope/', '/about/x/', '/app/', '/ru/ru/', '/ishlar/', '/ishlar/x/'] as $p) check(render($p)[0] === 404, "$p: 404");
check(str_contains(render('/ru/nope/')[1], 'Страница не найдена'), '404 in Russian under /ru/');

$sm = render('/sitemap.xml')[1];
check(substr_count($sm, '<loc>') === 10 && simplexml_load_string($sm) !== false, 'sitemap: 10 valid URLs');

[$st, $html] = render('/', false);
check(str_contains($html, 'name="pin"') && str_contains($html, 'noindex') && !str_contains($html, 'class="work'), 'gate: PIN form instead of the site');
check(str_contains(render('/ru/', false)[1], 'Введите PIN-код'), 'gate: Russian under /ru/');
check(str_contains(render('/', false, ['pin' => '0000'])[1], 'is-err'), 'gate: wrong PIN shows error');
@unlink(__DIR__ . '/../storage/gate/' . hash('sha256', '203.0.113.9') . '.json');

check(!preg_match('~sherzod|Sherzod|Шерзод~u', render('/')[1] . render('/ru/')[1] . render('/about/')[1] . render('/ru/about/')[1]), 'no personal name on pages');
$home = render('/')[1];
check(!str_contains($home, 'class="lf lf--') && substr_count($home, '<form') === 1 && str_contains($home, 'js-quiz'), 'home: only the brief form');
check(strpos($home, 'class="hx"') < strpos($home, ' id="yil"') && strpos($home, ' id="savollar"') < strpos($home, '<form'), 'home: story first, form last');
check(substr_count($home, '<details class="fq"') === 8, 'home: 8 FAQ items');
check(substr_count($home, '<article class="work"') === 5 && substr_count($home, 'class="od"') === 6, 'home: five works, six price digits');
preg_match_all('~class="js-wt" data-i="(\d)"~', $home, $m);
check($m[1] === ['0', '1', '2', '3', '4', '5'] && strpos($home, '@arzonbek_uzbot') > strpos($home, 'KursToday informer'), 'home: works grouped by site, a tab for each');
check(substr_count($home, '-uz.webp') >= 9 && substr_count($home, '<li') >= 6 && substr_count($home, 'sv__r') === 5, 'home: six steps with pictures, five services');
$all = $home . render('/ru/')[1];
foreach (['kurstoday', 'arzonbek'] as $c) { $all .= $s = render("/ru/ishlar/$c/")[1]; check(substr_count($s, 'data-y=') >= 3 && str_contains($s, 'BreadcrumbList') && substr_count($s, '<h1') === 1, "story $c: walk, one h1, JSON-LD"); }
preg_match_all('#/assets/[\w./-]+#', $all, $m);
$lost = array_filter(array_unique($m[0]), fn($f) => !is_file(__DIR__ . '/..' . $f));
check(!$lost, 'every asset on the pages exists ' . implode(' ', $lost));
check(!preg_match('~\{(price|days|years|host)\}~', $home . render('/ru/')[1] . render('/about/')[1]), 'no unfilled placeholders');
check(!preg_match('~kalit~iu', $home . render('/about/')[1]), 'uz: no "kalit"');
check(($j['@graph'][2]['@type'] ?? '') === 'FAQPage', 'home: FAQ JSON-LD');

foreach (['favicon.ico', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png'] as $f) check(is_file(__DIR__ . "/../$f"), "icon file: $f");
// the card tilt must be real code, not the tail of a comment
check(!preg_match('~//[^\n]*setProperty~', file_get_contents(__DIR__ . '/../assets/app.js')), 'app.js: no code swallowed by a comment');

// Lead validation (no network: telegram.json is absent in tests).
require_once __DIR__ . '/../app/Lead.php';
$tmp = sys_get_temp_dir() . '/axlead-' . getmypid();
$L = new Lead($tmp);
check(Lead::phone('+998 90 123-45-67') === '+998901234567' && Lead::phone('901234567') === '+998901234567' && Lead::phone('12345') === null, 'lead: phone normalised');
check(Lead::phone('77 123 45 67') === '+998771234567' && Lead::phone('55 123 45 67') === '+998551234567' && Lead::phone('90 123 45 6') === null, 'lead: any code, exactly 9 digits');
$ok = ['csrf' => $L->token(), 'type' => 'quick', 'phone' => '+998 90 123 45 67', 'lang' => 'uz', 'website' => ''];
check($L->validate($ok)[1] === null, 'lead: valid quick');
check($L->validate(['csrf' => 'x'] + $ok)[1] === 'csrf', 'lead: bad csrf');
check($L->validate(['website' => 'http://spam'] + $ok)[1] === 'spam', 'lead: honeypot');
check($L->validate(['name' => '<script>'] + $ok)[1] === 'name', 'lead: name whitelist');
check($L->validate(['type' => 'brief'] + $ok)[1] === 'brief', 'lead: brief needs answers');
$br = ['type' => 'brief', 'biz' => 'shop', 'when' => 'now', 'has' => 'social', 'need' => ['site', 'evil'], 'note' => "Gul\ndo‘koni"] + $ok;
check(($L->validate($br)[0]['need'] ?? null) === ['site'] && $L->validate($br)[0]['note'] === 'Gul do‘koni', 'lead: brief needs filtered, note cleaned');
check($L->validate(['has' => 'x'] + $br)[1] === 'brief' && $L->validate(['note' => str_repeat('a', 501)] + $br)[1] === 'brief', 'lead: brief has/note checked');
for ($i = 0; $i < 5; $i++) $L->allow('198.51.100.1');
check(!$L->allow('198.51.100.1'), 'lead: rate limit');
exec('rm -rf ' . escapeshellarg($tmp));


// /api-doc/: own PIN 1515, data file stays out of git
function apiRender(string $path, ?string $cookie, array $post = []): array {
    $code = '$_SERVER["REQUEST_URI"]=' . var_export($path, true) . '; $_SERVER["REMOTE_ADDR"]="203.0.113.10";' . ($cookie ? '$_COOKIE["ax_api"]=' . var_export($cookie, true) . ';' : '')
        . ($post ? '$_SERVER["REQUEST_METHOD"]="POST"; $_POST=' . var_export($post, true) . ';' : '') . 'ob_start(); register_shutdown_function(function () { $o=ob_get_clean(); echo http_response_code() ?: 200, "\n", $o; }); require ' . var_export(__DIR__ . '/../index.php', true) . ';';
    [$st, $body] = explode("\n", (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1'), 2) + [1 => ''];
    return [(int) $st, $body];
}
$cfg = require __DIR__ . '/../app/config.php';
$apiCk = hash_hmac('sha256', 'axmadoff-apidoc', $cfg['apidoc_pin']);
check(str_contains(apiRender('/api-doc/', null)[1], 'name="pin"'), 'api-doc: PIN form without cookie');
check(apiRender('/api-doc/spec.json', null)[0] === 403, 'api-doc: data closed without cookie');
check(str_contains(apiRender('/api-doc/', null, ['pin' => '1212'])[1], 'is-err'), 'api-doc: site PIN does not open it');
check(str_contains(apiRender('/api-doc/', $apiCk)[1], 'apidoc.js') && !str_contains(apiRender('/api-doc/', $apiCk)[1], 'name="pin"'), 'api-doc: viewer with cookie');
check(hash('sha256', '1515') === $cfg['apidoc_pin'], 'api-doc: PIN 1515');
check(trim((string) shell_exec('git -C ' . escapeshellarg(__DIR__ . '/..') . ' ls-files storage/apidoc')) === '', 'api-doc: spec not tracked in git');
@unlink(__DIR__ . '/../storage/gate/api-' . hash('sha256', '203.0.113.10') . '.json');
check(apiRender('/api-doc/upload', null)[0] === 403, 'api-doc: upload closed without cookie');

exit($fail ? 1 : 0);
