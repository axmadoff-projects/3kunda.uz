<?php
/** One lead: contacts and actions on the left, its whole story on the right. */
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$l = $leads[$id] ?? null;
if (!$l) { echo '<p class="empty">Этой заявки нет, возможно, её удалили. <a href="/admin/">Все заявки</a></p>'; return; }
$ru = $i18n['ru'];
$twins = array_filter($leads, fn($x, $k) => $k !== $id && $x['phone'] === $l['phone'], ARRAY_FILTER_USE_BOTH);
$visit = $l['sid'] !== '' ? ((new Visits("$st/visits"))->sessions(min(Visits::KEEP, 2 + intdiv(time() - $l['at'], 86400)))[$l['sid']] ?? null) : null;
$events = $l['hist'];
usort($events, fn($a, $b) => $b['t'] <=> $a['t']);
$dig = substr($l['phone'], 1);
$form = fn($a) => csrf() . '<input type="hidden" name="a" value="' . $a . '"><input type="hidden" name="id" value="' . h($id) . '">';
?>
<header class="top"><h1><?= h($l['name'] ?: $l['phone']) ?></h1><a class="b" href="/admin/">Все заявки</a></header>
<form method="post" class="steps js-auto"><?= $form('stage') ?><?php foreach (Crm::STAGES as $s => $n): ?><button name="stage" value="<?= $s ?>"<?= $s === $l['stage'] ? ' aria-current="true"' : '' ?>><?= $n ?></button><?php endforeach; ?></form>
<div class="two">
<div>
  <p class="talk"><a class="b lime" href="tel:<?= h($l['phone']) ?>">Позвонить <?= h($l['phone']) ?></a><a class="b" href="https://t.me/+<?= $dig ?>" target="_blank" rel="noopener">Telegram</a><a class="b" href="https://wa.me/<?= $dig ?>" target="_blank" rel="noopener">WhatsApp</a></p>
  <?php if ($l['stage'] === 'work' && $l['start'] !== '') echo d3($l['start']); ?>
  <dl class="facts">
    <?php foreach (['Пришла' => when($l['at']), 'Откуда' => $l['from'] ?: Visits::source($l['src']), 'Кампания' => $l['src']['utm']['utm_campaign'] ?? '', 'Первая страница' => $l['src']['land'] ?? '', 'Язык' => $l['lang'] === 'ru' ? 'Русский' : 'Узбекский',
        'Бизнес' => $ru['bf_biz'][$l['biz']] ?? $l['biz'], 'Нужно' => implode(', ', array_map(fn($x) => $ru['bf_need'][$x] ?? $x, $l['need'])), 'Сейчас есть' => $ru['bf_has'][$l['has']] ?? $l['has'], 'Когда' => $ru['bf_when'][$l['when']] ?? $l['when'], 'Комментарий' => $l['note']] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= h($v) ?></dd></div><?php endif; endforeach; ?>
    <?php if ($twins): ?><div><dt>Обращался раньше</dt><dd><?php foreach ($twins as $k => $x): ?><a href="/admin/?p=lead&amp;id=<?= $k ?>"><?= h(when($x['at'])) ?></a> <?php endforeach; ?></dd></div><?php endif; ?>
  </dl>
  <form method="post" class="box"><h2>Напомнить</h2><?= $form('next') ?><div class="row"><label>Дата и время<input type="datetime-local" name="next" value="<?= $l['next'] ? date('Y-m-d\TH:i', $l['next']) : '' ?>"></label></div>
    <p class="acts"><?php foreach (['Через час' => date('Y-m-d H:i', time() + 3600), 'Завтра в 10:00' => date('Y-m-d 10:00', strtotime('tomorrow')), 'Через 3 дня' => date('Y-m-d 10:00', strtotime('+3 days'))] as $n => $v): ?><button type="button" class="b js-set" data-v="<?= str_replace(' ', 'T', $v) ?>"><?= $n ?></button><?php endforeach; ?><button class="b lime">Напомнить</button></p></form>
  <form method="post" class="box"><h2>Сделка</h2><?= $form('save') ?><div class="row"><label>Имя<input name="name" value="<?= h($l['name']) ?>" maxlength="60"></label><label>Телефон<input name="phone" type="tel" value="<?= h($l['phone']) ?>" required></label></div>
    <div class="row"><label>Сумма, сум<input name="sum" inputmode="numeric" value="<?= $l['sum'] ? number_format($l['sum'], 0, '', ' ') : '' ?>" placeholder="599 000"></label><label>Первый день работы<input type="date" name="start" value="<?= h($l['start']) ?>"></label></div><p class="acts"><button class="b">Сохранить</button></p></form>
  <form method="post" class="del js-sure" data-q="Удалить заявку, её историю и записи звонков? Вернуть их будет нельзя."><?= $form('delete') ?><button>Удалить заявку</button></form>
</div>
<div>
  <form method="post" class="box"><h2>Заметка</h2><?= $form('note') ?><label class="vh" for="nt">Текст заметки</label><textarea id="nt" name="text" rows="2" maxlength="2000" required placeholder="Что важно помнить об этом клиенте"></textarea><p class="acts"><button class="b">Добавить заметку</button></p></form>
  <details class="box"><summary>Отметить звонок</summary><form method="post" enctype="multipart/form-data"><?= $form('call') ?><?= call_fields() ?><p class="acts"><button class="b lime">Сохранить звонок</button></p></form></details>
  <h2>История</h2>
  <ol class="hist"><?php foreach ($events as $e): ?><li class="is-<?= h($e['k']) ?>"><time><?= h(when($e['t'])) ?></time>
    <?php if ($e['k'] === 'call'): ?><b><?= $e['dir'] === 'in' ? 'Входящий звонок' : 'Исходящий звонок' ?>: <?= mb_strtolower(Crm::RESULTS[$e['res']]) ?><?= $e['min'] ? ", {$e['min']} мин" : '' ?></b><?php endif; ?>
    <?php if (($e['text'] ?? '') !== ''): ?><p><?= nl2br(h($e['text'])) ?></p><?php endif; ?><?= player($e) ?></li><?php endforeach; ?></ol>
  <?php if ($visit): ?><h2>Что смотрел на сайте</h2><?php require __DIR__ . '/path.php'; ?><?php endif; ?>
</div>
</div>
