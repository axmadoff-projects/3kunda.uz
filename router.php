<?php
// Local dev only: php -S 127.0.0.1:8099 router.php (mimics the nginx rules).
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/(storage|app|cron|tests)/~', $p)) { http_response_code(403); exit; }
if ($p !== '/' && is_file(__DIR__ . $p)) return false;
require __DIR__ . '/index.php';
