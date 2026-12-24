<?php
/** Ad campaigns (link, spend, what they brought) and the counters of ad networks. */
$ads = $C->read('ads');
$cnt = $C->read('counters');
$PER = PERIODS + [0 => 'Всё время'];
$days = period($PER, 0);
$t0 = since($days);
$zero = ['v' => 0, 'l' => 0, 'd' => 0, 'm' => 0];
$stat = $byv = [];
$hit = function (array $src, string $k, int $n = 1) use (&$stat, &$byv, $ads, $zero) {
    $c = $src['utm']['utm_campaign'] ?? '';
    if (!isset($ads[$c])) return;
    $stat[$c] ??= $zero;
    $stat[$c][$k] += $n;
    $x = $src['utm']['utm_content'] ?? '';
    if ($x !== '') { $byv[$c][$x] ??= $zero; $byv[$c][$x][$k] += $n; }
};
foreach ((new Visits("$st/visits"))->sessions($days ?: Visits::KEEP) as $s) $hit($s['src'], 'v');
foreach ($leads as $l) if ($l['at'] >= $t0) { $hit($l['src'], 'l'); if ($l['stage'] === 'done') $hit($l['src'], 'd'); $hit($l['src'], 'm', Crm::paid($l)); }
/** Money spent on a campaign in the period; the undated start amount counts only for all time. */
$spent = fn(array $x) => ($days ? 0 : $x['spent']) + array_sum(array_filter($x['costs'] ?? [], fn($on) => strtotime($on) >= $t0, ARRAY_FILTER_USE_KEY));
$SRC = ['google' => 'google', 'instagram' => 'instagram', 'yandex' => 'yandex', 'telegram' => 'telegram', 'tiktok' => 'tiktok', 'other' => 'other'];
$lands = ['/' => 'Главная, узбекский', '/ru/' => 'Главная, русский'];
foreach (require __DIR__ . '/../services.php' as $k => $x) $lands += ["/$k/" => $x['uz']['name'] . ', узбекский', "/ru/$k/" => $x['ru']['name'] . ', русский'];
$CAB = ['google' => 'https://ads.google.com', 'instagram' => 'https://adsmanager.facebook.com', 'yandex' => 'https://direct.yandex.ru', 'telegram' => 'https://ads.telegram.org', 'tiktok' => 'https://ads.tiktok.com'];
$form = function (string $slug, array $x) use ($lands) { ?>
<dialog id="ad-<?= h($slug ?: 'new') ?>"><form method="post"><h2><?= $slug === '' ? 'Новая кампания' : h($x['name']) ?></h2><?= csrf() ?><input type="hidden" name="was" value="<?= h($slug) ?>">
  <label>Название<input name="name" value="<?= h($x['name']) ?>" maxlength="80" required placeholder="Новогодняя реклама для кафе"></label>
  <div class="row"><label>Где реклама<select name="on"><?= options(Crm::PLATFORMS, $x['on']) ?></select></label><label>Метка<input name="slug" value="<?= h($slug) ?>" pattern="[a-z0-9_\-]{2,40}" required placeholder="kafe-yanvar"<?= $slug !== '' ? ' readonly' : '' ?>><small>Латиницей, она попадёт в ссылку</small></label></div>
  <label>Куда ведёт<select name="land"><?= options($lands, $x['land']) ?></select></label>
  <div class="row"><label>Бюджет, сум<input name="budget" inputmode="numeric" value="<?= $x['budget'] ?: '' ?>"></label><label>Потрачено до сегодня, сум<input name="spent" inputmode="numeric" value="<?= $x['spent'] ?: '' ?>"></label></div>
  <label>Варианты объявления<input name="vars" value="<?= h(implode(', ', $x['vars'] ?? [])) ?>" maxlength="200" placeholder="video, foto, skidka"><small>Через запятую, латиницей. У каждого будет своя ссылка и своя статистика</small></label>
  <?php if ($slug !== ''): ?><label class="check"><input type="checkbox" name="off" value="1"<?= !empty($x['off']) ? ' checked' : '' ?>>Кампания остановлена</label><?php endif; ?>
  <p class="acts"><button class="b lime" name="a" value="ad">Сохранить кампанию</button><button type="button" class="b js-close">Отмена</button><?php if ($slug !== ''): ?><button class="b js-del" name="a" value="addel" formnovalidate data-q="Удалить кампанию? Её заявки и посещения останутся.">Удалить</button><?php endif; ?></p></form></dialog><?php };
