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
$heat = array_fill(1, 7, array_fill(0, 24, 0));
foreach ($list as $s) {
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
$top = function (string $g, ?callable $name = null) use ($rows, $q): string {
    $r = [];
    foreach (array_slice($rows[$g], 0, 7, true) as $k => [$v, $x]) $r[] = [$name ? $name((string) $k) : $k, $v, $x ? plural($x, 'заявка', 'заявки', 'заявок') : '', $x, in_array($g, ['br', 'first'], true) ? '' : link_to([$g => $k] + $q)];
    return meters($r);
};
$ago = $on || $days > 45 ? '' : [1 => 'вчера', 7 => 'прошлые 7 дней', 30 => 'прошлые 30 дней'][$days] . ': ' . count($prev);
$SHOW = ['won' => 'только с заявкой', 'who' => 'один посетитель'];
?>
<header class="top"><h1>Посещения</h1><?php if ($F['won'] === ''): ?><a class="b" href="<?= link_to(['won' => 1] + $q) ?>">Только с заявкой</a><?php endif; ?><a class="b" href="<?= link_to(['csv' => 2] + $q) ?>">Скачать для Excel</a><?= seg(PERIODS, $days, ['p' => 'visits'] + $on) ?></header>
<?php if (!$all): ?><p class="empty">За этот период на сайт никто не заходил. Роботы не считаются.</p><?php return; endif; ?>
<?php if ($on): ?><div class="chips pick"><?php foreach ($on as $k => $v): ?><a href="<?= link_to(array_diff_key($q, [$k => 1])) ?>" aria-current="true"><?= h($SHOW[$k] ?? ($k === 'pg' ? $page($v) : $v)) ?><span aria-label="убрать фильтр">×</span></a><?php endforeach; ?></div><?php endif; ?>
<?php if (!$list): ?><p class="empty">Таких визитов нет. <a href="<?= link_to(['p' => 'visits', 'd' => $days]) ?>">Убрать фильтры</a></p><?php return; endif; ?>
<?= stats([
    ['Люди', $people, $live ? "сейчас на сайте $live" : 'сейчас на сайте никого'],
    ['Визиты', $n, $ago ?: pct($back, $n) . ' вернулись снова'],
    ['Заявки', $w, pct($w, $n) . ' от визитов'],
    ['Время на сайте', $mid < 60 ? "$mid сек" : intdiv($mid, 60) . ' мин', 'сразу ушли ' . pct($left, $n)],
]) ?>
<div class="g">
  <?= panel(8, 'Визиты и заявки', chart(spread($days, array_map(fn($s) => [$s['start'], 1], $list), array_map(fn($s) => [$s['start'], 1], array_filter($list, fn($s) => $s['won']))), 'Визиты', 'Заявки')) ?>
  <?= panel(4, 'Откуда пришли', $top('from'), 'Нажмите на источник, чтобы видеть только его') ?>
  <?php
    $f = [['Дошли до анкеты', $form = $has(fn($s) => in_array('see:brif', $s['ev'], true) || $s['quiz'] || $s['won'])]];
    $st5 = ['biz', 'need', 'has', 'when', 'phone'];
    // A later answer means the earlier steps were passed too ("what you need" is already ticked and may go without a click).
    foreach (['biz' => 'Выбрали бизнес', 'has' => 'Что уже есть', 'when' => 'Выбрали срок', 'phone' => 'Начали телефон'] as $k => $l) $f[] = [$l, $has(fn($s) => $s['won'] || array_intersect(array_slice($st5, array_search($k, $st5)), $s['quiz']))];
    $f[] = ['Отправили', $w, '', $w];
    foreach ($f as &$x) $x[2] = pct($x[1], $form);
    unset($x);
    echo panel(4, 'Где бросают анкету', $form ? meters($f) : '');
    $h0 = $has(fn($s) => array_intersect(['/', '/ru/'], $s['pages']));
    $r = [];
    foreach ($i18n['ru']['now'] as $k => $l) $r[] = [$l, $v = $has(fn($s) => in_array("see:$k", $s['ev'], true)), pct($v, $h0)];
    echo panel(4, 'До какого блока доходят', array_sum(array_column($r, 1)) ? meters($r) : '');
    $max = max(1, ...array_map('max', $heat));
    ob_start(); ?><div class="hm" role="img" aria-label="Визиты по дням недели и часам"><?php foreach ([1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'] as $d => $l): ?><b><?= $l ?></b><?php foreach ($heat[$d] as $hh => $v): ?><i title="<?= "$l, $hh:00, визитов: $v" ?>" style="--v:<?= round($v * 100 / $max) ?>%"></i><?php endforeach; ?><?php endforeach; ?><b></b><?php foreach ([0, 6, 12, 18] as $i) echo "<small>$i:00</small>"; ?></div><?php
    echo panel(4, 'Когда заходят', ob_get_clean(), 'Чем заметнее клетка, тем больше визитов'); ?>
</div>
<details class="more wide"><summary>Страницы, кнопки, устройства и страны</summary><div class="g"><?php
    $r = [];
    foreach (['order' => 'Кнопка «Заказать»', 'tel' => 'Телефон', 'faq' => 'Вопросы', 'service' => 'Услуги', 'sample' => 'Примеры сайтов', 'out' => 'Другие сайты', 'theme' => 'Смена темы'] as $k => $l) $r[] = [$l, $v = $has(fn($s) => (bool) preg_grep("~^$k(:|$)~", $s['ev'])), pct($v, $n)];
    usort($r, fn($a, $b) => $b[1] <=> $a[1]);
    echo panel(4, 'Какие страницы смотрели', $top('pg', $page)), panel(4, 'С какой страницы начали', $top('first', $page)), panel(4, 'Что нажимали', meters($r)),
        panel(4, 'Устройства', $top('dev')), panel(4, 'Браузеры', $top('br')), panel(4, 'Страны', $top('land')); ?></div></details>
<?php $line = function (array $visit) use ($page, $won, $i18n): void { $s = $visit['end'] - $visit['start']; ?>
  <details><summary><time><?= h(when($visit['start'])) ?></time><b><?= h($visit['from']) ?></b><span><?= h($visit['pages'] ? $page($visit['pages'][0]) : '') ?></span><span><?= "{$visit['dev']}, {$visit['os']}" ?></span><span><?= $s < 60 ? "$s сек" : intdiv($s, 60) . ' мин' ?></span><?php if ($visit['won']): ?><em>Заявка</em><?php endif; ?></summary>
    <div class="log__in"><dl class="facts"><?php foreach (['Ссылка' => $visit['src']['ref'] ?? '', 'Метки' => urldecode(http_build_query($visit['src']['utm'] ?? [], '', ', ')), 'Страна' => $visit['land'], 'IP-адрес' => $visit['ip'], 'Браузер' => $visit['br'], 'Экран' => $visit['sc'], 'Какой раз на сайте' => $visit['n'] > 1 ? $visit['n'] . '-й' : 'первый'] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= h((string) $v) ?></dd></div><?php endif; endforeach; ?></dl>
    <div><?php require __DIR__ . '/path.php'; ?><p class="acts"><?php if (isset($won[$visit['sid']])): ?><a class="b" href="/admin/?p=lead&amp;id=<?= $won[$visit['sid']] ?>">Открыть заявку</a><?php endif; ?><a class="b" href="<?= link_to(['p' => 'visits', 'd' => 90, 'who' => $visit['who']]) ?>">Все визиты этого человека</a></p></div></div></details>
<?php }; ?>
<section class="p log"><h2 id="list">Последние визиты</h2><?php array_map($line, array_slice($list, 0, 10)); ?><?php if ($n > 10): ?><details class="more"><summary>Показать ещё <?= min($n, 200) - 10 ?></summary><?php array_map($line, array_slice($list, 10, 190)); ?></details><?php endif; ?>
<p class="note"><?= $n > 200 ? "Показаны 200 из $n, остальные в файле для Excel. " : '' ?>Визиты хранятся <?= Visits::KEEP ?> дней. Страны: <a href="https://db-ip.com" target="_blank" rel="noopener">DB-IP</a>.</p></section>
