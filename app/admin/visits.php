<?php
/** Who came to the site, from where, what they did, where they stop, and which of them left an order. */
$days = period(PERIODS, 7);
$V = new Visits("$st/visits");
$t0 = since($days);
$two = $V->sessions(min(Visits::KEEP, $days * 2));
$prev = array_filter($two, fn($s) => $s['start'] < $t0);
$all = array_filter($two, fn($s) => $s['start'] >= $t0);
$won = [];
foreach ($leads as $k => $l) if ($l['sid'] !== '') $won[$l['sid']] = $k;
$PAGE = ['/' => 'Главная', '/about/' => 'О нас', '/privacy/' => 'Политика', '/ishlar/kurstoday/' => 'Работа kurstoday', '/ishlar/arzonbek/' => 'Работа arzonbek'];
foreach (require __DIR__ . '/../services.php' as $k => $x) $PAGE["/$k/"] = $x['ru']['name'];
$page = fn(string $p) => ($PAGE[preg_replace('~^/ru/~', '/', $p)] ?? $p) . (str_starts_with($p, '/ru/') ? ', рус' : ', узб');
$CC = fn(string $c) => $c === '' ? 'Не определена' : (class_exists('Locale') ? Locale::getDisplayRegion("-$c", 'ru') : (['UZ' => 'Узбекистан', 'RU' => 'Россия', 'KZ' => 'Казахстан', 'US' => 'США'][$c] ?? $c));
foreach ($all as &$s) {
    [$b, $os, $dev] = Visits::agent($s['ua']);
    $ev = array_column(array_filter($s['steps'], fn($x) => $x[1] === 'e'), 2);
    $s += ['from' => Visits::source($s['src']), 'land' => $CC($s['cc']), 'dev' => $dev, 'os' => $os, 'br' => $b, 'pages' => array_values(array_unique(array_column(array_filter($s['steps'], fn($x) => $x[1] === 'p'), 2))), 'ev' => $ev,
        'quiz' => array_unique(array_map(fn($e) => strtok(substr($e, 5), '/'), array_filter($ev, fn($e) => str_starts_with($e, 'quiz:')))), 'won' => isset($won[$s['sid']]) || in_array('lead', $ev, true)];
}
unset($s);
$F = ['from' => get('from'), 'dev' => get('dev'), 'land' => get('land'), 'pg' => get('pg'), 'who' => get('who'), 'won' => get('won')];
$list = array_filter($all, fn($s) => ($F['from'] === '' || $s['from'] === $F['from']) && ($F['dev'] === '' || $s['dev'] === $F['dev']) && ($F['land'] === '' || $s['land'] === $F['land']) && ($F['pg'] === '' || in_array($F['pg'], $s['pages'], true)) && ($F['who'] === '' || $s['who'] === $F['who']) && ($F['won'] === '' || $s['won']));
$on = array_filter($F, fn($v) => $v !== '');
$rows = ['from' => [], 'pg' => [], 'dev' => [], 'land' => [], 'br' => [], 'first' => []];
$bars = [];
for ($i = $days - 1; $i >= 0; $i--) $bars[date('Y-m-d', strtotime("-$i days"))] = 0;
if ($days === 1) $bars = array_fill(0, 24, 0);
$heat = array_fill(1, 7, array_fill(0, 24, 0));
foreach ($list as $s) {
    $day = $days === 1 ? (int) date('G', $s['start']) : date('Y-m-d', $s['start']);
    if (isset($bars[$day])) $bars[$day]++;
    $heat[(int) date('N', $s['start'])][(int) date('G', $s['start'])]++;
    foreach (['from' => [$s['from']], 'dev' => [$s['dev']], 'land' => [$s['land']], 'br' => [$s['br'] . ', ' . $s['os']], 'pg' => $s['pages'], 'first' => array_slice($s['pages'], 0, 1)] as $g => $keys) foreach ($keys as $x) { $rows[$g][$x][0] = ($rows[$g][$x][0] ?? 0) + 1; $rows[$g][$x][1] = ($rows[$g][$x][1] ?? 0) + (int) $s['won']; }
}
foreach ($rows as &$r) uasort($r, fn($a, $b) => $b[0] <=> $a[0]);
unset($r);
$n = count($list);
$w = count(array_filter($list, fn($s) => $s['won']));
$people = count(array_unique(array_column($list, 'who')));
$back = count(array_filter($list, fn($s) => $s['n'] > 1));
$left = count(array_filter($list, fn($s) => count($s['pages']) < 2 && !array_filter($s['ev'], fn($e) => !preg_match('~^(read|see)~', $e))));
$sec = array_map(fn($s) => $s['end'] - $s['start'], $list);
sort($sec);
$mid = $sec ? $sec[intdiv(count($sec), 2)] : 0;
$live = count(array_filter($all, fn($s) => time() - $s['end'] < 300));
$has = fn(callable $f) => count(array_filter($list, $f));
if (get('csv') === '2') {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visits-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\u{FEFF}");
    fputcsv($o, ['Когда', 'Откуда', 'Ссылка', 'Кампания', 'Страницы', 'Устройство', 'Браузер', 'Страна', 'IP', 'Секунд', 'Какой раз', 'Заявка'], ';', '"', '');
    foreach ($list as $s) fputcsv($o, array_map(fn($v) => preg_match('~^[=+\-@\t]~', (string) $v) ? "'$v" : $v, [date('Y-m-d H:i', $s['start']), $s['from'], $s['src']['ref'] ?? '', $s['src']['utm']['utm_campaign'] ?? '', implode(' ', $s['pages']), $s['dev'], $s['br'], $s['land'], $s['ip'], $s['end'] - $s['start'], $s['n'], $s['won'] ? 'да' : '']), ';', '"', '');
    exit;
}
$q = ['p' => 'visits', 'd' => $days] + $on;
$table = function (string $h, string $col, string $g, ?callable $name = null) use ($rows, $q) { if (!$rows[$g]) return; ?><section><h2><?= $h ?></h2><table><thead><tr><th scope="col"><?= $col ?></th><th scope="col">Визиты</th><th scope="col">Заявки</th></tr></thead><tbody><?php foreach (array_slice($rows[$g], 0, 12, true) as $k => [$v, $x]): $l = h($name ? $name((string) $k) : (string) $k); ?><tr><th scope="row"><?= in_array($g, ['br', 'first'], true) ? $l : '<a href="' . link_to([$g => $k] + $q) . '">' . $l . '</a>' ?></th><td><?= $v ?></td><td><?= $x ?: '' ?></td></tr><?php endforeach; ?></tbody></table></section><?php };
$cmp = fn(int $now, int $was) => $was < 5 ? '' : ($now >= $was ? ', на ' . round(($now - $was) * 100 / $was) . '% больше' : ', на ' . round(($was - $now) * 100 / $was) . '% меньше') . ', чем до этого';
$SHOW = ['won' => 'только с заявкой', 'who' => 'один посетитель'];
?>
<header class="top"><h1>Посещения</h1><a class="b" href="<?= link_to(['csv' => 2] + $q) ?>">Скачать для Excel</a><?= seg(PERIODS, $days, ['p' => 'visits'] + $on) ?></header>
<?php if (!$all): ?><p class="empty">За этот период на сайт никто не заходил. Роботы не считаются.</p><?php return; endif; ?>
<div class="chips pick"><?php foreach ($on as $k => $v): ?><a href="<?= link_to(array_diff_key($q, [$k => 1])) ?>" aria-current="true"><?= h($SHOW[$k] ?? ($k === 'pg' ? $page($v) : $v)) ?><span aria-label="убрать фильтр">×</span></a><?php endforeach; ?><?php if ($F['won'] === ''): ?><a href="<?= link_to(['won' => 1] + $q) ?>">Только с заявкой</a><?php endif; ?></div>
<?php if (!$list): ?><p class="empty">Таких визитов нет. <a href="<?= link_to(['p' => 'visits', 'd' => $days]) ?>">Убрать фильтры</a></p><?php return; endif; ?>
<p class="sent"><b><?= plural($people, 'человек', 'человека', 'человек') ?></b>, <b><?= plural($n, 'визит', 'визита', 'визитов') ?></b><?= $on || $days > 45 ? '' : $cmp($n, count($prev)) ?>. Заявок <b><?= $w ?></b><?= $w ? ', это ' . pct($w, $n) : '' ?>. Обычно остаются <b><?= $mid < 60 ? "$mid сек" : plural(intdiv($mid, 60), 'минуту', 'минуты', 'минут') ?></b>, вернулись снова <b><?= pct($back, $n) ?></b>, ушли сразу <b><?= pct($left, $n) ?></b>. <?= $live ? "Сейчас на сайте <b>$live</b>." : 'Сейчас на сайте никого.' ?></p>
<?php $max = max(1, ...array_values($bars)); ?>
<ol class="bars" aria-label="Визиты по <?= $days === 1 ? 'часам' : 'дням' ?>"><?php $i = 0; foreach ($bars as $k => $v): $lab = $days === 1 ? "$k:00" : date('j.m', strtotime($k)); ?><li title="<?= $lab ?>: <?= $v ?>"><i style="height:<?= round($v * 100 / $max) ?>%"></i><span><?= $i++ % max(1, (int) ceil(count($bars) / 12)) ? '' : $lab ?></span><em class="vh"><?= "$lab: $v" ?></em></li><?php endforeach; ?></ol>
<div class="grid"><?php $table('Откуда пришли', 'Источник', 'from'); $table('Что смотрели', 'Страница', 'pg', $page); $table('С какой страницы начали', 'Страница', 'first', $page); ?></div>
<div class="grid">
  <section><h2>Где бросают анкету</h2><?php
    $f = [['Дошли до анкеты', $has(fn($s) => in_array('see:brif', $s['ev'], true) || $s['quiz'] || $s['won'])]];
    $st5 = ['biz', 'need', 'has', 'when', 'phone'];
    // A later answer means the earlier steps were passed too ("what you need" is already ticked and may go without a click).
    foreach (['biz' => 'Выбрали бизнес', 'has' => 'Сказали, что уже есть', 'when' => 'Выбрали срок', 'phone' => 'Начали вводить телефон'] as $k => $l) $f[] = [$l, $has(fn($s) => $s['won'] || array_intersect(array_slice($st5, array_search($k, $st5)), $s['quiz']))];
    $f[] = ['Отправили заявку', $w];
    $r = [];
    foreach ($f as $i => [$l, $v]) $r[] = [$l, $v, $i ? pct($v, $f[$i - 1][1]) : ''];
    echo meters($r); ?></section>
  <section><h2>До какого блока доходят на главной</h2><?php $h0 = $has(fn($s) => array_intersect(['/', '/ru/'], $s['pages'])); $r = []; foreach ($i18n['ru']['now'] as $k => $l) $r[] = [$l, $v = $has(fn($s) => in_array("see:$k", $s['ev'], true)), pct($v, $h0)]; echo meters($r); ?></section>
  <section><h2>Что нажимали</h2><?php $r = []; foreach (['order' => 'Кнопка «Заказать»', 'tel' => 'Телефон', 'faq' => 'Вопросы', 'service' => 'Услуги', 'sample' => 'Примеры сайтов', 'out' => 'Ссылки на другие сайты', 'theme' => 'Смена темы'] as $k => $l) $r[] = [$l, $v = $has(fn($s) => (bool) preg_grep("~^$k(:|$)~", $s['ev'])), pct($v, $n)]; usort($r, fn($a, $b) => $b[1] <=> $a[1]); echo meters($r); ?></section>
