<?php
/** Board of leads by stage. */
$q = is_string($_GET['q'] ?? null) ? mb_strtolower(trim($_GET['q'])) : '';
$qd = preg_replace('~\D~', '', $q);
$show = $q === '' ? $leads : array_filter($leads, fn($l) => str_contains(mb_strtolower($l['name'] . ' ' . $l['note']), $q) || (strlen($qd) > 3 && str_contains($l['phone'], $qd)));
$srcs = array_count_values(array_map('from', $leads));
arsort($srcs);
$src = get('src');
if ($src !== '') $show = array_filter($show, fn($l) => from($l) === $src);
$by = array_fill_keys(array_keys(Crm::STAGES), []);
foreach ($show as $id => $l) $by[$l['stage']][$id] = $l;
?>
<header class="top"><h1>Заявки</h1>
  <form class="find js-auto" role="search"><input type="hidden" name="p" value="leads"><select name="src" aria-label="Источник"><option value="">Все источники</option><?php foreach ($srcs as $k => $n) echo '<option value="' . h((string) $k) . '"' . ((string) $k === $src ? ' selected' : '') . '>' . h("$k, $n") . '</option>'; ?></select><input type="search" name="q" value="<?= h($q) ?>" placeholder="Имя, телефон, комментарий" aria-label="Поиск по заявкам"></form>
  <a class="b" href="/admin/?csv=1">Скачать для Excel</a>
  <button type="button" class="b lime js-open" data-d="new">Добавить заявку</button></header>
<?php if (!$leads): ?><p class="empty">Заявок пока нет. Они появятся здесь сразу, как только кто-то заполнит форму на сайте. Заявку со звонка или из Instagram добавьте сами.</p>
<?php elseif (!$show): ?><p class="empty">По этому поиску ничего нет. <a href="/admin/?p=leads">Показать все</a></p><?php endif; ?>
<div class="tabs js-tabs" role="tablist"><?php foreach (Crm::STAGES as $s => $n): ?><button type="button" role="tab" data-s="<?= $s ?>"><?= $n ?> <span><?= count($by[$s]) ?></span></button><?php endforeach; ?></div>
<div class="board js-board" data-csrf="<?= h($A->csrf()) ?>">
<?php foreach (Crm::STAGES as $s => $n): $total = array_sum(array_column($by[$s], 'sum')); ?>
  <section class="col" data-s="<?= $s ?>"><h2><?= $n ?> <span><?= count($by[$s]) ?></span></h2><p class="col__s"><?= sum($total) ?></p>
  <?php foreach (array_slice($by[$s], 0, 60, true) as $id => $l): ?>
    <a class="card" href="/admin/?p=lead&amp;id=<?= $id ?>" draggable="true" data-id="<?= $id ?>"><b><?= h($l['name'] ?: 'Без имени') ?></b><span><?= h($l['phone']) ?></span>
      <?php if ($l['note'] !== ''): ?><p><?= h(mb_strimwidth($l['note'], 0, 90, '…')) ?></p><?php endif; ?>
      <?php if ($s === 'work' && $l['start'] !== ''): ?><?= d3($l['start']) ?><?php endif; ?>
      <?php if ($l['next'] && $s !== 'done'): ?><p<?= $l['next'] < time() ? ' class="hot"' : '' ?>><?= h(($l['todo'] ?: 'Связаться') . ' ' . when($l['next'])) ?></p><?php endif; ?>
      <?php if ($s === 'done' && $l['sum'] > Crm::paid($l)): ?><p class="hot">Долг <?= sum($l['sum'] - Crm::paid($l)) ?></p><?php endif; ?>
      <?php if ($s === 'lost' && $l['why'] !== ''): ?><p><?= Crm::WHY[$l['why']] ?></p><?php endif; ?>
      <small><span><?= h(from($l)) ?></span><span<?= $s === 'new' && time() - $l['at'] > 900 ? ' class="hot"' : '' ?>><?= $s === 'new' ? (time() - $l['at'] < 60 ? '' : 'ждёт ') . ago($l['at']) : ($l['sum'] ? sum($l['sum']) : h(when($l['at']))) ?></span></small></a>
  <?php endforeach; ?>
  <?php if (count($by[$s]) > 60): ?><p class="col__s">Показаны последние 60, остальные найдёт поиск</p><?php endif; ?></section>
<?php endforeach; ?>
</div>
<dialog id="new"><form method="post"><h2>Новая заявка</h2><?= csrf() ?><input type="hidden" name="a" value="new">
  <label>Телефон<input name="phone" type="tel" value="+998 " required></label><label>Имя<input name="name" maxlength="60"></label>
  <div class="row"><label>Откуда<select name="from"><?php foreach (['Звонок', 'Instagram', 'Telegram', 'Рекомендация', 'OLX', 'Другое'] as $x) echo "<option>$x</option>"; ?></select></label><label>Язык<select name="lang"><?= options(['uz' => 'Узбекский', 'ru' => 'Русский']) ?></select></label></div>
  <label>Что нужно<textarea name="note" rows="3" maxlength="500"></textarea></label>
  <p class="acts"><button class="b lime">Добавить заявку</button><button type="button" class="b js-close">Отмена</button></p></form></dialog>
