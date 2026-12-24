<?php
declare(strict_types=1);

/**
 * Leads, calls and ad campaigns of the admin panel, as JSON files in storage/crm/ (every write under a lock).
 * shortcut: the whole lead list is one file, move to a database past ~5 000 leads.
 */
final class Crm {
    const STAGES = ['new' => 'Новая', 'talk' => 'Общаемся', 'deal' => 'Договорились', 'work' => 'Делаем', 'done' => 'Сдано', 'lost' => 'Отказ'];
    const RESULTS = ['ok' => 'Поговорили', 'no' => 'Не ответил', 'later' => 'Просит перезвонить', 'bad' => 'Номер не работает'];
    const PLATFORMS = ['google' => 'Google', 'instagram' => 'Instagram и Facebook', 'yandex' => 'Яндекс Директ', 'telegram' => 'Telegram Ads', 'tiktok' => 'TikTok', 'other' => 'Другое'];
    const AUDIO = ['webm' => 'audio/webm', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav', 'amr' => 'audio/amr', '3gp' => 'audio/3gpp', 'aac' => 'audio/aac'];
    const PAY = ['cash' => 'Наличные', 'card' => 'Перевод на карту', 'bank' => 'Счёт', 'online' => 'Click или Payme'];
    const WHY = ['price' => 'Дорого', 'other' => 'Выбрал других', 'later' => 'Отложил', 'silent' => 'Перестал отвечать', 'notours' => 'Не наша услуга', 'spam' => 'Спам или ошибка'];
    /** What is done on each of the three days. */
    const PLAN = [1 => ['talk' => 'Поговорили о бизнесе', 'plan' => 'План страниц', 'design' => 'Дизайн показан клиенту'], 2 => ['pages' => 'Страницы на двух языках', 'panel' => 'Админ-панель', 'bot' => 'Telegram-бот и канал'], 3 => ['domain' => 'Домен, сервер, https', 'check' => 'Проверены кнопки и формы', 'ok' => 'Клиент посмотрел и принял']];
    const LEAD = ['why' => '', 'pays' => [], 'plan' => [], 'domain' => '', 'until' => '', 'doneAt' => 0, 'todo' => '', 'stage' => 'new', 'name' => '', 'phone' => '', 'lang' => 'uz', 'biz' => '', 'need' => [], 'has' => '', 'when' => '', 'note' => '', 'sum' => 0, 'next' => 0, 'start' => '', 'from' => '', 'sid' => '', 'src' => [], 'hist' => []];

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
                $old['hist'][] = ['t' => time(), 'k' => 'stage', 's' => $set['stage'], 'text' => 'Этап: ' . self::STAGES[$set['stage']] . (!empty($set['why']) ? ', ' . mb_strtolower(self::WHY[$set['why']]) : '')];
                if ($set['stage'] === 'work' && $old['start'] === '') $set += ['start' => date('Y-m-d')];
                if (in_array($set['stage'], ['done', 'lost'], true)) $set['next'] = 0;
                if ($set['stage'] === 'done') $set += ['doneAt' => time(), 'until' => $old['until'] ?: date('Y-m-d', strtotime('+1 year'))]; // the first year of domain and hosting is included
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

    public static function paid(array $l): int { return array_sum(array_column($l['pays'], 'sum')); }

    /** The furthest stage a lead has reached, 0..4 (a refused one keeps what it reached before). */
    public static function reached(array $l): int {
        $rank = ['new' => 0, 'talk' => 1, 'deal' => 2, 'work' => 3, 'done' => 4, 'lost' => 0];
        return max(array_map(fn($s) => $rank[$s] ?? 0, [$l['stage'], ...array_column($l['hist'], 's')]));
    }

    /** Seconds from the order to our first step, or null while nobody has answered. */
    public static function answered(array $l): ?int {
        foreach ($l['hist'] as $e) if (in_array($e['k'], ['call', 'stage', 'msg'], true)) return max(0, $e['t'] - $l['at']);
        return null;
    }

    /** Everything that needs the owner now: [lead id, what, details, urgent], most urgent first. */
    public static function todo(array $leads): array {
        $out = [];
        foreach ($leads as $id => $l) {
            $live = !in_array($l['stage'], ['done', 'lost'], true);
            if ($l['stage'] === 'new' && self::answered($l) === null) $out[] = [$id, 'Ответить на заявку', $l['at'], time() - $l['at'] > 900];
            if ($l['next'] && $l['next'] < strtotime('tomorrow')) $out[] = [$id, $l['todo'] ?: 'Связаться', $l['next'], $l['next'] < time()];
            if ($l['stage'] === 'work' && $l['start'] !== '' && self::day($l['start']) >= 3) $out[] = [$id, self::day($l['start']) > 3 ? 'Срок проекта прошёл' : 'Сегодня сдаём проект', strtotime($l['start'] . ' +2 days'), self::day($l['start']) > 3];
            $calls = array_filter($l['hist'], fn($e) => $e['k'] === 'call');
            $last = end($calls);
            if ($live && !$l['next'] && $last && in_array($last['res'], ['no', 'later'], true)) $out[] = [$id, 'Перезвонить', $last['t'], false];
            if ($l['stage'] === 'done' && $l['sum'] > self::paid($l)) $out[] = [$id, 'Получить оплату', $l['doneAt'] ?: $l['at'], true];
            if ($l['stage'] === 'done' && $l['until'] !== '' && strtotime($l['until']) < time() + 30 * 86400) $out[] = [$id, 'Продлить домен и хостинг', strtotime($l['until']), strtotime($l['until']) < time() + 7 * 86400];
        }
        usort($out, fn($a, $b) => [$b[3], $a[2]] <=> [$a[3], $b[2]]);
        return $out;
    }

    /** Removes one note, call or payment (the $n-th history event); a recording goes with its call. */
    public function forget(string $id, int $n, int $t): bool {
        $rec = '';
        $ok = $this->update('leads', function (&$d) use ($id, $n, $t, &$rec) {
            $e = $d[$id]['hist'][$n] ?? null;
            if (!$e || $e['t'] !== $t || !in_array($e['k'], ['note', 'call', 'pay', 'msg'], true)) return false;
            $rec = $e['rec'] ?? '';
            if ($e['k'] === 'pay') $d[$id]['pays'] = array_values(array_filter($d[$id]['pays'], fn($p) => $p['id'] !== $e['pid']));
            array_splice($d[$id]['hist'], $n, 1);
            return true;
        });
        if ($rec !== '') @unlink("$this->storage/calls/$rec");
        return $ok;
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