</div>
<section class="hm"><h2>Когда заходят</h2><div role="img" aria-label="Визиты по дням недели и часам"><?php $top = max(1, ...array_map('max', $heat)); foreach ([1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'] as $d => $l): ?><b><?= $l ?></b><?php foreach ($heat[$d] as $hh => $v): ?><i title="<?= "$l, $hh:00: $v" ?>" style="--v:<?= round($v * 100 / $top) ?>%"></i><?php endforeach; ?><?php endforeach; ?><b></b><?php for ($i = 0; $i < 24; $i++) echo '<small>' . ($i % 3 ? '' : $i) . '</small>'; ?></div></section>
<div class="grid"><?php $table('Устройства', 'Устройство', 'dev'); $table('Браузеры', 'Браузер', 'br'); $table('Страны', 'Страна', 'land'); ?></div>
<h2 id="list">Визиты</h2>
<div class="log"><?php foreach (array_slice($list, 0, 200, true) as $visit): $s = $visit['end'] - $visit['start']; ?>
  <details><summary><time><?= h(when($visit['start'])) ?></time><b><?= h($visit['from']) ?></b><span><?= h($visit['pages'] ? $page($visit['pages'][0]) : '') ?></span><span><?= "{$visit['dev']}, {$visit['os']}" ?></span><span><?= $s < 60 ? "$s сек" : intdiv($s, 60) . ' мин' ?></span><?php if ($visit['won']): ?><em>Заявка</em><?php endif; ?></summary>
    <div class="log__in"><dl class="facts"><?php foreach (['Ссылка' => $visit['src']['ref'] ?? '', 'Метки' => urldecode(http_build_query($visit['src']['utm'] ?? [], '', ', ')), 'Страна' => $visit['land'], 'IP-адрес' => $visit['ip'], 'Браузер' => $visit['br'], 'Экран' => $visit['sc'], 'Какой раз на сайте' => $visit['n'] > 1 ? $visit['n'] . '-й' : 'первый'] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= h((string) $v) ?></dd></div><?php endif; endforeach; ?></dl>
    <div><?php require __DIR__ . '/path.php'; ?><p class="acts"><?php if (isset($won[$visit['sid']])): ?><a class="b" href="/admin/?p=lead&amp;id=<?= $won[$visit['sid']] ?>">Открыть заявку</a><?php endif; ?><a class="b" href="<?= link_to(['p' => 'visits', 'd' => 90, 'who' => $visit['who']]) ?>">Все визиты этого человека</a></p></div></div></details>
<?php endforeach; ?></div>
<?php if ($n > 200): ?><p class="col__s">Показаны последние 200 из <?= $n ?>. Остальные есть в файле для Excel.</p><?php endif; ?>
<p class="col__s">Подробности о визитах хранятся <?= Visits::KEEP ?> дней. Страны: <a href="https://db-ip.com" target="_blank" rel="noopener">DB-IP</a>.</p>
