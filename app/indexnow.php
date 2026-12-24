<?php
/** Tells Yandex and Bing about every page of the sitemap. The key is the public file /44bea0661336c80750c976ddf0407079.txt. */
function indexnow(string $url): bool {
    ob_start();
    require __DIR__ . '/../sitemap.php';
    preg_match_all('~<loc>(.*?)</loc>~', (string) ob_get_clean(), $m);
    header('Content-Type: text/html; charset=utf-8');
    $ch = curl_init('https://yandex.com/indexnow');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => json_encode(['host' => parse_url($url, PHP_URL_HOST), 'key' => '44bea0661336c80750c976ddf0407079', 'urlList' => $m[1]])]);
    curl_exec($ch);
    return in_array(curl_getinfo($ch, CURLINFO_RESPONSE_CODE), [200, 202], true);
}
