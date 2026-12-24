<?php
/** Journal of calls over all leads. */
$calls = Crm::calls($leads);
$again = [];
foreach ($leads as $id => $l) { $c = array_filter($l['hist'], fn($e) => $e['k'] === 'call'); $last = end($c); if ($last && in_array($last['res'], ['no', 'later'], true) && !in_array($l['stage'], ['done', 'lost'], true)) $again[$id] = [$l, $last]; }
$fr = get('res');
$fd = get('dir');
$rec = get('rec1') === '1';
$list = array_filter($calls, fn($e) => ($fr === '' || $e['res'] === $fr) && ($fd === '' || $e['dir'] === $fd) && (!$rec || !empty($e['rec'])));
$month = array_filter($calls, fn($e) => $e['t'] >= strtotime('first day of this month midnight'));
$ok = count(array_filter($month, fn($e) => $e['res'] === 'ok'));
?>
<header class="top"><h1>Звонки</h1><button type="button" class="b lime js-open" data-d="newcall">Отметить звонок</button></header>
<?php if ($month): ?><p class="sent">В этом месяце <b><?= plural(count($month), 'звонок', 'звонка', 'звонков') ?></b>, поговорили в <b><?= $ok ?></b>, всего <b><?= array_sum(array_column($month, 'min')) ?> мин</b>.</p><?php endif; ?>
<?php if (!$calls): ?><p class="empty">Звонков пока нет. Нажмите «Отметить звонок»: разговор можно записать прямо здесь через микрофон или приложить файл с телефона. Он сохранится в карточке клиента.</p><?php endif; ?>
<?php if ($again): ?><section class="due"><h2>Перезвонить</h2><ul><?php foreach ($again as $id => [$l, $e]): ?><li><a href="/admin/?p=lead&amp;id=<?= $id ?>"><b><?= h($l['name'] ?: $l['phone']) ?></b><?= mb_strtolower(Crm::RESULTS[$e['res']]) ?>, <?= h(when($e['t'])) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if ($calls): ?><form class="filt js-auto"><input type="hidden" name="p" value="calls"><select name="dir" aria-label="Направление"><?= options(['' => 'Все звонки', 'in' => 'Входящие', 'out' => 'Исходящие'], $fd) ?></select><select name="res" aria-label="Итог"><?= options(['' => 'Любой итог'] + Crm::RESULTS, $fr) ?></select><label><input type="checkbox" name="rec1" value="1"<?= $rec ? ' checked' : '' ?>>Только с записью</label></form><?php if (!$list): ?><p class="empty">Таких звонков нет.</p><?php endif; ?><?php endif; ?>
<ol class="calls"><?php foreach (array_slice($list, 0, 200) as $e): ?><li><time><?= h(when($e['t'])) ?></time><div><a href="/admin/?p=lead&amp;id=<?= $e['id'] ?>"><b><?= h($e['name'] ?: $e['phone']) ?></b></a><span><?= h($e['phone']) ?></span></div>
  <div><?= $e['dir'] === 'in' ? 'Входящий' : 'Исходящий' ?>, <span class="r-<?= $e['res'] ?>"><?= mb_strtolower(Crm::RESULTS[$e['res']]) ?></span><?= $e['min'] ? ", {$e['min']} мин" : '' ?><?php if ($e['text'] !== ''): ?><p><?= nl2br(h($e['text'])) ?></p><?php endif; ?></div><?= player($e) ?></li><?php endforeach; ?></ol>
<dialog id="newcall"><form method="post" enctype="multipart/form-data"><h2>Звонок</h2><?= csrf() ?><input type="hidden" name="a" value="newcall">
  <div class="row"><label>Телефон<input name="phone" type="tel" value="+998 " required></label><label>Имя, если клиент новый<input name="name" maxlength="60"></label></div><?= call_fields() ?>
  <p class="acts"><button class="b lime">Сохранить звонок</button><button type="button" class="b js-close">Отмена</button></p></form></dialog>
