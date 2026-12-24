<?php
declare(strict_types=1);

require __DIR__ . '/app/View.php';
$config = require __DIR__ . '/app/config.php';
$i18n   = require __DIR__ . '/app/i18n.php';

header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'");
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=(), usb=()');

// nginx sends every non-file path here with the original REQUEST_URI.
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; exit; }
if ($path === '/index.php') { header('Location: /', true, 301); exit; }

if ($path === '/admin') { header('Location: /admin/', true, 301); exit; }
if ($path === '/admin/') { require __DIR__ . '/app/admin.php'; exit; }

const PAGES = ['' => 'home', 'about/' => 'about', 'privacy/' => 'privacy', 'ishlar/kurstoday/' => 'kurstoday', 'ishlar/arzonbek/' => 'arzonbek',
    'sayt-yaratish/' => 'sayt-yaratish', 'sayt-narxi/' => 'sayt-narxi', 'internet-dokon/' => 'internet-dokon', 'telegram-bot/' => 'telegram-bot', 'crm-tizim/' => 'crm-tizim', 'mobil-ilova/' => 'mobil-ilova'];
if (!preg_match('~^/(ru/)?([a-z/-]*)$~', $path, $m)) $m = null;
if ($m && $m[2] !== '' && !str_ends_with($m[2], '/') && isset(PAGES[$m[2] . '/'])) { // canonical URLs end with a slash
    header('Location: ' . $path . '/', true, 301);
    exit;
}
if ($path === '/ru') { header('Location: /ru/', true, 301); exit; }

$lang = ($m && $m[1] !== '') || str_starts_with($path, '/ru/') ? 'ru' : 'uz';
$t = $i18n[$lang];
$page = $m ? (PAGES[$m[2]] ?? null) : null;

header('Content-Type: text/html; charset=utf-8');
if ($config['gate_pin'] !== '') { require __DIR__ . '/app/gate.php'; gate($config, $lang); }
header('Cache-Control: no-cache');
if ($page === null) {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    $page = '404';
}
require __DIR__ . '/app/layout.php';
require __DIR__ . '/app/' . (isset((require __DIR__ . '/app/services.php')[$page]) ? 'service' : (['home' => 'page', '404' => '404', 'kurstoday' => 'case', 'arzonbek' => 'case'][$page] ?? 'info')) . '.php';
