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
$visits = $days ? count((new Visits("$st/visits"))->sessions($days)) : 0;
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
uasort($src, fn($a, $b) => [$b[2], $b[0]] <=> [$a[2], $a[0]]);
foreach ([&$why, &$need, &$biz] as &$x) arsort($x);
unset($x);
$rows = function (array $a) use ($cur) { $r = []; foreach ($a as $k => $n) $r[] = [$k, $n, pct($n, count($cur))]; return meters($r); };
$months = [];
for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
foreach ($pays as $x) if (isset($months[$m = date('Y-m', $x['t'])])) $months[$m] += $x['sum'];
$MN = ['', 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
?>
<header class="top"><h1>Сводка</h1><?= seg($PER, $days, []) ?></header>
<div class="two wide">
<section><h2>Сделать сейчас</h2>
  <?php if (!$todo): ?><p class="empty">Всё сделано. Здесь появятся новые заявки, звонки, сроки проектов, долги и продления доменов.</p>
  <?php else: ?><ol class="todo"><?php foreach (array_slice($todo, 0, 12) as [$id, $what, $t, $hot]): $l = $leads[$id]; ?><li<?= $hot ? ' class="hot-l"' : '' ?>><a href="/admin/?p=lead&amp;id=<?= $id ?>"><b><?= h($what) ?></b><span><?= h($l['name'] ?: $l['phone']) ?></span><time><?= $what === 'Ответить на заявку' ? (time() - $t < 60 ? '' : 'ждёт ') . ago($t) : h(preg_replace('~, 00:00$~', '', when($t))) ?></time></a></li><?php endforeach; ?></ol><?php if (count($todo) > 12): ?><p class="col__s">И ещё <?= count($todo) - 12 ?></p><?php endif; ?><?php endif; ?></section>
<section><p class="sent">Получили <b><?= sum($money) ?: '0 сум' ?></b>. <?= $debt ? 'Ещё должны <b>' . sum($debt) . '</b>. ' : '' ?>Пришло <b><?= plural(count($cur), 'заявка', 'заявки', 'заявок') ?></b>, продано <b><?= $at(4) ?></b><?= $at(4) ? ', это ' . pct($at(4), count($cur)) : '' ?>.<?php if ($mid !== null): ?> На заявку с сайта обычно отвечаем через <b><?= $mid < 60 ? 'минуту' : ($mid < 7200 ? plural(intdiv($mid, 60), 'минуту', 'минуты', 'минут') : plural(intdiv($mid, 3600), 'час', 'часа', 'часов')) ?></b>.<?php endif; ?></p>
  <h2>Путь от визита до денег</h2><?php
    $f = [...($days ? [['Зашли на сайт', $visits]] : []), ['Оставили заявку', count($cur)], ['Поговорили', $at(1)], ['Договорились', $at(2)], ['Начали делать', $at(3)], ['Сдали сайт', $at(4)]];
    $r = [];
    foreach ($f as $i => [$n, $v]) $r[] = [$n, $v, $i ? pct($v, $f[$i - 1][1]) : ''];
    echo meters($r); ?><p class="col__s">Процент считается от предыдущего шага.</p></section>
</div>
<div class="grid">
  <section><h2>Какой источник продаёт</h2><?php if ($src): ?><table><thead><tr><th scope="col">Источник</th><th scope="col">Заявки</th><th scope="col">Продажи</th><th scope="col">Деньги</th></tr></thead><tbody><?php foreach ($src as $k => [$a, $b, $c]): ?><tr><th scope="row"><a href="<?= link_to(['p' => 'leads', 'src' => $k]) ?>"><?= h((string) $k) ?></a></th><td><?= $a ?></td><td><?= $b ?></td><td><?= sum($c) ?: '0' ?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><p class="empty">Заявок за этот период нет.</p><?php endif; ?></section>
  <section><h2>Деньги по месяцам</h2><?php $r = []; foreach ($months as $k => $v) $r[] = [$MN[(int) substr($k, 5)], $v, '']; echo meters($r); ?></section>
  <div><section><h2>Почему отказываются</h2><?= $why ? $rows($why) : '<p class="empty">Отказов нет.</p>' ?></section><?php if ($need): ?><section><h2>Что просят</h2><?= $rows($need) ?></section><?php endif; ?><?php if ($biz): ?><section><h2>Какой бизнес</h2><?= $rows($biz) ?></section><?php endif; ?></div>
</div>
