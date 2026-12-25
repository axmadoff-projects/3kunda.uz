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

$svc = require __DIR__ . '/../app/services.php';
$svp = [];
foreach (array_keys($svc) as $k) $svp += ["/$k/" => 'uz', "/ru/$k/" => 'ru'];
foreach (['/' => 'uz', '/ru/' => 'ru', '/ishlar/kurstoday/' => 'uz', '/ru/ishlar/kurstoday/' => 'ru', '/ishlar/arzonbek/' => 'uz', '/ru/ishlar/arzonbek/' => 'ru', '/about/' => 'uz', '/ru/about/' => 'ru', '/privacy/' => 'uz', '/ru/privacy/' => 'ru'] + $svp as $p => $lang) {
    [$st, $html] = render($p);
    check($st === 200, "$p: 200");
    check(str_contains($html, "<html lang=\"$lang\"" . ($lang === 'uz' ? ' translate="no"' : '') . " class=\"no-js\" data-theme=\"dark\">"), "$p: lang $lang");
    check(str_contains($html, '<meta name="google" content="notranslate">') === ($lang === 'uz'), "$p: no translation offer on uz only");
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
check(substr_count($sm, '<loc>') === 22 && simplexml_load_string($sm) !== false, 'sitemap: 22 valid URLs');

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
$desc = [];
foreach ($svp as $p => $l) {
    $s = render($p)[1];
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $s, $m);
    $g = json_decode($m[1] ?? '', true)['@graph'] ?? [];
    preg_match('~name="description" content="([^"]*)"~', $s, $m);
    $desc[] = $d = html_entity_decode($m[1] ?? '');
    check(array_column($g, '@type') === ['Service', 'BreadcrumbList', 'FAQPage'] && substr_count($s, '<h1') === 1 && !preg_match('~\{(price|days|years)\}~', $s) && mb_strlen($d) <= 170, "$p: one h1, JSON-LD, filled, description " . mb_strlen($d));
    check($l === 'ru' || !preg_match('~kalit|[а-яё]~iu', strip_tags(explode('</main>', explode('<main', $s)[1])[0])), "$p: clean Uzbek");
    check(str_contains($all, 'href="' . $p . '"'), "$p: linked from home");
    check(isset($g[0]['offers']) === str_contains($p, 'sayt-yaratish'), "$p: Offer only where the price is known");
}
check(count(array_unique($desc)) === count($svp), 'services: descriptions differ');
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

