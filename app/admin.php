<?php
declare(strict_types=1);
/** /admin/ (routed by index.php): sign-in, every POST action, page frame. The pages themselves are in app/admin/. */
date_default_timezone_set('Asia/Tashkent');
require __DIR__ . '/Auth.php';
require __DIR__ . '/Crm.php';
require __DIR__ . '/Visits.php';
require __DIR__ . '/Lead.php';
$st = $config['storage'];
$A = new Auth($st);
$C = new Crm($st);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Permissions-Policy: geolocation=(), camera=(), microphone=(self), payment=(), usb=()');
header("Content-Security-Policy: default-src 'self'; media-src 'self' blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'");
$A->start();

function go(string $q = ''): never { header('Location: /admin/' . ($q !== '' ? "?$q" : ''), true, 303); exit; }
function flash(string $text, bool $bad = false): void { $_SESSION['flash'] = [$text, $bad]; }
function post(string $k, int $max = 200): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim(preg_replace('~[\x00-\x08\x0B-\x1F]~u', '', mb_scrub($v))), 0, $max) : ''; }
function pick(string $k, array $of): string { $v = post($k); if (!isset($of[$v])) { flash('Выберите значение из списка', true); go(); } return $v; }
function num(string $k): int { return min(10_000_000_000, (int) preg_replace('~\D~', '', post($k))); }
function sum(int $n): string { return $n ? number_format($n, 0, '', "\u{A0}") . "\u{A0}сум" : ''; }
function options(array $o, string $on = ''): string { $s = ''; foreach ($o as $k => $l) $s .= '<option value="' . h((string) $k) . '"' . ((string) $k === $on ? ' selected' : '') . '>' . h($l) . '</option>'; return $s; }
function plural(int $n, string $one, string $few, string $many): string { $m = $n % 100; $k = $n % 10; return "$n " . ($m > 10 && $m < 20 ? $many : ($k === 1 ? $one : ($k > 1 && $k < 5 ? $few : $many))); }
function ago(int $t): string {
    $m = intdiv(time() - $t, 60);
    return $m < 1 ? 'только что' : ($m < 60 ? "$m мин" : ($m < 2880 ? intdiv($m, 60) . ' ч' : plural(intdiv($m, 1440), 'день', 'дня', 'дней')));
}
const MONTHS = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
function when(int $t): string {
    $d = (int) round((strtotime(date('Y-m-d', $t)) - strtotime('today')) / 86400);
    return ([-1 => 'вчера', 0 => 'сегодня', 1 => 'завтра'][$d] ?? date('j ', $t) . MONTHS[(int) date('n', $t)] . (date('Y', $t) !== date('Y') ? date(' Y', $t) : '')) . date(', H:i', $t);
}
function csrf(): string { global $A; return '<input type="hidden" name="csrf" value="' . h($A->csrf()) . '">'; }
/** The studio's promise as a gauge: which of the three days the project is on. */
function d3(string $start): string {
    $n = Crm::day($start);
    $s = '';
    foreach ([1, 2, 3] as $i) $s .= '<b' . ($i <= $n ? ' class="on"' : '') . ">$i</b>";
    $due = strtotime("$start +2 days");
    return '<span class="d3' . ($n > 3 ? ' late' : '') . '" title="' . ($n > 3 ? 'Срок прошёл' : "Идёт день $n из 3") . '">' . $s . '<span>' . ($n > 3 ? 'срок был ' : 'сдать ') . date('j ', $due) . MONTHS[(int) date('n', $due)] . '</span></span>';
}
function player(array $e): string { return empty($e['rec']) ? '' : '<audio controls preload="none" src="/admin/?rec=' . h($e['rec']) . '"></audio>'; }
function call_fields(): string {
    $max = min(ini_parse_quantity((string) ini_get('upload_max_filesize')), ini_parse_quantity((string) ini_get('post_max_size')));
    return '<div class="row"><label>Кто звонил<select name="dir">' . options(['out' => 'Мы клиенту', 'in' => 'Клиент нам']) . '</select></label><label>Итог<select name="res">' . options(Crm::RESULTS) . '</select></label><label>Минут<input name="min" inputmode="numeric" maxlength="3"></label></div>
      <label>О чём договорились<textarea name="text" rows="2" maxlength="1000"></textarea></label>
      <div class="rec js-rec" data-max="' . $max . '"><button type="button" class="b js-rec-go"><i></i><span>Записать разговор</span></button><label class="file">или приложить файл записи<input type="file" name="rec" accept="' . implode(',', array_map(fn($x) => ".$x", array_keys(Crm::AUDIO))) . '"></label><audio controls hidden></audio>
      <p>Включите громкую связь и держите телефон у микрофона. Предупредите собеседника о записи. Файл до ' . intdiv($max, 1048576) . ' МБ.</p></div>';
}

