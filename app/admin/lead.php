<?php
/** One lead: contacts and actions on the left, its whole story on the right. */
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$l = $leads[$id] ?? null;
if (!$l) { echo '<p class="empty">Этой заявки нет, возможно, её удалили. <a href="/admin/?p=leads">Все заявки</a></p>'; return; }
$ru = $i18n['ru'];
$twins = array_filter($leads, fn($x, $k) => $k !== $id && $x['phone'] === $l['phone'], ARRAY_FILTER_USE_BOTH);
$visit = $l['sid'] !== '' ? ((new Visits("$st/visits"))->sessions(min(Visits::KEEP, 2 + intdiv(time() - $l['at'], 86400)))[$l['sid']] ?? null) : null;
$events = $l['hist'];
foreach ($events as $n => &$e) $e['n'] = $n;
unset($e);
usort($events, fn($a, $b) => [$b['t'], $b['n']] <=> [$a['t'], $a['n']]);
$paid = Crm::paid($l);
$mine = $C->read('texts');
$fill = ['{name}' => $l['name'], '{price}' => sum(max(0, ($l['sum'] ?: $config['price']) - $paid) ?: $config['price']), '{date}' => $l['until'] !== '' ? date('d.m.Y', strtotime($l['until'])) : '', '{domain}' => $l['domain']];
$dig = substr($l['phone'], 1);
$form = fn($a) => csrf() . '<input type="hidden" name="a" value="' . $a . '"><input type="hidden" name="id" value="' . h($id) . '">';
?>
<header class="top"><h1><?= h($l['name'] ?: $l['phone']) ?></h1><a class="b" href="/admin/?p=leads">Все заявки</a></header>
<form method="post" class="steps js-auto"><?= $form('stage') ?><?php foreach (Crm::STAGES as $s => $n): ?><button name="stage" value="<?= $s ?>"<?= $s === $l['stage'] ? ' aria-current="true"' : '' ?>><?= $n ?></button><?php endforeach; ?></form>
<?php if ($l['stage'] === 'lost'): ?><form method="post" class="p js-auto"><h2>Почему отказался</h2><?= $form('why') ?><div class="chips"><?php foreach (Crm::WHY as $k => $n): ?><button name="why" value="<?= $k ?>"<?= $k === $l['why'] ? ' aria-current="true"' : '' ?>><?= $n ?></button><?php endforeach; ?></div></form><?php endif; ?>
<?php if ($l['stage'] === 'work'): ?><form method="post" class="p js-plan"><header class="ph"><h2>План трёх дней</h2><?= $l['start'] !== '' ? d3($l['start']) : '' ?></header><?= $form('plan') ?><div class="plan"><?php foreach (Crm::PLAN as $d => $list): ?><fieldset><legend><?= $d ?>-й день</legend><?php foreach ($list as $k => $n): ?><label><input type="checkbox" name="plan[]" value="<?= $k ?>"<?= in_array($k, $l['plan'], true) ? ' checked' : '' ?>><?= $n ?></label><?php endforeach; ?></fieldset><?php endforeach; ?></div></form><?php endif; ?>
<div class="g">
<section class="p s4"><h2>Клиент</h2>
  <p class="talk"><a class="b lime" href="tel:<?= h($l['phone']) ?>">Позвонить <?= h($l['phone']) ?></a><a class="b" href="https://t.me/+<?= $dig ?>" target="_blank" rel="noopener">Telegram</a><a class="b" href="https://wa.me/<?= $dig ?>" target="_blank" rel="noopener">WhatsApp</a></p>
  <dl class="nums three"><div><dt>Сумма</dt><dd><?= $l['sum'] ? short($l['sum']) : '0' ?></dd></div><div><dt>Оплачено</dt><dd><?= short($paid) ?></dd></div><div><dt>Осталось</dt><dd<?= $l['stage'] === 'done' && $l['sum'] > $paid ? ' class="hot"' : '' ?>><?= short(max(0, $l['sum'] - $paid)) ?></dd></div></dl>
  <dl class="facts">
    <?php foreach (['Пришла' => when($l['at']), 'Откуда' => from($l), 'Кампания' => $l['src']['utm']['utm_campaign'] ?? '', 'Объявление' => $l['src']['utm']['utm_content'] ?? '', 'Запрос' => $l['src']['utm']['utm_term'] ?? '', 'Первая страница' => $l['src']['land'] ?? '', 'Язык' => $l['lang'] === 'ru' ? 'Русский' : 'Узбекский',
        'Бизнес' => $ru['bf_biz'][$l['biz']] ?? $l['biz'], 'Нужно' => implode(', ', array_map(fn($x) => $ru['bf_need'][$x] ?? $x, $l['need'])), 'Сейчас есть' => $ru['bf_has'][$l['has']] ?? $l['has'], 'Когда' => $ru['bf_when'][$l['when']] ?? $l['when'], 'Комментарий' => $l['note']] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= h($v) ?></dd></div><?php endif; endforeach; ?>
    <?php if ($twins): ?><div><dt>Обращался раньше</dt><dd><?php foreach ($twins as $k => $x): ?><a href="/admin/?p=lead&amp;id=<?= $k ?>"><?= h(when($x['at'])) ?></a> <?php endforeach; ?></dd></div><?php endif; ?>
  </dl>
  <form method="post" class="del js-sure" data-q="Удалить заявку, её историю и записи звонков? Вернуть их будет нельзя."><?= $form('delete') ?><button>Удалить заявку</button></form>
</section>
<section class="p s4 acc"><h2>Действия</h2>
  <details name="act" open><summary>Написать клиенту</summary><section class="js-msg" data-phone="<?= $dig ?>" data-csrf="<?= h($A->csrf()) ?>" data-id="<?= h($id) ?>">
    <div class="row"><label>Сообщение<select class="js-t"><?php foreach (require __DIR__ . '/texts.php' as $k => $x) echo '<option value="' . $k . '" data-uz="' . h(strtr(($mine["$k-uz"] ?? '') ?: $x[1], $fill)) . '" data-ru="' . h(strtr(($mine["$k-ru"] ?? '') ?: $x[2], $fill)) . '">' . $x[0] . '</option>'; ?></select></label><label>Язык<select class="js-l"><?= options(['uz' => 'Узбекский', 'ru' => 'Русский'], $l['lang']) ?></select></label></div>
    <label>Текст<textarea rows="4" class="js-x"></textarea></label>
    <p class="acts"><button type="button" class="b" data-to="tg">Telegram</button><button type="button" class="b" data-to="wa">WhatsApp</button><button type="button" class="b" data-to="copy">Скопировать</button></p></section></details>
  <details name="act"><summary>Напомнить</summary><form method="post"><?= $form('next') ?><div class="row"><label>Что сделать<input name="todo" value="<?= h($l['todo']) ?>" maxlength="100" placeholder="Позвонить, отправить пример"></label><label>Дата и время<input type="datetime-local" name="next" value="<?= $l['next'] ? date('Y-m-d\TH:i', $l['next']) : '' ?>"></label></div>
    <p class="acts"><?php foreach (['Через час' => date('Y-m-d H:i', time() + 3600), 'Завтра в 10:00' => date('Y-m-d 10:00', strtotime('tomorrow')), 'Через 3 дня' => date('Y-m-d 10:00', strtotime('+3 days'))] as $n => $v): ?><button type="button" class="b js-set" data-v="<?= str_replace(' ', 'T', $v) ?>"><?= $n ?></button><?php endforeach; ?><button class="b lime">Напомнить</button></p></form></details>
  <details name="act"><summary>Отметить звонок</summary><form method="post" enctype="multipart/form-data"><?= $form('call') ?><?= call_fields() ?><p class="acts"><button class="b lime">Сохранить звонок</button></p></form></details>
  <details name="act"><summary>Записать оплату</summary><form method="post"><p><?= $paid ? 'Оплачено ' . sum($paid) : 'Оплат пока не было' ?><?= $l['sum'] > $paid ? ', осталось ' . sum($l['sum'] - $paid) : ($paid ? ', долга нет' : '') ?></p><?= $form('pay') ?><div class="row"><label>Сумма, сум<input name="paysum" inputmode="numeric" required placeholder="<?= number_format(max(0, $l['sum'] - $paid) ?: $config['price'], 0, '', ' ') ?>"></label><label>Как заплатили<select name="how"><?= options(Crm::PAY) ?></select></label><label>Когда<input type="date" name="on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label></div><p class="acts"><button class="b">Записать оплату</button></p></form></details>
  <details name="act"><summary>Добавить заметку</summary><form method="post"><?= $form('note') ?><label class="vh" for="nt">Текст заметки</label><textarea id="nt" name="text" rows="2" maxlength="2000" required placeholder="Что важно помнить об этом клиенте"></textarea><p class="acts"><button class="b">Добавить заметку</button></p></form></details>
  <details name="act"><summary>Изменить данные</summary><form method="post"><?= $form('save') ?><div class="row"><label>Имя<input name="name" value="<?= h($l['name']) ?>" maxlength="60"></label><label>Телефон<input name="phone" type="tel" value="<?= h($l['phone']) ?>" required></label></div>
    <div class="row"><label>Сумма, сум<input name="sum" inputmode="numeric" value="<?= $l['sum'] ? number_format($l['sum'], 0, '', ' ') : '' ?>" placeholder="599 000"></label><label>Первый день работы<input type="date" name="start" value="<?= h($l['start']) ?>"></label></div>
    <div class="row"><label>Домен<input name="domain" value="<?= h($l['domain']) ?>" maxlength="80" placeholder="kafe.uz"></label><label>Домен и хостинг оплачены до<input type="date" name="until" value="<?= h($l['until']) ?>"></label></div><p class="acts"><button class="b">Сохранить</button></p></form></details>
</section>
<section class="p s4"><h2>История</h2>
  <ol class="hist"><?php foreach ($events as $i => $e): ?><?= $i === 8 ? '</ol><details class="more"><summary>Показать всю историю</summary><ol class="hist">' : '' ?><li class="is-<?= h($e['k']) ?>"><time><?= h(when($e['t'])) ?></time>
    <?php if ($e['k'] === 'call'): ?><b><?= $e['dir'] === 'in' ? 'Входящий звонок' : 'Исходящий звонок' ?>: <?= mb_strtolower(Crm::RESULTS[$e['res']]) ?><?= $e['min'] ? ", {$e['min']} мин" : '' ?></b><?php endif; ?>
    <?php if (($e['text'] ?? '') !== ''): ?><p><?= nl2br(h($e['text'])) ?></p><?php endif; ?><?= player($e) ?><?php if (in_array($e['k'], ['note', 'call', 'pay', 'msg'], true)): ?><form method="post" class="js-sure" data-q="Удалить эту запись из истории?"><?= $form('forget') ?><input type="hidden" name="n" value="<?= $e['n'] ?>"><input type="hidden" name="t" value="<?= $e['t'] ?>"><button>Удалить</button></form><?php endif; ?></li><?php endforeach; ?></ol><?= count($events) > 8 ? '</details>' : '' ?>
  <?php if ($visit): ?><details class="more"><summary>Что смотрел на сайте</summary><?php require __DIR__ . '/path.php'; ?></details><?php endif; ?></section>
</div>
