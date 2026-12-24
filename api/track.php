<?php
declare(strict_types=1);
// Page views and clicks from assets/track.js go to the visit log of the admin panel.
date_default_timezone_set('Asia/Tashkent');
require __DIR__ . '/../app/Visits.php';
require __DIR__ . '/../app/Geo.php';
$storage = (require __DIR__ . '/../app/config.php')['storage'];
header('Cache-Control: no-store');
http_response_code(204);
$ua = mb_scrub(substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300));
$in = json_decode((string) file_get_contents('php://input', false, null, 0, 4096), true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_array($in) || Visits::isBot($ua) || !is_string($in['s'] ?? null) || !preg_match('~^[a-z0-9]{6,20}$~', $in['s'])) exit;
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$V = new Visits("$storage/visits");
if (!$V->allow($ip)) exit;
$row = ['s' => $in['s'], 'v' => is_string($in['v'] ?? null) && preg_match('~^[a-z0-9]{6,20}$~', $in['v']) ? $in['v'] : null, 'ip' => $ip, 'cc' => (new Geo("$storage/geo"))->country($ip), 'ua' => $ua];
$src = Visits::src($in['u'] ?? '', $in['r'] ?? '', $in['p'] ?? '');
if ($src['land'] !== '') $row += ['p' => $src['land'], 'src' => $src, 'n' => max(1, min(9999, (int) ($in['n'] ?? 1))), 'sc' => preg_match('~^\d{2,5}x\d{2,5}$~', (string) (is_string($in['sc'] ?? null) ? $in['sc'] : '')) ? $in['sc'] : ''];
$e = array_values(array_filter(array_slice((array) ($in['e'] ?? []), 0, 40), fn($x) => is_string($x) && preg_match('~^[a-z]{2,12}(:[A-Za-z0-9@._/-]{1,60})?$~', $x)));
if ($e) $row['e'] = $e;
$row = array_filter($row, fn($x) => $x !== null);
if (isset($row['p']) || $e) $V->log($row);
