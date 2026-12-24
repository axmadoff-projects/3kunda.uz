<?php
/** Journal of calls over all leads. */
$calls = Crm::calls($leads);
$again = [];
foreach ($leads as $id => $l) { $c = array_filter($l['hist'], fn($e) => $e['k'] === 'call'); $last = end($c); if ($last && in_array($last['res'], ['no', 'later'], true) && !in_array($l['stage'], ['done', 'lost'], true)) $again[$id] = [$l, $last]; }
$fr = get('res');
$fd = get('dir');
$rec = get('rec1') === '1';
$list = array_filter($calls, fn($e) => ($fr === '' || $e['res'] === $fr) && ($fd === '' || $e['dir'] === $fd) && (!$rec || !empty($e['rec'])));
$t0 = since(30);
$month = array_filter($calls, fn($e) => $e['t'] >= $t0);
$ok = array_filter($month, fn($e) => $e['res'] === 'ok');
?>
<header class="top"><h1>Звонки</h1><button type="button" class="b lime js-open" data-d="newcall">Отметить звонок</button></header>
<?php if (!$calls): ?><p class="empty">Звонков пока нет. Нажмите «Отметить звонок»: разговор можно записать прямо здесь через микрофон или приложить файл с телефона. Он сохранится в карточке клиента.</p><?php endif; ?>
<?php if ($calls): ?><?= stats([
    ['Звонки', count($month), 'за 30 дней'],
    ['Поговорили', count($ok), $month ? pct(count($ok), count($month)) . ' от звонков' : 'за 30 дней'],
    ['Минут разговора', array_sum(array_column($month, 'min')), 'за 30 дней'],
    ['Перезвонить', count($again), $again ? 'ждут звонка' : 'никто не ждёт'],
]) ?>
<div class="g"><?= panel(8, 'Звонки по дням', chart(spread(30, array_map(fn($e) => [$e['t'], 1], $month), array_map(fn($e) => [$e['t'], 1], $ok)), 'Все звонки', 'Поговорили')) ?>
  <section class="p s4"><h2>Перезвонить</h2><?php if (!$again): ?><p class="none">Никто не ждёт звонка</p><?php else: ?><ol class="todo"><?php foreach (array_slice($again, 0, 6, true) as $id => [$l, $e]): ?><li><a href="/admin/?p=lead&amp;id=<?= $id ?>"><b><?= h($l['name'] ?: $l['phone']) ?></b><span><?= Crm::RESULTS[$e['res']] ?></span><time><?= h(when($e['t'])) ?></time></a></li><?php endforeach; ?></ol><?php endif; ?></section></div>
<section class="p"><header class="ph"><h2>Журнал</h2><form class="filt js-auto"><input type="hidden" name="p" value="calls"><select name="dir" aria-label="Направление"><?= options(['' => 'Все звонки', 'in' => 'Входящие', 'out' => 'Исходящие'], $fd) ?></select><select name="res" aria-label="Итог"><?= options(['' => 'Любой итог'] + Crm::RESULTS, $fr) ?></select><label><input type="checkbox" name="rec1" value="1"<?= $rec ? ' checked' : '' ?>>Только с записью</label></form></header><?php if (!$list): ?><p class="none">Таких звонков нет</p><?php endif; ?>
<ol class="calls"><?php foreach (array_slice($list, 0, 200) as $e): ?><li><time><?= h(when($e['t'])) ?></time><div><a href="/admin/?p=lead&amp;id=<?= $e['id'] ?>"><b><?= h($e['name'] ?: $e['phone']) ?></b></a><span><?= h($e['phone']) ?></span></div>
  <div><?= $e['dir'] === 'in' ? 'Входящий' : 'Исходящий' ?>, <span class="r-<?= $e['res'] ?>"><?= mb_strtolower(Crm::RESULTS[$e['res']]) ?></span><?= $e['min'] ? ", {$e['min']} мин" : '' ?><?php if ($e['text'] !== ''): ?><p><?= nl2br(h($e['text'])) ?></p><?php endif; ?></div><?= player($e) ?></li><?php endforeach; ?></ol></section><?php endif; ?>
<dialog id="newcall"><form method="post" enctype="multipart/form-data"><h2>Звонок</h2><?= csrf() ?><input type="hidden" name="a" value="newcall">
  <div class="row"><label>Телефон<input name="phone" type="tel" value="+998 " required></label><label>Имя, если клиент новый<input name="name" maxlength="60"></label></div><?= call_fields() ?>
  <p class="acts"><button class="b lime">Сохранить звонок</button><button type="button" class="b js-close">Отмена</button></p></form></dialog>
