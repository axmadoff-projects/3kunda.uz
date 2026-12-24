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
<p class="sent">Потратили <b><?= sum($sp) ?: '0 сум' ?></b>, получили <b><?= plural($ld, 'заявку', 'заявки', 'заявок') ?></b> и <b><?= sum($mn) ?: '0 сум' ?></b> оплат.<?= $sp && $ld ? ' Одна заявка стоит <b>' . sum((int) round($sp / $ld)) . '</b>.' : '' ?><?= $sp && $mn ? ' На каждые 1 000 сум рекламы вернулось <b>' . sum((int) round($mn * 1000 / $sp)) . '</b>.' : '' ?></p>
<div class="camps"><?php foreach (array_reverse($ads, true) as $slug => $x): $slug = (string) $slug; $r = $stat[$slug] ?? $zero; $sm = $spent($x); $full = $x['spent'] + array_sum($x['costs'] ?? []); $url = $config['url'] . $x['land'] . '?utm_source=' . $SRC[$x['on']] . '&utm_medium=cpc&utm_campaign=' . $slug; ?>
  <section class="box<?= !empty($x['off']) ? ' off' : '' ?>"><header><h2><?= h($x['name']) ?></h2><p><?= isset($CAB[$x['on']]) ? '<a href="' . $CAB[$x['on']] . '" target="_blank" rel="noopener">' . Crm::PLATFORMS[$x['on']] . '</a>' : Crm::PLATFORMS[$x['on']] ?><?= !empty($x['off']) ? ', остановлена' : '' ?></p></header>
    <dl class="nums"><?php foreach (['Визиты' => $r['v'], 'Заявки' => $r['l'], 'Из визита в заявку' => pct($r['l'], $r['v']) ?: '0%', 'Продажи' => $r['d'], 'Потрачено' => sum($sm) ?: '0', 'Цена визита' => $r['v'] && $sm ? sum((int) round($sm / $r['v'])) : '', 'Цена заявки' => $r['l'] && $sm ? sum((int) round($sm / $r['l'])) : '', 'Оплаты' => sum($r['m']) ?: '0'] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= $v ?></dd></div><?php endif; endforeach; ?></dl>
    <?php if ($x['budget']): ?><p>Бюджет: <?= sum($full) ?: '0' ?> из <?= sum($x['budget']) ?></p><i class="meter<?= $full > $x['budget'] ? ' over' : '' ?>"><i style="width:<?= min(100, round($full * 100 / $x['budget'])) ?>%"></i></i><?php endif; ?>
    <?php if (!empty($x['vars'])): ?><table class="vars"><thead><tr><th scope="col">Вариант</th><th scope="col">Визиты</th><th scope="col">Заявки</th><th></th></tr></thead><tbody><?php foreach ($x['vars'] as $v): $z = $byv[$slug][$v] ?? $zero; ?><tr><th scope="row"><?= h($v) ?></th><td><?= $z['v'] ?></td><td><?= $z['l'] ?></td><td><button type="button" class="b js-copy" data-v="<?= h("$url&utm_content=$v") ?>">Ссылка</button></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
    <p class="acts"><?php if (empty($x['vars'])): ?><button type="button" class="b js-copy" data-v="<?= h($url) ?>">Скопировать ссылку</button><?php endif; ?><button type="button" class="b js-open" data-d="ad-<?= h($slug) ?>">Изменить</button></p>
    <details><summary>Расходы по дням</summary><form method="post"><?= csrf() ?><input type="hidden" name="a" value="cost"><input type="hidden" name="was" value="<?= h($slug) ?>"><div class="row"><label>День<input type="date" name="on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label><label>Потрачено, сум<input name="cost" inputmode="numeric" required></label></div><p class="acts"><button class="b">Записать расход</button></p></form>
      <?php $c = $x['costs'] ?? []; krsort($c); if ($c): ?><ul class="costs"><?php foreach (array_slice($c, 0, 31, true) as $on => $v): ?><li><span><?= date('d.m.Y', strtotime($on)) ?></span><b><?= sum($v) ?></b></li><?php endforeach; ?></ul><?php endif; ?></details></section>
<?php endforeach; ?></div><p class="col__s">Визиты хранятся <?= Visits::KEEP ?> дней. Продажа это заявка на этапе «Сдано». Чтобы исправить расход, запишите тот же день ещё раз.</p>
  <?php foreach ($ads as $slug => $x) $form((string) $slug, $x); ?><?php endif; ?>
<form method="post" class="box cnt"><h2>Счётчики рекламных сетей</h2><p>Вставьте номер счётчика, и он сразу заработает на всех страницах. Заявка с сайта сама уйдёт в сеть как цель, чтобы реклама искала похожих людей. Пустое поле выключает счётчик.</p><?= csrf() ?><input type="hidden" name="a" value="counters">
  <?php foreach (['google' => ['Google: реклама или аналитика', 'AW-123456789', 'Google Ads, Цели, Конверсии, «Настроить тег»'], 'label' => ['Google: метка конверсии', 'AbC-D_efG-h12', 'Там же, вторая часть send_to после косой черты'], 'meta' => ['Instagram и Facebook: Meta Pixel', '123456789012345', 'Meta Events Manager, «Источники данных»'], 'yandex' => ['Яндекс Метрика', '12345678', 'Номер рядом с названием счётчика, цель назовите lead'], 'tiktok' => ['TikTok Pixel', 'C4A1B2C3D4E5F6G7H8I9', 'TikTok Ads Manager, Events']] as $k => [$n, $ex, $where]): ?><label><?= $n ?><input name="<?= $k ?>" value="<?= h($cnt[$k] ?? '') ?>" placeholder="<?= $ex ?>" maxlength="60"><small><?= $where ?></small></label><?php endforeach; ?>
  <p class="acts"><button class="b lime">Сохранить счётчики</button></p></form>
