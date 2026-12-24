<?php
declare(strict_types=1);
// POST endpoint for every lead form. Answers JSON {ok:true} or {ok:false,error:code}.
date_default_timezone_set('Asia/Tashkent');
require __DIR__ . '/../app/Lead.php';
$config = require __DIR__ . '/../app/config.php';
// Without JS the browser posts a plain form: answer with a redirect back instead of JSON.
if (!str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $L = new Lead($config['storage']);
    [$lead, $err] = $L->validate($_POST);
    if ($err === null && $L->allow($_SERVER['REMOTE_ADDR'] ?? '')) $L->save($lead);
    header('Location: ' . (($_POST['lang'] ?? '') === 'ru' ? '/ru/' : '/') . ($err === null ? '#ok' : '#aloqa'), true, 303);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); echo '{"ok":false,"error":"method"}'; exit; }
$L = new Lead($config['storage']);
[$lead, $err] = $L->validate($_POST);
if ($err === 'spam') { echo '{"ok":true}'; exit; } // bots get a fake success
if ($err !== null) { http_response_code(422); echo json_encode(['ok' => false, 'error' => $err]); exit; }
if (!$L->allow($_SERVER['REMOTE_ADDR'] ?? '')) { http_response_code(429); echo '{"ok":false,"error":"rate"}'; exit; }
$L->save($lead);
echo '{"ok":true}';