?>
<header class="top"><h1>Реклама</h1><?= $ads ? seg($PER, $days, ['p' => 'ads']) : '' ?><button type="button" class="b lime js-open" data-d="ad-new">Новая кампания</button></header>
<?php $form('', ['name' => '', 'on' => 'instagram', 'land' => '/', 'budget' => 0, 'spent' => 0]); ?>
<?php if (!$ads): ?><p class="empty">Кампаний пока нет. Создайте кампанию и получите готовую ссылку: вставьте её в объявление, и здесь будет видно, сколько людей пришло, сколько оставили заявку и во сколько обошлась каждая.</p>
<?php else: $sp = array_sum(array_map($spent, $ads)); $ld = array_sum(array_column($stat, 'l')); $mn = array_sum(array_column($stat, 'm')); ?>
<?= stats([
    ['Потрачено', sum($sp) ?: '0', $days ? 'расходы, записанные по дням' : 'на всю рекламу'],
    ['Заявки', $ld, 'из ' . plural(array_sum(array_column($stat, 'v')), 'визита', 'визитов', 'визитов')],
    ['Цена заявки', $sp && $ld ? sum((int) round($sp / $ld)) : '0', $sp && $ld ? 'в среднем' : 'появится с первой заявкой'],
    ['Оплаты', sum($mn) ?: '0', $sp && $mn ? 'вернулось ' . round($mn * 100 / $sp) . '% расходов' : 'от этих клиентов'],
]) ?>
<div class="g"><?php
  $cost = [];
  foreach ($ads as $x) foreach ($x['costs'] ?? [] as $on => $v) $cost[] = [strtotime($on . ' 12:00'), $v];
  echo panel(8, 'Расход по дням', chart(spread($days === 1 ? 7 : $days, $cost, []), 'Потрачено', '', 'short'));
  $r = [];
  foreach ($ads as $slug => $x) $r[] = [$x['name'], $stat[$slug]['v'] ?? 0, plural($stat[$slug]['l'] ?? 0, 'заявка', 'заявки', 'заявок'), $stat[$slug]['l'] ?? 0];
  usort($r, fn($a, $b) => [$b[3], $b[1]] <=> [$a[3], $a[1]]);
  echo panel(4, 'Визиты и заявки', meters(array_slice($r, 0, 7))); ?></div>
