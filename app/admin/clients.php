<?php
/** Everyone we made or are making a site for: domain, money, date of renewal. */
$own = array_filter($leads, fn($l) => $l['stage'] === 'work' || $l['stage'] === 'done');
uasort($own, fn($a, $b) => ($a['until'] ?: '9') <=> ($b['until'] ?: '9'));
$total = array_sum(array_map(fn($l) => Crm::paid($l), $own));
?>
<header class="top"><h1>Клиенты</h1></header>
<?php if (!$own): ?><p class="empty">Клиентов пока нет. Сюда попадают заявки на этапах «Делаем» и «Сдано», вместе с доменом и датой продления.</p><?php return; endif; ?>
<?= stats([
    ['Клиенты', count($own), 'за всё время'],
    ['Делаем сейчас', count(array_filter($own, fn($l) => $l['stage'] === 'work')), 'сайтов в работе'],
    ['Заплатили', sum($total) ?: '0', 'за всё время'],
    ['Должны', sum(array_sum(array_map(fn($l) => max(0, $l['sum'] - Crm::paid($l)), $own))) ?: '0', 'вместе с проектами в работе'],
]) ?>
<section class="p"><h2>Кому скоро продлевать</h2><table class="ads"><thead><tr><th scope="col">Клиент</th><th scope="col">Сайт</th><th scope="col">Проект</th><th scope="col">Оплачено</th><th scope="col">Осталось</th><th scope="col">Оплачен до</th><th></th></tr></thead><tbody>
<?php foreach ($own as $id => $l): $left = max(0, $l['sum'] - Crm::paid($l)); $d = $l['until'] !== '' ? (int) ceil((strtotime($l['until']) - time()) / 86400) : null; ?>
  <tr><th scope="row"><a href="/admin/?p=lead&amp;id=<?= $id ?>"><?= h($l['name'] ?: 'Без имени') ?></a><small><?= h($l['phone']) ?></small></th>
    <td data-l="Сайт"><?= $l['domain'] !== '' ? '<a href="https://' . h($l['domain']) . '" target="_blank" rel="noopener">' . h($l['domain']) . '</a>' : 'не вписан' ?></td>
    <td data-l="Проект"><?= $l['stage'] === 'work' && $l['start'] !== '' ? d3($l['start']) : ($l['doneAt'] ? 'Сдан ' . date('d.m.Y', $l['doneAt']) : Crm::STAGES[$l['stage']]) ?></td>
    <td data-l="Оплачено"><?= sum(Crm::paid($l)) ?: '0' ?></td><td data-l="Осталось"<?= $left && $l['stage'] === 'done' ? ' class="hot"' : '' ?>><?= sum($left) ?: '0' ?></td>
    <td data-l="Оплачен до"<?= $d !== null && $d < 30 ? ' class="hot"' : '' ?>><?= $d === null ? 'после сдачи' : date('d.m.Y', strtotime($l['until'])) . '<small>' . ($d < 0 ? 'просрочен' : 'ещё ' . plural($d, 'день', 'дня', 'дней')) . '</small>' ?></td>
    <td class="acts"><a class="b" href="/admin/?p=lead&amp;id=<?= $id ?>">Открыть</a></td></tr>
<?php endforeach; ?></tbody></table><p class="note">Сверху те, у кого домен закончится раньше. За месяц до даты придёт напоминание в Telegram.</p></section>
