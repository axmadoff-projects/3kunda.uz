<?php
/** /api-doc/: private API reference. Own PIN (not the site curtain); the data file lives in storage/apidoc/spec.json (not in git). */
function apidoc(array $config, string $path): void {
    $pin = $config['apidoc_pin'];
    $token = hash_hmac('sha256', 'axmadoff-apidoc', $pin);
    $ok = hash_equals($token, (string) ($_COOKIE['ax_api'] ?? ''));
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');

    if ($ok && $path === '/api-doc/spec.json') {
        $f = $config['storage'] . '/apidoc/spec.json';
        if (!is_file($f)) { http_response_code(404); header('Content-Type: application/json'); echo '{"error":"no-data"}'; return; }
        header('Content-Type: application/json; charset=utf-8');
        $raw = (string) file_get_contents($f);
        if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) { header('Content-Encoding: gzip'); header('Vary: Accept-Encoding'); $raw = gzencode($raw, 6); }
        echo $raw;
        return;
    }
    if ($ok && $path === '/api-doc/upload' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        // Load or replace the spec (previous file kept as spec.json.bak). shortcut: anyone with the PIN may replace it; fine for a 1-user doc.
        header('Content-Type: application/json');
        $f = $config['storage'] . '/apidoc/spec.json';
        $up = $_FILES['spec']['tmp_name'] ?? '';
        $raw = is_uploaded_file($up) || (PHP_SAPI === 'cli' && is_file($up)) ? (string) file_get_contents($up) : '';
        $j = json_decode($raw, true);
        if (!is_array($j) || !isset($j['ops'], $j['schemas'], $j['info']) || strlen($raw) > 8000000) { http_response_code(422); echo '{"error":"Это не файл спецификации."}'; return; }
        @mkdir(dirname($f), 0700, true);
        if (is_file($f)) @rename($f, $f . '.bak');
        file_put_contents($f, $raw, LOCK_EX);
        echo '{"ok":1}';
        return;
    }
    if ($path !== '/api-doc/') { http_response_code($ok ? 404 : 403); return; }

    $error = false;
    if (!$ok && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $dir = $config['storage'] . '/gate';
        @mkdir($dir, 0700, true);
        $f = $dir . '/api-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.json';
        $tries = array_filter((array) json_decode((string) @file_get_contents($f), true), fn($t) => $t > time() - 900);
        $in = (string) ($_POST['pin'] ?? '');
        if (count($tries) < 10 && preg_match('/^\d{4}$/', $in) && hash_equals($pin, hash('sha256', $in))) {
            @unlink($f);
            setcookie('ax_api', $token, ['expires' => time() + 7 * 86400, 'path' => '/api-doc/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']);
            header('Location: /api-doc/', true, 303);
            return;
        }
        $tries[] = time();
        @file_put_contents($f, json_encode(array_values($tries)), LOCK_EX);
        $error = count($tries) > 10 ? 'Слишком много попыток. Попробуйте через 15 минут.' : 'Неверный PIN-код';
        if (count($tries) > 10) http_response_code(429);
    }
    if (!$ok): ?><!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>API-документация | Axmadoff</title><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="<?= asset('gate.css') ?>"></head>
<body>
<main class="g">
  <div class="g-logo"><span><svg viewBox="0 0 24 24" width="60%" height="60%" aria-hidden="true"><path d="M4.6 20 12 3.9 19.4 20" fill="none" stroke="#fff" stroke-width="2.3"/><path d="M8.1 14.4h7.8" stroke="#7fe3ec" stroke-width="2.3"/></svg></span>axmadoff</div>
  <p class="g-kick">Закрытый раздел</p>
  <h1>API-документация</h1>
  <p class="g-p">Введите PIN-код, чтобы открыть справочник методов.</p>
  <form class="g-form<?= $error ? ' is-err' : '' ?>" method="post" autocomplete="off">
    <label for="pin">PIN-код</label>
    <div class="g-pin" aria-hidden="true"><b></b><b></b><b></b><b></b></div>
    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" required autofocus>
    <?php if ($error): ?><p class="g-err" role="alert"><?= h($error) ?></p><?php endif; ?>
    <button type="submit">Войти</button>
  </form>
</main><script src="<?= asset('gate.js') ?>" defer></script></body></html>
<?php return; endif; ?><!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>API-документация | Axmadoff</title><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="<?= asset('apidoc.css') ?>"></head>
<body><div id="app"><p class="ad-boot">Загрузка…</p></div><noscript>Нужен JavaScript.</noscript>
<script src="<?= asset('apidoc-uz.js') ?>"></script>
<script src="<?= asset('apidoc.js') ?>" defer></script></body></html>
<?php
}
