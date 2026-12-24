<?php
/** Who came to the site, from where, what they did, and which of them left an order. */
$PER = [1 => 'Сегодня', 7 => '7 дней', 30 => '30 дней', 90 => '90 дней'];
$days = isset($PER[(int) ($_GET['d'] ?? 0)]) ? (int) $_GET['d'] : 7;
$all = (new Visits("$st/visits"))->sessions($days);
$won = array_column(array_map(fn($k, $l) => [$l['sid'], $k], array_keys($leads), $leads), 1, 0);
unset($won['']);
$live = count(array_filter($all, fn($s) => time() - $s['end'] < 300));
$people = fn($a) => count(array_unique(array_map(fn($s) => $s['ip'] . $s['ua'], $a)));
$from = is_string($_GET['from'] ?? null) ? $_GET['from'] : '';
$rows = ['src' => [], 'page' => [], 'dev' => [], 'cc' => []];
$bars = [];
for ($i = $days - 1; $i >= 0; $i--) $bars[date('Y-m-d', strtotime("-$i days"))] = 0;
if ($days === 1) $bars = array_fill(0, 24, 0);
foreach ($all as $k => $s) {
    $src = $all[$k]['from'] = Visits::source($s['src']);
    $day = $days === 1 ? (int) date('G', $s['start']) : date('Y-m-d', $s['start']);
    if (isset($bars[$day])) $bars[$day]++;
    $w = isset($won[$s['sid']]) ? 1 : 0;
    $cc = $s['cc'] === '' ? 'Не определена' : (class_exists('Locale') ? Locale::getDisplayRegion("-{$s['cc']}", 'ru') : (['UZ' => 'Узбекистан', 'RU' => 'Россия', 'KZ' => 'Казахстан', 'US' => 'США'][$s['cc']] ?? $s['cc']));
    $all[$k]['land'] = $cc;
    foreach (['src' => [$src], 'dev' => [Visits::agent($s['ua'])[2]], 'cc' => [$cc], 'page' => array_unique(array_column(array_filter($s['steps'], fn($x) => $x[1] === 'p'), 2))] as $g => $keys) foreach ($keys as $x) { $rows[$g][$x][0] = ($rows[$g][$x][0] ?? 0) + 1; $rows[$g][$x][1] = ($rows[$g][$x][1] ?? 0) + $w; }
}
foreach ($rows as &$r) uasort($r, fn($a, $b) => $b[0] <=> $a[0]);
unset($r);
$list = $from === '' ? $all : array_filter($all, fn($s) => $s['from'] === $from);
$max = max(1, ...array_values($bars));
$n = count($all);
$w = count(array_intersect_key($won, $all));
$table = function (string $h, string $col, array $r) use ($max, $days) { ?><section><h2><?= $h ?></h2><table><thead><tr><th scope="col"><?= $col ?></th><th scope="col">Визиты</th><th scope="col">Заявки</th></tr></thead><tbody><?php foreach (array_slice($r, 0, 12, true) as $k => [$v, $x]): ?><tr><th scope="row"><?= $col === 'Источник' ? '<a href="/admin/?p=visits&amp;d=' . $days . '&amp;from=' . h(rawurlencode((string) $k)) . '#list">' . h((string) $k) . '</a>' : h((string) $k) ?></th><td><?= $v ?></td><td><?= $x ?: '' ?></td></tr><?php endforeach; ?></tbody></table></section><?php };
?>
<header class="top"><h1>Посещения</h1><nav class="seg" aria-label="Период"><?php foreach ($PER as $k => $l): ?><a href="/admin/?p=visits&amp;d=<?= $k ?>"<?= $k === $days ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav></header>
<?php if (!$all): ?><p class="empty">За этот период на сайт никто не заходил. Посещения записываются с сегодняшнего обновления сайта, роботы не считаются.</p><?php return; endif; ?>
<p class="sent">За период <b><?= plural($people($all), 'человек', 'человека', 'человек') ?></b>, <b><?= plural($n, 'визит', 'визита', 'визитов') ?></b> и <b><?= plural($w, 'заявка', 'заявки', 'заявок') ?></b><?= $w ? ', это ' . str_replace('.', ',', (string) round($w * 100 / $n, 1)) . '% визитов' : '' ?>. <?= $live ? "Сейчас на сайте <b>$live</b>." : 'Сейчас на сайте никого.' ?></p>
<ol class="bars" aria-label="Визиты по <?= $days === 1 ? 'часам' : 'дням' ?>"><?php $i = 0; foreach ($bars as $k => $v): $lab = $days === 1 ? "$k:00" : date('j.m', strtotime($k)); ?><li title="<?= $lab ?>: <?= $v ?>"><i style="height:<?= round($v * 100 / $max) ?>%"></i><span><?= $i++ % max(1, (int) ceil(count($bars) / 12)) ? '' : $lab ?></span><em class="vh"><?= "$lab: $v" ?></em></li><?php endforeach; ?></ol>
<div class="grid"><?php $table('Откуда пришли', 'Источник', $rows['src']); $table('Что смотрели', 'Страница', $rows['page']); ?><div><?php $table('Устройства', 'Устройство', $rows['dev']); $table('Страны', 'Страна', $rows['cc']); ?></div></div>
<h2 id="list"><?= $from !== '' ? 'Визиты: ' . h($from) . ' <a class="b" href="/admin/?p=visits&amp;d=' . $days . '#list">Показать все</a>' : 'Все визиты' ?></h2>
<div class="log"><?php foreach (array_slice($list, 0, 200, true) as $visit): [$b, $os, $dev] = Visits::agent($visit['ua']); $sec = $visit['end'] - $visit['start']; ?>
  <details><summary><time><?= h(when($visit['start'])) ?></time><b><?= h($visit['from']) ?></b><span><?= h($visit['steps'][0][2] ?? '') ?></span><span><?= "$dev, $os" ?></span><span><?= $sec < 60 ? "$sec сек" : intdiv($sec, 60) . ' мин' ?></span><?php if (isset($won[$visit['sid']])): ?><em>Заявка</em><?php endif; ?></summary>
    <div class="log__in"><dl class="facts"><?php foreach (['Ссылка' => $visit['src']['ref'] ?? '', 'Метки' => urldecode(http_build_query($visit['src']['utm'] ?? [], '', ', ')), 'Страна' => $visit['land'], 'IP-адрес' => $visit['ip'], 'Браузер' => $b, 'Экран' => $visit['sc'], 'Какой раз на сайте' => $visit['n'] > 1 ? $visit['n'] . '-й' : 'первый'] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= h((string) $v) ?></dd></div><?php endif; endforeach; ?></dl>
    <div><?php require __DIR__ . '/path.php'; ?><?php if (isset($won[$visit['sid']])): ?><a class="b" href="/admin/?p=lead&amp;id=<?= $won[$visit['sid']] ?>">Открыть заявку</a><?php endif; ?></div></div></details>
<?php endforeach; ?></div>
<?php if (count($list) > 200): ?><p class="col__s">Показаны последние 200 из <?= count($list) ?>. Выберите источник или период короче.</p><?php endif; ?>
<p class="col__s">Подробности о визитах хранятся <?= Visits::KEEP ?> дней. Страны: <a href="https://db-ip.com" target="_blank" rel="noopener">DB-IP</a>.</p>