// Admin panel: sources, visit log, leads.
date_default_timezone_set('Asia/Tashkent');
$src = Visits::src('utm_source=instagram&utm_medium=cpc&utm_campaign=kafe&x=1&gclid[]=a', 'https://l.instagram.com/?u=1', '/ru/');
check($src['utm'] === ['utm_source' => 'instagram', 'utm_medium' => 'cpc', 'utm_campaign' => 'kafe'] && Visits::source($src) === 'Instagram, реклама', 'visits: ad tags kept, junk dropped');
foreach ([['', 'https://www.google.com/', 'Google, поиск'], ['', 'https://yandex.uz/search', 'Яндекс, поиск'], ['gclid=1', '', 'Google, реклама'], ['', 'https://3kunda.uz/x', 'Прямой заход'], ['', 'javascript:alert(1)', 'Прямой заход'], ['', 'https://notgoogle.com/', 'notgoogle.com']] as [$u, $r, $w]) check(Visits::source(Visits::src($u, $r, '/')) === $w, "visits: $w");
$V = new Visits("$tmp/visits");
$V->allow('1.1.1.1');
$V->log(['s' => 'abcdef1', 'ip' => '1.1.1.1', 'cc' => 'UZ', 'ua' => 'x', 'p' => '/', 'src' => $src, 'n' => 2, 'sc' => '1x1']);
$V->log(['s' => 'abcdef1', 'ip' => '1.1.1.1', 'cc' => 'UZ', 'ua' => 'x', 'e' => ['tel']]);
$s = $V->sessions(1)['abcdef1'];
check(count($s['steps']) === 2 && $s['n'] === 2 && Visits::isBot('Googlebot/2.1'), 'visits: steps grouped into one visit, bots known');
$L->save($L->validate(['csrf' => $L->token(), 'sid' => 'abcdef1', 'u' => 'utm_campaign=kafe', 'p' => '/ru/'] + $br)[0]);
$C = new Crm($tmp);
$id = (string) array_key_first($C->leads());
check($C->leads()[$id]['src']['utm']['utm_campaign'] === 'kafe' && $C->leads()[$id]['sid'] === 'abcdef1', 'crm: site order arrives with its campaign and visit');
$C->change($id, ['stage' => 'work', 'next' => 5]);
$C->change($id, ['pinged' => 1]);
$C->change($id, ['next' => 9], ['k' => 'call', 'dir' => 'out', 'res' => 'ok', 'min' => 3, 'text' => 'a']);
$l = $C->leads()[$id];
check($l['stage'] === 'work' && $l['start'] === date('Y-m-d') && $l['pinged'] === 0 && array_column($l['hist'], 'k') === ['made', 'stage', 'call'], 'crm: stage starts the three days, history kept, a new reminder rings again');
check(count(Crm::calls($C->leads())) === 1 && !$C->change('nope', []), 'crm: calls listed, missing lead reported');
check([Crm::day(date('Y-m-d')), Crm::day(date('Y-m-d', strtotime('-2 days'))), Crm::day(date('Y-m-d', strtotime('-9 days')))] === [1, 3, 4], 'crm: day 1, day 3, late');
$C->change($id, ['pays' => [['id' => 'p1', 't' => time(), 'sum' => 200000, 'how' => 'card']], 'sum' => 599000], ['k' => 'pay', 'pid' => 'p1', 'text' => 'x']);
$C->change($id, ['stage' => 'done']);
$l = $C->leads()[$id];
check(Crm::paid($l) === 200000 && $l['until'] === date('Y-m-d', strtotime('+1 year')) && Crm::reached(['stage' => 'lost'] + $l) === 4 && Crm::answered($l) === 0, 'crm: paid sum, a year included, reached stage survives a refusal');
check(array_column(Crm::todo($C->leads()), 1) === ['Получить оплату'], 'crm: a debt is on the to-do list');
$n = array_search('pay', array_column($l['hist'], 'k'));
check(!$C->forget($id, $n, 1) && $C->forget($id, $n, $l['hist'][$n]['t']) && Crm::paid($C->leads()[$id]) === 0, 'crm: a deleted payment leaves the sum, a stale click deletes nothing');
file_put_contents("$tmp/crm/leads.json", '{broken');
try { $C->change($id, []); $kept = false; } catch (JsonException) { $kept = file_get_contents("$tmp/crm/leads.json") === '{broken'; }
check($kept, 'crm: a broken file is never overwritten');
exec('rm -rf ' . escapeshellarg($tmp));
preg_match('~^function axis_top.*?^}~ms', file_get_contents(__DIR__ . '/../app/admin.php'), $m);
eval($m[0]);
check(array_map('axis_top', [0, 1, 7, 10, 96, 130, 599000]) === [2, 2, 8, 10, 100, 200, 600000], 'admin: chart axes end on round numbers');
$html = implode("\n", render('/admin/', false));
check(str_contains($html, 'Вход в админ-панель') && !str_contains($html, 'js-board'), 'admin: closed without a password');
check(str_contains(implode("\n", render('/admin/', false, ['a' => 'delete', 'id' => 'x'])), 'Вход в админ-панель'), 'admin: actions need sign-in');
check(!str_contains(render('/')[1], 'googletagmanager'), 'site: no ad counters until switched on');

exit($fail ? 1 : 0);