const PERIODS = [1 => 'Сегодня', 7 => '7 дней', 30 => '30 дней', 90 => '90 дней'];
/** Chosen period in days, 0 = all time. */
function period(array $of = PERIODS, int $def = 30): int { $d = $_GET['d'] ?? ''; return is_string($d) && ctype_digit($d) && isset($of[(int) $d]) ? (int) $d : $def; }
function since(int $days): int { return $days ? (int) strtotime('-' . ($days - 1) . ' days midnight') : 0; }
function link_to(array $q): string { return '/admin/?' . h(http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null))); }
function seg(array $of, int $on, array $q): string { $s = ''; foreach ($of as $k => $l) $s .= '<a href="' . link_to(['d' => $k] + $q) . '"' . ($k === $on ? ' aria-current="true"' : '') . ">$l</a>"; return '<nav class="seg" aria-label="Период">' . $s . '</nav>'; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, 100) : ''; }
function pct(int $a, int $b): string { return $b ? str_replace('.', ',', (string) round($a * 100 / $b, 1)) . '%' : ''; }
function from(array $l): string { return $l['from'] ?: Visits::source($l['src']); }
/** Rows of [label, number, note] as horizontal bars. */
function meters(array $rows): string {
    $max = max(1, ...array_map(fn($r) => $r[1], $rows ?: [[0, 0]]));
    $s = '';
    foreach ($rows as [$l, $n, $x]) $s .= '<li><span>' . h($l) . '</span><i><i style="width:' . round($n * 100 / $max, 1) . '%"></i></i><b>' . ($n > 9999 ? sum($n) : $n) . '</b><small>' . h($x) . '</small></li>';
    return '<ol class="meters">' . $s . '</ol>';
}

$in = $A->loggedIn();
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $a = post('a');
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('Файл слишком большой, сервер его не принял', true); go('p=calls'); }
    if ($a === 'login') {
        $r = $A->checkCsrf($_POST['csrf'] ?? null) ? $A->login((string) ($_POST['password'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? '')) : 'Страница устарела, введите пароль ещё раз.';
        if ($r === true) {
            $C->update('logins', function (&$d) { array_unshift($d, ['t' => time(), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''), 'ua' => mb_scrub(substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300))]); $d = array_slice($d, 0, 30); });
            go();
        }
        $err = $r;
    } elseif (!$in || !$A->checkCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        if ($in) { flash('Страница устарела, повторите действие', true); go(); }
    } else {
        require __DIR__ . '/admin/actions.php';
    }
}
if ($in && is_string($_GET['rec'] ?? null)) { require __DIR__ . '/admin/recording.php'; exit; }

const PAGES_A = ['home' => 'Сводка', 'leads' => 'Заявки', 'clients' => 'Клиенты', 'visits' => 'Посещения', 'calls' => 'Звонки', 'ads' => 'Реклама', 'settings' => 'Настройки'];
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'home';
if (!isset(PAGES_A[$p]) && $p !== 'lead') $p = 'home';
$leads = $in ? $C->leads() : [];
$fresh = count(array_filter($leads, fn($l) => $l['stage'] === 'new'));
if ($in && isset($_GET['fresh'])) { header('Content-Type: application/json'); echo json_encode(['n' => $fresh, 'last' => (string) (array_key_first($leads) ?? '')]); exit; }
if ($in && ($_GET['csv'] ?? '') === '1') { require __DIR__ . '/admin/csv.php'; exit; }
if ($in) ob_start(); // the visits page may answer with a file instead of a page
?><!DOCTYPE html>
<html lang="ru" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $in ? ($fresh ? "($fresh) " : '') . (PAGES_A[$p] ?? 'Заявка') : 'Вход' ?> | 3kunda</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('admin.css') ?>">
<script src="<?= asset('admin.js') ?>"></script>
</head>
<body>
<?php if (!$in): ?>
<main class="login"><form method="post"><p class="logo"><img src="/favicon.svg" alt="3" width="34" height="34">kunda</p><h1>Вход в админ-панель</h1>
  <?php if (!$A->hasPassword()): ?><p>Пароль ещё не задан. На сервере, в папке сайта, выполните команду и придумайте пароль:</p><code>php8.3 cron/admin-password.php</code>
  <?php else: ?><?= csrf() ?><input type="hidden" name="a" value="login"><label>Пароль<input type="password" name="password" autocomplete="current-password" required autofocus></label><?php if ($err): ?><p class="bad" role="alert"><?= h($err) ?></p><?php endif; ?><button class="b lime">Войти</button><?php endif; ?></form></main>
<?php else: ?>
<nav class="nav js-fresh" data-last="<?= h((string) (array_key_first($leads) ?? '')) ?>" aria-label="Разделы"><a class="logo" href="/admin/"><img src="/favicon.svg" alt="3" width="30" height="30">kunda</a>
  <?php foreach (PAGES_A as $k => $l): ?><a href="/admin/?p=<?= $k ?>"<?= $k === $p || ($k === 'leads' && $p === 'lead') ? ' aria-current="page"' : '' ?>><?= $l ?><?php if ($k === 'leads' && $fresh): ?><b><?= $fresh ?></b><?php endif; ?></a><?php endforeach; ?>
  <div class="nav__b"><a href="/ru/" target="_blank" rel="noopener">Открыть сайт</a><button type="button" class="js-theme">Сменить тему</button><form method="post"><?= csrf() ?><button name="a" value="logout">Выйти</button></form></div></nav>
<main class="main">
  <?php if ($f = $_SESSION['flash'] ?? null): unset($_SESSION['flash']); ?><p class="flash<?= $f[1] ? ' bad' : '' ?>" role="status"><?= h($f[0]) ?></p><?php endif; ?>
  <?php require __DIR__ . "/admin/$p.php"; ?>
</main>
<?php endif; ?>
</body>
</html>
