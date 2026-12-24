<?php
declare(strict_types=1);
// Every 5 minutes (deploy.yml): "call back" reminders to Telegram; once a day old visits are dropped, once a month the IP-to-country file is renewed.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Tashkent');
require __DIR__ . '/../app/Crm.php';
require __DIR__ . '/../app/Visits.php';
require __DIR__ . '/../app/Geo.php';
$config = require __DIR__ . '/../app/config.php';
$st = $config['storage'];
$C = new Crm($st);
foreach ($C->leads() as $id => $l) {
    if (!$l['next'] || $l['next'] > time() || !empty($l['pinged'])) continue;
    if (Crm::telegram($st, ($l['todo'] ?: 'Пора связаться') . ': ' . ($l['name'] ?: 'клиент') . "\n{$l['phone']}\n{$config['url']}/admin/?p=lead&id=$id") === '') $C->change($id, ['pinged' => 1]);
}
foreach ($C->leads() as $id => $l) { // a month before the paid year ends
    if ($l['stage'] !== 'done' || $l['until'] === '' || strtotime($l['until']) > time() + 30 * 86400 || ($l['renew'] ?? '') === $l['until'] || (int) date('G') < 9) continue;
    if (Crm::telegram($st, "Скоро продлевать домен и хостинг: {$l['until']}\n" . ($l['domain'] ?: $l['name']) . "\n{$l['phone']}\n{$config['url']}/admin/?p=lead&id=$id") === '') $C->change($id, ['renew' => $l['until']]);
}
if (date('H:i') < '00:05') (new Visits("$st/visits"))->prune();
$geo = new Geo("$st/geo");
$try = "$st/geo/try";
if ($geo->isStale() && (!is_file($try) || time() - filemtime($try) > 21600)) {
    @mkdir("$st/geo", 0700, true);
    touch($try);
    echo date('c'), ' geo ', $geo->update('Mozilla/5.0 (compatible; site-stats)'), "\n";
}
