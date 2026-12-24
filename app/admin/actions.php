<?php
/** POST actions of a signed-in admin (csrf already checked in admin.php). Every branch ends with a redirect. */
$id = post('id');
$back = "p=lead&id=$id";
$gone = function () { flash('Этой заявки уже нет', true); go(); };
// One call of a lead: fields shared by the lead page and the calls page.
$call = function () use ($C): array {
    $rec = $C->recording($_FILES['rec'] ?? []);
    if ($rec === null) flash('Звонок сохранён без записи: файл не похож на аудио или слишком большой', true);
    return ['k' => 'call', 'dir' => post('dir') === 'in' ? 'in' : 'out', 'res' => pick('res', Crm::RESULTS), 'min' => min(999, num('min')), 'text' => post('text', 1000)] + ($rec ? ['rec' => $rec] : []);
};
switch ($a) {
    case 'logout': $A->logout(); go();
    case 'stage':
        $C->change($id, ['stage' => pick('stage', Crm::STAGES)]) || $gone();
        if (post('js')) { http_response_code(204); exit; }
        go($back);
    case 'save':
        $phone = Lead::phone(post('phone'));
        if ($phone === null) { flash('Телефон: +998 и 9 цифр', true); go($back); }
        $C->change($id, ['name' => post('name', 60), 'phone' => $phone, 'sum' => num('sum'), 'start' => preg_match('~^\d{4}-\d{2}-\d{2}$~', post('start')) ? post('start') : '']) || $gone();
        flash('Сохранено');
        go($back);
    case 'next':
        $t = (int) strtotime(post('next'));
        $C->change($id, ['next' => $t], ['k' => 'edit', 'text' => $t ? 'Напомнить ' . when($t) : 'Напоминание снято']) || $gone();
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
        if ($phone === null) { flash('Телефон: +998 и 9 цифр', true); go($a === 'new' ? '' : 'p=calls'); }
        $e = $a === 'newcall' ? $call() : null;
        $id = $e ? (string) array_key_first(array_filter($C->leads(), fn($l) => $l['phone'] === $phone && $l['stage'] !== 'lost')) : '';
        if ($id === '') $id = $C->add(['name' => post('name', 60), 'phone' => $phone, 'note' => $e ? '' : post('note', 500), 'from' => $e ? 'Звонок' : (post('from', 40) ?: 'Добавлена вручную'), 'lang' => post('lang') === 'uz' ? 'uz' : 'ru'], $e ? 'Заявка со звонка' : 'Добавлена вручную');
        if ($e) $C->change($id, $e['res'] === 'ok' && $C->leads()[$id]['stage'] === 'new' ? ['stage' => 'talk'] : [], $e);
        go("p=lead&id=$id");
    case 'delete':
        $C->delete($id);
        flash('Заявка удалена');
        go();
    case 'ad':
        $slug = strtolower(post('slug', 40));
        $path = (string) parse_url(post('land'), PHP_URL_PATH);
        if (post('name') === '' || !preg_match('~^[a-z0-9_-]{2,40}$~', $slug) || !preg_match('~^/[a-z0-9/-]*$~', $path)) { flash('Нужны название и метка: латиница, цифры, дефис', true); go('p=ads'); }
        $row = ['name' => post('name', 80), 'on' => pick('on', Crm::PLATFORMS), 'land' => $path, 'budget' => num('budget'), 'spent' => num('spent')];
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
