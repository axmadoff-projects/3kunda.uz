<?php
declare(strict_types=1);

/**
 * Visit log of the site: one JSONL file per day in storage/visits/, written by api/track.php, kept KEEP days.
 * shortcut: reports read the raw log every time, add daily totals when a day passes ~50 000 lines.
 */
final class Visits {
    const KEEP = 90;
    const MAX_BYTES = 32 * 1024 * 1024; // per day, so junk cannot fill the disk
    const TAGS = '~^(utm_(source|medium|campaign|content|term)|gclid|yclid|fbclid|ttclid)$~';

    public function __construct(private string $dir) {}

    public static function isBot(string $ua): bool {
        return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|curl|wget|python|java\/|go-http|facebookexternalhit/i', $ua);
    }

    /** Campaign tags and referrer sent by the browser, cleaned: ['utm' => [...], 'ref' => url, 'land' => path]. */
    public static function src(mixed $u, mixed $r, mixed $p): array {
        $utm = [];
        parse_str(is_string($u) ? substr($u, 0, 600) : '', $q);
        foreach ($q as $k => $v) if (is_string($v) && $v !== '' && preg_match(self::TAGS, (string) $k)) $utm[$k] = mb_substr(preg_replace('~[\x00-\x1F<>"]~u', '', mb_scrub($v)), 0, 60);
        $ref = is_string($r) && preg_match('~^(https?|android-app)://[^\s<>"]+$~', $r) ? mb_substr(mb_scrub($r), 0, 300) : '';
        $host = preg_replace('~^www\.~', '', (string) parse_url($ref, PHP_URL_HOST));
        if ($host === '3kunda.uz') $ref = '';
        return ['utm' => $utm, 'ref' => $ref, 'land' => is_string($p) && preg_match('~^/[a-z0-9/-]{0,80}$~', $p) ? $p : ''];
    }

    /** Human name of where a visit or a lead came from. */
    public static function source(array $src): string {
        $u = $src['utm'] ?? [];
        $names = ['google' => 'Google', 'instagram' => 'Instagram', 'ig' => 'Instagram', 'facebook' => 'Facebook', 'fb' => 'Facebook', 'yandex' => 'Яндекс', 'telegram' => 'Telegram', 'tiktok' => 'TikTok'];
        if (isset($u['utm_source'])) {
            $s = mb_strtolower($u['utm_source']);
            return ($names[$s] ?? $u['utm_source']) . (preg_match('~^(cpc|ppc|paid|ads?)~i', $u['utm_medium'] ?? '') ? ', реклама' : '');
        }
        foreach (['gclid' => 'Google, реклама', 'yclid' => 'Яндекс, реклама', 'ttclid' => 'TikTok, реклама'] as $k => $n) if (isset($u[$k])) return $n;
        $h = preg_replace('~^(www|m|l|lm|out)\.~', '', (string) parse_url($src['ref'] ?? '', PHP_URL_HOST));
        foreach (['~(^|\.)google\.~' => 'Google, поиск', '~(^|\.)(yandex|ya)\.~' => 'Яндекс, поиск', '~(^|\.)bing\.com$~' => 'Bing, поиск', '~^t\.me$|telegram~' => 'Telegram', '~instagram~' => 'Instagram', '~facebook~' => 'Facebook', '~tiktok~' => 'TikTok', '~chatgpt|openai|perplexity|claude\.ai|gemini~' => 'AI-помощник'] as $re => $n) if (preg_match($re, $h)) return $n;
        return $h !== '' ? $h : (isset($u['fbclid']) ? 'Instagram и Facebook' : 'Прямой заход');
    }

    /** False when this address sends too much; high on purpose, mobile carriers put many people behind one address. */
    public function allow(string $ip, int $max = 600): bool {
        if (!is_dir($this->dir)) @mkdir($this->dir, 0700, true);
        $fh = @fopen($this->dir . '/rate.json', 'c+');
        if (!$fh) return true;
        flock($fh, LOCK_EX);
        $d = json_decode((string) stream_get_contents($fh), true);
        $w = intdiv(time(), 600);
        if (($d['w'] ?? null) !== $w) $d = ['w' => $w, 'c' => []];
        $k = substr(hash('sha256', $ip), 0, 12);
        $d['c'][$k] = $n = ($d['c'][$k] ?? 0) + 1;
        if ($n <= $max) { ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($d)); }
        fclose($fh);
        return $n <= $max;
    }

    public function log(array $row): void {
        if (!is_dir($this->dir)) @mkdir($this->dir, 0700, true);
        $f = $this->dir . '/' . date('Y-m-d') . '.jsonl';
        if (is_file($f) && filesize($f) > self::MAX_BYTES) return;
        file_put_contents($f, json_encode(['t' => time()] + $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
    }

    public function prune(): void {
        $old = date('Y-m-d', time() - self::KEEP * 86400);
        foreach (glob($this->dir . '/????-??-??.jsonl') ?: [] as $f) if (basename($f, '.jsonl') < $old) unlink($f);
    }

    /** Visits of the last $days days, newest first. One visit = one browser tab. */
    public function sessions(int $days): array {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $fh = @fopen($this->dir . '/' . date('Y-m-d', strtotime("-$i days")) . '.jsonl', 'rb');
            if (!$fh) continue;
            while (($line = fgets($fh)) !== false) {
                $r = json_decode($line, true);
                if (!is_array($r)) continue;
                $s = &$out[$r['s']];
                $s ??= ['who' => $r['v'] ?? substr(md5($r['ip'] . $r['ua']), 0, 10), 'sid' => $r['s'], 'ip' => $r['ip'], 'cc' => $r['cc'], 'ua' => $r['ua'], 'start' => $r['t'], 'n' => 1, 'sc' => '', 'src' => [], 'steps' => []];
                $s['end'] = $r['t'];
                if (isset($r['p'])) {
                    if (!$s['src']) $s['src'] = $r['src'];
                    $s['n'] = max($s['n'], $r['n']);
                    $s['sc'] = $r['sc'];
                    $s['steps'][] = [$r['t'], 'p', $r['p']];
                }
                foreach ($r['e'] ?? [] as $e) $s['steps'][] = [$r['t'], 'e', $e];
                unset($s);
            }
            fclose($fh);
        }
        uasort($out, fn($a, $b) => $b['start'] <=> $a['start']);
        return $out;
    }

    /** [browser, system, device] from a User-Agent. */
    public static function agent(string $ua): array {
        $b = 'Браузер';
        foreach (['Telegram' => 'Telegram', 'Instagram' => 'Instagram', 'FBAN|FBAV' => 'Facebook', 'YaBrowser' => 'Яндекс Браузер', 'Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Firefox' => 'Firefox', 'CriOS|Chrome' => 'Chrome', 'Safari' => 'Safari'] as $re => $n) if (preg_match("~$re~", $ua)) { $b = $n; break; }
        $os = 'Другая система';
        foreach (['iPhone|iPad' => 'iOS', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux'] as $re => $n) if (preg_match("~$re~", $ua)) { $os = $n; break; }
        return [$b, $os, preg_match('~iPad|Tablet~', $ua) ? 'Планшет' : (preg_match('~Mobile|iPhone|Android~', $ua) ? 'Телефон' : 'Компьютер')];
    }
}
