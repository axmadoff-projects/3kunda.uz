<?php
/** Summary: what to do now, then how the business goes over the chosen period. */
$PER = PERIODS + [0 => 'Всё время'];
$days = period($PER);
$t0 = since($days);
$cur = array_filter($leads, fn($l) => $l['at'] >= $t0);
$todo = Crm::todo($leads);
$pays = [];
foreach ($leads as $l) foreach ($l['pays'] as $x) $pays[] = $x;
$money = array_sum(array_column(array_filter($pays, fn($x) => $x['t'] >= $t0), 'sum'));
$debt = array_sum(array_map(fn($l) => in_array($l['stage'], ['deal', 'work', 'done'], true) ? max(0, $l['sum'] - Crm::paid($l)) : 0, $leads));
$reach = array_map(fn($l) => Crm::reached($l), $cur);
$at = fn(int $n) => count(array_filter($reach, fn($r) => $r >= $n));
$two = (new Visits("$st/visits"))->sessions($days ? min(Visits::KEEP, $days * 2) : Visits::KEEP);
$now = array_filter($two, fn($s) => $s['start'] >= $t0);
$p0 = $days && $days <= 45 ? since($days * 2) : 0;
$was = $p0 ? count($two) - count($now) : 0;
$had = $p0 ? count(array_filter($leads, fn($l) => $l['at'] >= $p0 && $l['at'] < $t0)) : 0;
$ans = array_values(array_filter(array_map(fn($l) => $l['from'] === '' ? Crm::answered($l) : null, $cur), fn($x) => $x !== null));
sort($ans);
$mid = $ans ? $ans[intdiv(count($ans), 2)] : null;
$src = $why = $need = $biz = [];
foreach ($cur as $l) {
    $k = from($l);
    $src[$k] ??= [0, 0, 0];
    $src[$k][0]++;
    $src[$k][1] += $l['stage'] === 'done' ? 1 : 0;
    $src[$k][2] += Crm::paid($l);
    if ($l['stage'] === 'lost') { $w = Crm::WHY[$l['why']] ?? 'Причина не указана'; $why[$w] = ($why[$w] ?? 0) + 1; }
    foreach ($l['need'] as $x) $need[$i18n['ru']['bf_need'][$x] ?? $x] = ($need[$i18n['ru']['bf_need'][$x] ?? $x] ?? 0) + 1;
    if ($l['biz'] !== '') { $b = $i18n['ru']['bf_biz'][$l['biz']] ?? $l['biz']; $biz[$b] = ($biz[$b] ?? 0) + 1; }
}
uasort($src, fn($a, $b) => [$b[0], $b[2]] <=> [$a[0], $a[2]]);
foreach ([&$why, &$need, &$biz] as &$x) arsort($x);
unset($x);
$rows = function (array $a) use ($cur) { $r = []; foreach (array_slice($a, 0, 5, true) as $k => $n) $r[] = [$k, $n, pct($n, count($cur)), $n]; return meters($r); };
$ago = $p0 ? [1 => 'вчера', 7 => 'прошлые 7 дней', 30 => 'прошлые 30 дней'][$days] . ': ' : '';
$wait = $mid === null ? '' : ($mid < 60 ? 'минуту' : ($mid < 7200 ? plural(intdiv($mid, 60), 'минуту', 'минуты', 'минут') : plural(intdiv($mid, 3600), 'час', 'часа', 'часов')));
$months = [];
for ($i = 5; $i >= 0; $i--) $months[date('Y-m', $t = strtotime("first day of -$i month"))] = [['', 'Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'][(int) date('n', $t)], 0, 0];
foreach ($pays as $x) if (isset($months[$m = date('Y-m', $x['t'])])) $months[$m][2] += $x['sum'];
$item = function (array $x) use ($leads): void { [$id, $what, $t, $hot] = $x; $l = $leads[$id]; ?><li<?= $hot ? ' class="hot-l"' : '' ?>><a href="/admin/?p=lead&amp;id=<?= $id ?>"><b><?= h($what) ?></b><span><?= h($l['name'] ?: $l['phone']) ?></span><time><?= $what === 'Ответить на заявку' ? (time() - $t < 60 ? '' : 'ждёт ') . ago($t) : h(preg_replace('~, 00:00$~', '', when($t))) ?></time></a></li><?php };
?>
<header class="top"><h1>Сводка</h1><?= seg($PER, $days, []) ?></header>
<?= stats([
    ['Визиты', count($now), $ago !== '' ? $ago . $was : 'за последние 90 дней'],
    ['Заявки', count($cur), $ago !== '' ? $ago . $had : pct(count($cur), count($now)) . ' от визитов'],
    ['Продажи', $at(4), $at(4) ? pct($at(4), count($cur)) . ' от заявок' : 'сданных сайтов пока нет'],
    ['Получено', sum($money) ?: '0', $debt ? 'ещё должны ' . sum($debt) : 'долгов нет'],
]) ?>
<div class="g">
  <?= panel(8, 'Визиты и заявки', chart(spread($days, array_map(fn($s) => [$s['start'], 1], $now), array_map(fn($l) => [$l['at'], 1], $cur)), 'Визиты', 'Заявки')) ?>
  <section class="p s4 first"><h2>Сделать сейчас</h2><?php if (!$todo): ?><p class="none">Всё сделано</p><?php else: ?><ol class="todo"><?php array_map($item, array_slice($todo, 0, 5)); ?></ol><?php if (count($todo) > 5): ?><details class="more"><summary>Ещё <?= count($todo) - 5 ?></summary><ol class="todo"><?php array_map($item, array_slice($todo, 5)); ?></ol></details><?php endif; ?><?php endif; ?></section>
  <?php $f = [['Оставили заявку', count($cur)], ['Поговорили', $at(1)], ['Договорились', $at(2)], ['Начали делать', $at(3)], ['Сдали сайт', $at(4)]];
    echo panel(4, 'Путь заявки', $cur ? meters(array_map(fn($x) => [$x[0], $x[1], pct($x[1], count($cur)), $x[1]], $f)) : '', $wait !== '' ? "Обычно отвечаем через $wait" : '');
    $r = [];
    foreach (array_slice($src, 0, 5, true) as $k => [$a, , $c]) $r[] = [$k, $a, $c ? short($c) : '', $a, link_to(['p' => 'leads', 'src' => $k])];
    echo panel(4, 'Откуда заявки', meters($r), $r ? 'Справа деньги, которые принёс источник' : '');
    echo panel(4, 'Деньги по месяцам', chart(array_values($months), '', 'Получено', 'short'));
    echo panel(4, 'Что просят', $rows($need)), panel(4, 'Какой бизнес', $rows($biz)), panel(4, 'Почему отказываются', $rows($why)); ?>
</div>
