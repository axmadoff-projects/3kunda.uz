<?php
declare(strict_types=1);

/** Lead forms: CSRF token, validation by whitelist, rate limit, JSONL storage, optional Telegram notice. */
final class Lead {
    const TYPES = ['quick', 'brief', 'call', 'footer', 'menu'];
    const BIZ = ['shop', 'service', 'edu', 'food', 'med', 'other'];
    const NEED = ['site', 'bot', 'channel', 'crm', 'app'];
    const WHEN = ['now', 'week', 'later'];
    const HAS = ['none', 'social', 'site'];

    public function __construct(private string $storage) {}

    private function secret(): string {
        $f = $this->storage . '/secret.key';
        if (!is_file($f)) { @mkdir($this->storage, 0700, true); file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX); @chmod($f, 0600); }
        return trim((string) file_get_contents($f));
    }

    /** Daily token; yesterday's is still accepted so a page left open overnight works. */
    public function token(int $day = 0): string {
        return substr(hash_hmac('sha256', 'lead' . gmdate('Ymd', time() - $day * 86400), $this->secret()), 0, 32);
    }

    /** "+998 90 123-45-67" -> "+998901234567"; null unless it is +998 and 9 digits. Any operator code is accepted (user asked: codes vary). */
    public static function phone(string $s): ?string {
        $d = preg_replace('/\D/', '', $s);
        if (strlen($d) === 9) $d = '998' . $d;
        return preg_match('/^998\d{9}$/', $d) ? '+' . $d : null;
    }

    /** Validates a POST array. Returns [lead, null] or [null, error code]. */
    public function validate(array $in): array {
        if (($in['website'] ?? '') !== '') return [null, 'spam']; // honeypot
        $tok = (string) ($in['csrf'] ?? '');
        if (!hash_equals($this->token(), $tok) && !hash_equals($this->token(1), $tok)) return [null, 'csrf'];
        $type = (string) ($in['type'] ?? '');
        if (!in_array($type, self::TYPES, true)) return [null, 'type'];
        $phone = self::phone((string) ($in['phone'] ?? ''));
        if ($phone === null) return [null, 'phone'];
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
        if (mb_strlen($name) > 60 || ($name !== '' && !preg_match("/^[\p{L}\p{M} .'ʻ‘’-]+$/u", $name))) return [null, 'name'];
        $lead = ['type' => $type, 'name' => $name, 'phone' => $phone, 'lang' => ($in['lang'] ?? '') === 'ru' ? 'ru' : 'uz'];
        if ($type === 'brief') {
            $biz = (string) ($in['biz'] ?? '');
            $need = array_values(array_intersect(self::NEED, (array) ($in['need'] ?? [])));
            $when = (string) ($in['when'] ?? '');
            $has = (string) ($in['has'] ?? '');
            $note = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($in['note'] ?? '')));
            if (!in_array($biz, self::BIZ, true) || !in_array($when, self::WHEN, true) || !in_array($has, self::HAS, true) || mb_strlen($note) > 500) return [null, 'brief'];
            $lead += ['biz' => $biz, 'need' => $need, 'has' => $has, 'when' => $when, 'note' => $note];
        }
        return [$lead, null];
    }

    /** Max $max leads per IP per 10 minutes. */
    public function allow(string $ip, int $max = 5): bool {
        $dir = $this->storage . '/leads';
        @mkdir($dir, 0700, true);
        $f = $dir . '/rate-' . substr(hash('sha256', $ip), 0, 16) . '.json';
        $t = array_filter((array) json_decode((string) @file_get_contents($f), true), fn($x) => $x > time() - 600);
        if (count($t) >= $max) return false;
        $t[] = time();
        file_put_contents($f, json_encode(array_values($t)), LOCK_EX);
        return true;
    }

    public function save(array $lead): void {
        $dir = $this->storage . '/leads';
        @mkdir($dir, 0700, true);
        $lead = ['at' => date(DATE_ATOM)] + $lead;
        file_put_contents($dir . '/' . date('Y-m') . '.jsonl', json_encode($lead, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        $this->telegram($lead);
    }

    /** Sends the lead to Telegram when storage/telegram.json {"token","chat"} exists (the owner fills it in on the server). */
    private function telegram(array $lead): void {
        $cfg = json_decode((string) @file_get_contents($this->storage . '/telegram.json'), true);
        if (!is_array($cfg) || empty($cfg['token']) || empty($cfg['chat'])) return;
        $lines = ['Yangi ariza (' . $lead['type'] . ')', $lead['name'] !== '' ? 'Ism: ' . $lead['name'] : null, 'Tel: ' . $lead['phone']];
        foreach (['biz', 'has', 'when', 'note'] as $k) if (!empty($lead[$k])) $lines[] = $k . ': ' . $lead[$k];
        if (!empty($lead['need'])) $lines[] = 'need: ' . implode(', ', $lead['need']);
        $ch = curl_init('https://api.telegram.org/bot' . rawurlencode((string) $cfg['token']) . '/sendMessage');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => ['chat_id' => (string) $cfg['chat'], 'text' => implode("\n", array_filter($lines))],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        curl_exec($ch);
        curl_close($ch);
    }
}