<div class="g camps"><?php foreach (array_reverse($ads, true) as $slug => $x): $slug = (string) $slug; $r = $stat[$slug] ?? $zero; $sm = $spent($x); $full = $x['spent'] + array_sum($x['costs'] ?? []); $url = $config['url'] . $x['land'] . '?utm_source=' . $SRC[$x['on']] . '&utm_medium=cpc&utm_campaign=' . $slug; ?>
  <section class="p camp<?= !empty($x['off']) ? ' off' : '' ?>"><h2><?= h($x['name']) ?></h2><p class="note"><?= isset($CAB[$x['on']]) ? '<a href="' . $CAB[$x['on']] . '" target="_blank" rel="noopener">' . Crm::PLATFORMS[$x['on']] . '</a>' : Crm::PLATFORMS[$x['on']] ?><?= !empty($x['off']) ? ', остановлена' : '' ?></p>
    <dl class="nums"><?php foreach (['Визиты' => $r['v'], 'Заявки' => $r['l'], 'Цена заявки' => short($r['l'] ? (int) round($sm / $r['l']) : 0), 'Оплаты' => short($r['m'])] as $k => $v): ?><div><dt><?= $k ?></dt><dd><?= $v ?></dd></div><?php endforeach; ?></dl>
    <p class="note"><?= $x['budget'] ? 'Потрачено ' . (sum($full) ?: '0') . ' из ' . sum($x['budget']) : 'Потрачено ' . (sum($full) ?: '0') . ', бюджет не вписан' ?></p><i class="meter<?= $x['budget'] && $full > $x['budget'] ? ' over' : '' ?>"><i style="width:<?= $x['budget'] ? min(100, round($full * 100 / $x['budget'])) : 0 ?>%"></i></i>
    <p class="acts"><?php if (empty($x['vars'])): ?><button type="button" class="b js-copy" data-v="<?= h($url) ?>">Скопировать ссылку</button><?php else: ?><button type="button" class="b js-open" data-d="vars-<?= h($slug) ?>">Ссылки</button><?php endif; ?><button type="button" class="b js-open" data-d="cost-<?= h($slug) ?>">Расходы</button><button type="button" class="b js-open" data-d="ad-<?= h($slug) ?>">Изменить</button></p></section>
  <?php if (!empty($x['vars'])): ?><dialog id="vars-<?= h($slug) ?>"><h2><?= h($x['name']) ?></h2><table><thead><tr><th scope="col">Вариант</th><th scope="col">Визиты</th><th scope="col">Заявки</th><th></th></tr></thead><tbody><?php foreach ($x['vars'] as $v): $z = $byv[$slug][$v] ?? $zero; ?><tr><th scope="row"><?= h($v) ?></th><td><?= $z['v'] ?></td><td><?= $z['l'] ?></td><td><button type="button" class="b js-copy" data-v="<?= h("$url&utm_content=$v") ?>">Ссылка</button></td></tr><?php endforeach; ?></tbody></table><p class="acts"><button type="button" class="b js-close">Закрыть</button></p></dialog><?php endif; ?>
  <dialog id="cost-<?= h($slug) ?>"><form method="post"><h2>Расход за день</h2><?= csrf() ?><input type="hidden" name="a" value="cost"><input type="hidden" name="was" value="<?= h($slug) ?>"><div class="row"><label>День<input type="date" name="on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label><label>Потрачено, сум<input name="cost" inputmode="numeric" required></label></div><p class="note">Чтобы исправить сумму, запишите тот же день ещё раз.</p><p class="acts"><button class="b lime">Записать расход</button><button type="button" class="b js-close">Закрыть</button></p></form>
    <?php $c = $x['costs'] ?? []; krsort($c); if ($c): ?><ul class="costs"><?php foreach (array_slice($c, 0, 31, true) as $on => $v): ?><li><span><?= date('d.m.Y', strtotime($on)) ?></span><b><?= sum($v) ?></b></li><?php endforeach; ?></ul><?php endif; ?></dialog>
<?php endforeach; ?></div>
  <?php foreach ($ads as $slug => $x) $form((string) $slug, $x); ?><?php endif; ?>
<form method="post" class="p cnt"><h2>Счётчики рекламных сетей</h2><p class="note">Вставьте номер, и счётчик сразу заработает на сайте. Пустое поле выключает его.</p><?= csrf() ?><input type="hidden" name="a" value="counters"><div class="row five">
  <?php foreach (['google' => ['Google: реклама или аналитика', 'AW-123456789', 'Google Ads, Цели, Конверсии, «Настроить тег»'], 'label' => ['Google: метка конверсии', 'AbC-D_efG-h12', 'Там же, вторая часть send_to после косой черты'], 'meta' => ['Instagram и Facebook: Meta Pixel', '123456789012345', 'Meta Events Manager, «Источники данных»'], 'yandex' => ['Яндекс Метрика', '12345678', 'Номер рядом с названием счётчика, цель назовите lead'], 'tiktok' => ['TikTok Pixel', 'C4A1B2C3D4E5F6G7H8I9', 'TikTok Ads Manager, Events']] as $k => [$n, $ex, $where]): ?><label><?= $n ?><input name="<?= $k ?>" value="<?= h($cnt[$k] ?? '') ?>" placeholder="<?= $ex ?>" maxlength="60"><small><?= $where ?></small></label><?php endforeach; ?></div>
  <p class="acts"><button class="b lime">Сохранить счётчики</button></p></form>
