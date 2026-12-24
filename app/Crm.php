<?php
declare(strict_types=1);

/**
 * Leads, calls and ad campaigns of the admin panel, as JSON files in storage/crm/ (every write under a lock).
 * shortcut: the whole lead list is one file, move to a database past ~5 000 leads.
 */
final class Crm {
    const STAGES = ['new' => 'Новая', 'talk' => 'Общаемся', 'deal' => 'Договорились', 'work' => 'Делаем', 'done' => 'Сдано и оплачено', 'lost' => 'Отказ'];
    const RESULTS = ['ok' => 'Поговорили', 'no' => 'Не ответил', 'later' => 'Просит перезвонить', 'bad' => 'Номер не работает'];
    const PLATFORMS = ['google' => 'Google', 'instagram' => 'Instagram и Facebook', 'yandex' => 'Яндекс Директ', 'telegram' => 'Telegram Ads', 'tiktok' => 'TikTok', 'other' => 'Другое'];
    const AUDIO = ['webm' => 'audio/webm', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav', 'amr' => 'audio/amr', '3gp' => 'audio/3gpp', 'aac' => 'audio/aac'];
    const LEAD = ['stage' => 'new', 'name' => '', 'phone' => '', 'lang' => 'uz', 'biz' => '', 'need' => [], 'has' => '', 'when' => '', 'note' => '', 'sum' => 0, 'next' => 0, 'start' => '', 'from' => '', 'sid' => '', 'src' => [], 'hist' => []];

    public function __construct(private string $storage) {}

    public function read(string $name): array {
        return (array) json_decode((string) @file_get_contents("$this->storage/crm/$name.json"), true);
    }

    /** Read-modify-write under a lock. $fn gets the data by reference; its result is returned. */
    public function update(string $name, callable $fn): mixed {
        $dir = "$this->storage/crm";
        if (!is_dir($dir)) mkdir($dir, 0700, true);
        $lock = fopen("$dir/$name.lock", 'c');
        flock($lock, LOCK_EX);
        try {
            $file = "$dir/$name.json";
            $raw = is_file($file) ? (string) file_get_contents($file) : '';
            $d = $raw === '' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR); // a broken file must not be overwritten with an empty one
            $r = $fn($d);
            file_put_contents("$file.tmp", json_encode($d, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            rename("$file.tmp", $file);
            return $r;
        } finally {
            fclose($lock);
        }
    }

    /** All leads, newest first. */
    public function leads(): array {
        $l = array_map(fn($x) => $x + self::LEAD, $this->read('leads'));
        uasort($l, fn($a, $b) => $b['at'] <=> $a['at']);
        return $l;
    }

    public function add(array $lead, string $text = 'Заявка с сайта'): string {
        $id = date('ymd') . bin2hex(random_bytes(3));
        $lead = array_intersect_key($lead, self::LEAD);
        $this->update('leads', function (&$d) use ($id, $lead, $text) {
            $d[$id] = ['at' => time()] + $lead + ['hist' => [['t' => time(), 'k' => 'made', 'text' => $text]]] + self::LEAD;
        });
        return $id;
    }

    /** Changes fields of one lead and writes the event to its history. Returns false when the lead is gone. */
    public function change(string $id, array $set, ?array $event = null): bool {
        return $this->update('leads', function (&$d) use ($id, $set, $event) {
            if (!isset($d[$id])) return false;
            $old = $d[$id] + self::LEAD;
            if (isset($set['stage']) && $set['stage'] !== $old['stage']) {
                $old['hist'][] = ['t' => time(), 'k' => 'stage', 'text' => 'Этап: ' . self::STAGES[$set['stage']]];
                if ($set['stage'] === 'work' && $old['start'] === '') $set += ['start' => date('Y-m-d')];
                if (in_array($set['stage'], ['done', 'lost'], true)) $set['next'] = 0;
            }
            if (isset($set['next']) && $set['next'] !== $old['next']) $set['pinged'] = 0;
            if ($event) $old['hist'][] = ['t' => time()] + $event;
            $d[$id] = $set + $old;
            return true;
        });
    }

    public function delete(string $id): void {
        $l = $this->update('leads', function (&$d) use ($id) { $l = $d[$id] ?? null; unset($d[$id]); return $l; });
        foreach ($l['hist'] ?? [] as $e) if (!empty($e['rec'])) @unlink("$this->storage/calls/" . $e['rec']);
    }

    /** Calls of all leads, newest first: each history event plus 'id' of its lead. */
    public static function calls(array $leads): array {
        $out = [];
        foreach ($leads as $id => $l) foreach ($l['hist'] as $e) if ($e['k'] === 'call') $out[] = $e + ['id' => $id, 'name' => $l['name'], 'phone' => $l['phone']];
        usort($out, fn($a, $b) => $b['t'] <=> $a['t']);
        return $out;
    }

    /** Stores an uploaded recording. Returns its file name, '' when nothing was sent, or null when it is not audio. */
    public function recording(array $f): ?string {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK || !isset(self::AUDIO[$ext])) return null;
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!preg_match('~^(audio/|video/(webm|mp4|3gpp)$|application/(ogg|octet-stream)$)~', $mime)) return null;
        $dir = "$this->storage/calls";
        if (!is_dir($dir)) mkdir($dir, 0700, true);
        $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . ".$ext";
        return move_uploaded_file($f['tmp_name'], "$dir/$name") ? $name : null;
    }

    /** Which of the three days a project is on: 1..3, 4 = late. */
    public static function day(string $start): int {
        return max(1, min(4, 1 + (int) floor((strtotime('today') - strtotime($start)) / 86400)));
    }

    /** Sends a text to the owner's Telegram; the token comes from storage/telegram.json. Returns '' or the reason it failed. */
    public static function telegram(string $storage, string $text): string {
        $cfg = json_decode((string) @file_get_contents("$storage/telegram.json"), true);
        if (empty($cfg['token']) || empty($cfg['chat'])) return 'Бот не подключён';
        $ch = curl_init('https://api.telegram.org/bot' . rawurlencode((string) $cfg['token']) . '/sendMessage');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => ['chat_id' => (string) $cfg['chat'], 'text' => $text],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        $r = json_decode((string) curl_exec($ch), true);
        return !empty($r['ok']) ? '' : (string) ($r['description'] ?? 'Telegram не ответил');
    }
}
