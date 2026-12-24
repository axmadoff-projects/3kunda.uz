<?php
/** POST actions of a signed-in admin (csrf already checked in admin.php). Every branch ends with a redirect. */
$id = post('id');
$back = "p=lead&id=$id";
$gone = function () { flash('Этой заявки уже нет', true); go('p=leads'); };
// One call of a lead: fields shared by the lead page and the calls page.
$call = function () use ($C): array {
    $rec = $C->recording($_FILES['rec'] ?? []);
    if ($rec === null) flash('Звонок сохранён без записи: файл не похож на аудио или слишком большой', true);
    return ['k' => 'call', 'dir' => post('dir') === 'in' ? 'in' : 'out', 'res' => pick('res', Crm::RESULTS), 'min' => min(999, num('min')), 'text' => post('text', 1000)] + ($rec ? ['rec' => $rec] : []);
};
$day = fn(string $k): string => preg_match('~^(\d{4})-(\d\d)-(\d\d)$~', post($k), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $m[0] : '';
switch ($a) {
    case 'logout': $A->logout(); go();
    case 'stage':
        $s = pick('stage', Crm::STAGES);
        $C->change($id, ['stage' => $s] + ($s === 'lost' && isset(Crm::WHY[post('why')]) ? ['why' => post('why')] : [])) || $gone();
        if (post('js')) { http_response_code(204); exit; }
        go($back);
    case 'save':
        $phone = Lead::phone(post('phone'));
        if ($phone === null) { flash('Телефон: +998 и 9 цифр', true); go($back); }
        $C->change($id, ['name' => post('name', 60), 'phone' => $phone, 'sum' => num('sum'), 'start' => $day('start'), 'until' => $day('until'), 'domain' => preg_replace('~^https?://|/.*$~', '', strtolower(post('domain', 80)))]) || $gone();
        flash('Сохранено');
        go($back);
    case 'next':
        $t = (int) strtotime(post('next'));
        $todo = $t ? post('todo', 100) : '';
        $C->change($id, ['next' => $t, 'todo' => $todo], ['k' => 'edit', 'text' => $t ? 'Напомнить ' . when($t) . ($todo !== '' ? ': ' . $todo : '') : 'Напоминание снято']) || $gone();
        go($back);
    case 'note':
        if (($x = post('text', 2000)) !== '') $C->change($id, [], ['k' => 'note', 'text' => $x]) || $gone();
        go($back);
    case 'call':
        $e = $call();
        $old = $C->leads()[$id] ?? $gone();
        $C->change($id, $old['stage'] === 'new' && $e['res'] === 'ok' ? ['stage' => 'talk'] : [], $e);
        go($back);
    case 'newcall': // a call with a number: goes to its lead, or makes a new one
    case 'new':
        $phone = Lead::phone(post('phone'));
        if ($phone === null) { flash('Телефон: +998 и 9 цифр', true); go($a === 'new' ? 'p=leads' : 'p=calls'); }
        $e = $a === 'newcall' ? $call() : null;
        $id = $e ? (string) array_key_first(array_filter($C->leads(), fn($l) => $l['phone'] === $phone && $l['stage'] !== 'lost')) : '';
        if ($id === '') $id = $C->add(['name' => post('name', 60), 'phone' => $phone, 'note' => $e ? '' : post('note', 500), 'from' => $e ? 'Звонок' : (post('from', 40) ?: 'Добавлена вручную'), 'lang' => post('lang') === 'uz' ? 'uz' : 'ru'], $e ? 'Заявка со звонка' : 'Добавлена вручную');
        if ($e) $C->change($id, $e['res'] === 'ok' && $C->leads()[$id]['stage'] === 'new' ? ['stage' => 'talk'] : [], $e);
        go("p=lead&id=$id");
    case 'why':
        $C->change($id, ['why' => pick('why', Crm::WHY)]) || $gone();
        go($back);
    case 'pay':
        $n = num('paysum');
        $how = pick('how', Crm::PAY);
        $t = $day('on') === date('Y-m-d') || $day('on') === '' ? time() : (int) strtotime($day('on') . ' 12:00');
        if (!$n) { flash('Напишите сумму оплаты', true); go($back); }
        $l = $C->leads()[$id] ?? $gone();
        $pid = bin2hex(random_bytes(4));
        $C->change($id, ['pays' => [...$l['pays'], ['id' => $pid, 't' => $t, 'sum' => $n, 'how' => $how]], 'sum' => max($l['sum'] ?: $config['price'], Crm::paid($l) + $n)], ['k' => 'pay', 'pid' => $pid, 'text' => 'Оплата ' . sum($n) . ', ' . mb_strtolower(Crm::PAY[$how]) . ($t < strtotime('today') ? ', ' . date('d.m.Y', $t) : '')]);
        go($back);
    case 'plan':
        $C->change($id, ['plan' => array_values(array_intersect(array_merge(...array_map('array_keys', Crm::PLAN)), (array) ($_POST['plan'] ?? [])))]) || $gone();
        if (post('js')) { http_response_code(204); exit; }
        go($back);
    case 'msg':
        $C->change($id, [], ['k' => 'msg', 'text' => 'Отправили сообщение: ' . post('text', 100)]) || $gone();
        http_response_code(204);
        exit;
    case 'forget':
        flash($C->forget($id, num('n'), num('t')) ? 'Запись удалена из истории' : 'Этой записи уже нет');
        go($back);
    case 'delete':
        $C->delete($id);
        flash('Заявка удалена');
        go('p=leads');
    case 'ad':
        $slug = strtolower(post('slug', 40));
        $path = (string) parse_url(post('land'), PHP_URL_PATH);
        if (post('name') === '' || !preg_match('~^[a-z0-9_-]{2,40}$~', $slug) || !preg_match('~^/[a-z0-9/-]*$~', $path)) { flash('Нужны название и метка: латиница, цифры, дефис', true); go('p=ads'); }
        $row = ['name' => post('name', 80), 'on' => pick('on', Crm::PLATFORMS), 'land' => $path, 'budget' => num('budget'), 'spent' => num('spent'), 'off' => post('off') === '1', 'vars' => array_slice(array_values(array_unique(preg_split('~[^a-z0-9_-]+~', strtolower(post('vars', 200)), -1, PREG_SPLIT_NO_EMPTY))), 0, 8)];
        $was = post('was');
        $ok = $C->update('ads', function (&$d) use ($slug, $was, $row) {
            if ($was === '' && isset($d[$slug])) return false;
            $key = $was !== '' ? $was : $slug; // the tag never changes: links already placed in ads carry it
            if ($was !== '' && !isset($d[$was])) return false;
            $d[$key] = $row + ($d[$key] ?? ['at' => time()]);
            return true;
        });
        flash($ok ? 'Кампания сохранена' : 'Кампания с такой меткой уже есть', !$ok);
        go('p=ads');
    case 'cost':
        $on = $day('on') ?: date('Y-m-d');
        $n = num('cost');
        $ok = $C->update('ads', function (&$d) use ($on, $n) {
            if (!isset($d[$k = post('was')])) return false;
            $d[$k]['costs'][$on] = $n;
            if (!$n) unset($d[$k]['costs'][$on]);
            return true;
        });
        flash($ok ? 'Расход за ' . date('d.m', strtotime($on)) . ' записан' : 'Этой кампании уже нет', !$ok);
        go('p=ads');
    case 'addel':
        $C->update('ads', function (&$d) { unset($d[post('was')]); });
        flash('Кампания удалена. Её заявки и посещения остались');
        go('p=ads');
    case 'counters':
        $bad = [];
        $set = [];
        foreach (['google' => ['Google', '~^(AW|G|GT)-[A-Z0-9]{5,20}$~i'], 'label' => ['Метка конверсии Google', '~^[\w-]{5,40}$~'], 'meta' => ['Meta Pixel', '~^\d{10,20}$~'], 'yandex' => ['Метрика', '~^\d{5,12}$~'], 'tiktok' => ['TikTok Pixel', '~^[A-Z0-9]{15,30}$~']] as $k => [$n, $re]) {
            $v = post($k, 60);
            if ($v === '' || preg_match($re, $v)) $set[$k] = $k === 'google' ? strtoupper($v) : $v; else $bad[] = $n;
        }
        if ($bad) flash('Не похоже на номер: ' . implode(', ', $bad) . '. Ничего не сохранено', true);
        else { $C->update('counters', function (&$d) use ($set) { $d = $set; }); flash('Счётчики сохранены и уже работают на сайте'); }
        go('p=ads');
    case 'site':
        $phone = Lead::phone(post('phone'));
        $nick = preg_replace('~^(https?://)?(t\.me/|@)?~', '', post('tg', 60));
        $open = post('open') === '1';
        if ($phone === null || $phone === '+998000000000') { flash('Впишите настоящий телефон: +998 и 9 цифр', true); go('p=settings'); }
        if ($nick !== '' && !preg_match('~^\w{4,40}$~', $nick)) { flash('Telegram: имя пользователя, например @kunda3', true); go('p=settings'); }
        $C->update('site', function (&$d) use ($phone, $nick, $open) { $d = ['phone' => preg_replace('~^(\+998)(\d\d)(\d{3})(\d\d)(\d\d)$~', '$1 $2 $3 $4 $5', $phone), 'telegram' => $nick === '' ? '' : "https://t.me/$nick", 'open' => $open]; });
        $told = '';
        if ($open && $config['gate_pin'] !== '') { require __DIR__ . '/../indexnow.php'; $told = indexnow($config['url']) ? '. Яндекс и Bing получили список страниц' : '. Яндексу список страниц отправить не удалось, он найдёт сайт сам'; }
        flash(($open ? 'Сохранено, сайт открыт для всех' : 'Сохранено, сайт закрыт PIN-кодом') . $told);
        go('p=settings');
    case 'texts':
        $C->update('texts', function (&$d) { foreach (array_keys(require __DIR__ . '/texts.php') as $k) foreach (['uz', 'ru'] as $l) $d["$k-$l"] = post("$k-$l", 700); });
        flash('Тексты сообщений сохранены');
        go('p=settings');
    case 'password':
        $new = (string) ($_POST['new'] ?? '');
        $r = $A->login((string) ($_POST['old'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($r !== true) flash('Старый пароль: ' . $r, true);
        elseif (mb_strlen($new) < 10) flash('Новый пароль короче 10 знаков, ничего не изменилось', true);
        else { file_put_contents("$st/admin.json", json_encode(['hash' => password_hash($new, PASSWORD_DEFAULT), 'set_at' => date(DATE_ATOM)]), LOCK_EX); flash('Пароль изменён'); }
        go('p=settings');
    case 'backup': require __DIR__ . '/backup.php'; exit;
    case 'telegram':
        $f = "$st/telegram.json";
        $old = (array) json_decode((string) @file_get_contents($f), true);
        $tok = post('token', 100) ?: ($old['token'] ?? '');
        if (!preg_match('~^\d{6,12}:[\w-]{30,50}$~', $tok) || !preg_match('~^(-?\d{5,20}|@\w{4,40})$~', post('chat'))) { flash('Проверьте токен бота и номер чата', true); go('p=settings'); }
        file_put_contents($f, json_encode(['token' => $tok, 'chat' => post('chat')]), LOCK_EX);
        chmod($f, 0600);
        $e = Crm::telegram($st, 'Админ-панель 3kunda подключена. Сюда будут приходить заявки и напоминания.');
        flash($e === '' ? 'Готово, проверочное сообщение отправлено в Telegram' : "Сохранено, но сообщение не ушло: $e", $e !== '');
        go('p=settings');
}
go();
