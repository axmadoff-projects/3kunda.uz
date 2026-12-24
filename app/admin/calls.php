<?php
/** Journal of calls over all leads. */
$calls = Crm::calls($leads);
$month = array_filter($calls, fn($e) => $e['t'] >= strtotime('first day of this month midnight'));
$ok = count(array_filter($month, fn($e) => $e['res'] === 'ok'));
?>
<header class="top"><h1>Звонки</h1><button type="button" class="b lime js-open" data-d="newcall">Отметить звонок</button></header>
<?php if ($month): ?><p class="sent">В этом месяце <b><?= plural(count($month), 'звонок', 'звонка', 'звонков') ?></b>, поговорили в <b><?= $ok ?></b>, всего <b><?= array_sum(array_column($month, 'min')) ?> мин</b>.</p><?php endif; ?>
<?php if (!$calls): ?><p class="empty">Звонков пока нет. Нажмите «Отметить звонок»: разговор можно записать прямо здесь через микрофон или приложить файл с телефона. Он сохранится в карточке клиента.</p><?php endif; ?>
<ol class="calls"><?php foreach (array_slice($calls, 0, 200) as $e): ?><li><time><?= h(when($e['t'])) ?></time><div><a href="/admin/?p=lead&amp;id=<?= $e['id'] ?>"><b><?= h($e['name'] ?: $e['phone']) ?></b></a><span><?= h($e['phone']) ?></span></div>
  <div><?= $e['dir'] === 'in' ? 'Входящий' : 'Исходящий' ?>, <span class="r-<?= $e['res'] ?>"><?= mb_strtolower(Crm::RESULTS[$e['res']]) ?></span><?= $e['min'] ? ", {$e['min']} мин" : '' ?><?php if ($e['text'] !== ''): ?><p><?= nl2br(h($e['text'])) ?></p><?php endif; ?></div><?= player($e) ?></li><?php endforeach; ?></ol>
<dialog id="newcall"><form method="post" enctype="multipart/form-data"><h2>Звонок</h2><?= csrf() ?><input type="hidden" name="a" value="newcall">
  <div class="row"><label>Телефон<input name="phone" type="tel" value="+998 " required></label><label>Имя, если клиент новый<input name="name" maxlength="60"></label></div><?= call_fields() ?>
  <p class="acts"><button class="b lime">Сохранить звонок</button><button type="button" class="b js-close">Отмена</button></p></form></dialog>
