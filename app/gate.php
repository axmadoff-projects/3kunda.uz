<?php
/** Pre-launch PIN curtain: every HTML page shows it until the right PIN sets a cookie. */
function gate(array $config, string $lang): void {
    $token = hash_hmac('sha256', 'axmadoff-gate', $config['gate_pin']);
    if (hash_equals($token, (string) ($_COOKIE['ax_gate'] ?? ''))) return;

    $error = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        // Max 10 wrong PINs per IP per 15 minutes (4 digits = 10 000 combinations).
        $dir = $config['storage'] . '/gate';
        @mkdir($dir, 0700, true);
        $f = $dir . '/' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.json';
        $tries = array_filter((array) json_decode((string) @file_get_contents($f), true), fn($t) => $t > time() - 900);
        $pin = (string) ($_POST['pin'] ?? '');
        if (count($tries) < 10 && preg_match('/^\d{4}$/', $pin) && hash_equals($config['gate_pin'], hash('sha256', $pin))) {
            @unlink($f);
            setcookie('ax_gate', $token, ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
            header('Location: ' . (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), true, 303);
            exit;
        }
        $tries[] = time();
        @file_put_contents($f, json_encode(array_values($tries)), LOCK_EX);
        $error = count($tries) > 10 ? 'many' : 'wrong';
        if ($error === 'many') http_response_code(429);
    }
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    $ru = $lang === 'ru';
    $T = $ru
        ? ['t' => 'Скоро открытие', 'h' => 'Новый сайт 3kunda скоро откроется', 'p' => 'Сайты, CRM, Telegram-боты и мобильные приложения с помощью AI.', 'l' => 'Введите PIN-код', 'wrong' => 'Неверный PIN-код', 'many' => 'Слишком много попыток. Попробуйте через 15 минут.', 'go' => 'Войти', 'other' => 'UZ']
        : ['t' => 'Tez orada', 'h' => '3kunda yangi sayti tez orada ochiladi', 'p' => 'AI yordamida saytlar, CRM, Telegram-botlar va mobil ilovalar.', 'l' => 'PIN-kodni kiriting', 'wrong' => 'PIN-kod noto‘g‘ri', 'many' => 'Urinishlar juda ko‘p. 15 daqiqadan so‘ng urinib ko‘ring.', 'go' => 'Kirish', 'other' => 'RU'];
    ?><!DOCTYPE html>
<html lang="<?= $lang ?>"<?= $lang === 'uz' ? ' translate="no"' : '' ?>>
<head>
<meta charset="utf-8">
<?php if ($lang === 'uz'): // browsers offer to translate Uzbek pages ?><meta name="google" content="notranslate"><?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h($T['t']) ?> | 3kunda</title>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="<?= asset('gate.css') ?>">
</head>
<body>
<a class="g-lang" href="<?= $ru ? '/' : '/ru/' ?>"><?= $T['other'] ?></a>
<main class="g">
  <div class="g-logo"><svg viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="7" fill="#c6ff00"/><path transform="translate(7.5 6) scale(.85)" d="M0 0H14Q20 0 20 6V8Q20 11 18 12Q20 13 20 16V18Q20 24 14 24H0V17.5H12.5V14.75H6V9.25H12.5V6.5H0Z"/></svg>kunda</div>
  <p class="g-kick"><?= h($T['t']) ?></p>
  <h1><?= h($T['h']) ?></h1>
  <p class="g-p"><?= h($T['p']) ?></p>
  <form class="g-form<?= $error ? ' is-err' : '' ?>" method="post" autocomplete="off">
    <label for="pin"><?= h($T['l']) ?></label>
    <div class="g-pin" aria-hidden="true"><b></b><b></b><b></b><b></b></div>
    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" required autofocus>
    <?php if ($error): ?><p class="g-err" role="alert"><?= h($T[$error]) ?></p><?php endif; ?>
    <button type="submit"><?= h($T['go']) ?></button>
  </form>
</main>
<script src="<?= asset('gate.js') ?>" defer></script>
</body>
</html>
<?php
    exit;
}
