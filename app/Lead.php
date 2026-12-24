<?php
declare(strict_types=1);

/** Lead forms: CSRF token, validation by whitelist, rate limit, JSONL storage, the CRM of the admin panel, optional Telegram notice. */
require_once __DIR__ . '/Crm.php';
require_once __DIR__ . '/Visits.php';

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
        $lead = ['type' => $type, 'name' => $name, 'phone' => $phone, 'lang' => ($in['lang'] ?? '') === 'ru' ? 'ru' : 'uz',
            'sid' => preg_match('~^[a-z0-9]{6,20}$~', (string) ($in['sid'] ?? '')) ? $in['sid'] : '', 'src' => Visits::src($in['u'] ?? '', $in['r'] ?? '', $in['p'] ?? '')];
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
        $id = (new Crm($this->storage))->add($lead);
        $lines = ['Новая заявка' . ($lead['name'] !== '' ? ': ' . $lead['name'] : ''), $lead['phone'], 'Откуда: ' . Visits::source($lead['src'] ?? []), $lead['note'] ?? '', 'https://3kunda.uz/admin/?p=lead&id=' . $id];
        Crm::telegram($this->storage, implode("\n", array_filter($lines)));
    }
}
