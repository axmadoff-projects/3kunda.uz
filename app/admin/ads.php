<?php
/** Ad campaigns (link, spend, what they brought) and the counters of ad networks. */
$ads = $C->read('ads');
$cnt = $C->read('counters');
$stat = array_fill_keys(array_keys($ads), ['v' => 0, 'l' => 0, 'd' => 0, 'm' => 0]);
foreach ((new Visits("$st/visits"))->sessions(Visits::KEEP) as $s) if (isset($stat[$k = $s['src']['utm']['utm_campaign'] ?? ''])) $stat[$k]['v']++;
foreach ($leads as $l) if (isset($stat[$k = $l['src']['utm']['utm_campaign'] ?? ''])) { $stat[$k]['l']++; if ($l['stage'] === 'done') { $stat[$k]['d']++; $stat[$k]['m'] += $l['sum']; } }
$SRC = ['google' => 'google', 'instagram' => 'instagram', 'yandex' => 'yandex', 'telegram' => 'telegram', 'tiktok' => 'tiktok', 'other' => 'other'];
$lands = ['/' => 'Главная, узбекский', '/ru/' => 'Главная, русский'];
foreach (require __DIR__ . '/../services.php' as $k => $x) $lands += ["/$k/" => $x['uz']['name'] . ', узбекский', "/ru/$k/" => $x['ru']['name'] . ', русский'];
$CAB = ['google' => 'https://ads.google.com', 'instagram' => 'https://adsmanager.facebook.com', 'yandex' => 'https://direct.yandex.ru', 'telegram' => 'https://ads.telegram.org', 'tiktok' => 'https://ads.tiktok.com'];
$form = function (string $slug, array $x) use ($lands) { ?>
<dialog id="ad-<?= h($slug ?: 'new') ?>"><form method="post"><h2><?= $slug === '' ? 'Новая кампания' : h($x['name']) ?></h2><?= csrf() ?><input type="hidden" name="was" value="<?= h($slug) ?>">
  <label>Название<input name="name" value="<?= h($x['name']) ?>" maxlength="80" required placeholder="Новогодняя реклама для кафе"></label>
  <div class="row"><label>Где реклама<select name="on"><?= options(Crm::PLATFORMS, $x['on']) ?></select></label><label>Метка<input name="slug" value="<?= h($slug) ?>" pattern="[a-z0-9_\-]{2,40}" required placeholder="kafe-yanvar"<?= $slug !== '' ? ' readonly' : '' ?>><small>Латиницей, она попадёт в ссылку</small></label></div>
  <label>Куда ведёт<select name="land"><?= options($lands, $x['land']) ?></select></label>
  <div class="row"><label>Бюджет, сум<input name="budget" inputmode="numeric" value="<?= $x['budget'] ?: '' ?>"></label><label>Уже потрачено, сум<input name="spent" inputmode="numeric" value="<?= $x['spent'] ?: '' ?>"></label></div>
  <p class="acts"><button class="b lime" name="a" value="ad">Сохранить кампанию</button><button type="button" class="b js-close">Отмена</button><?php if ($slug !== ''): ?><button class="b js-del" name="a" value="addel" formnovalidate data-q="Удалить кампанию? Её заявки и посещения останутся.">Удалить</button><?php endif; ?></p></form></dialog><?php };
?>
<header class="top"><h1>Реклама</h1><button type="button" class="b lime js-open" data-d="ad-new">Новая кампания</button></header>
<?php $form('', ['name' => '', 'on' => 'instagram', 'land' => '/', 'budget' => 0, 'spent' => 0]); ?>
<?php if (!$ads): ?><p class="empty">Кампаний пока нет. Создайте кампанию и получите готовую ссылку: вставьте её в объявление, и здесь будет видно, сколько людей пришло, сколько оставили заявку и во сколько обошлась каждая.</p>
<?php else: ?><table class="ads"><thead><tr><th scope="col">Кампания</th><th scope="col">Визиты</th><th scope="col">Заявки</th><th scope="col">Продажи</th><th scope="col">Потрачено</th><th scope="col">Цена заявки</th><th scope="col">Заработали</th><th></th></tr></thead><tbody>
  <?php foreach (array_reverse($ads, true) as $slug => $x): $r = $stat[$slug]; $url = $config['url'] . $x['land'] . '?utm_source=' . $SRC[$x['on']] . '&utm_medium=cpc&utm_campaign=' . $slug; ?>
  <tr><th scope="row"><?= h($x['name']) ?><small><?= isset($CAB[$x['on']]) ? '<a href="' . $CAB[$x['on']] . '" target="_blank" rel="noopener">' . Crm::PLATFORMS[$x['on']] . '</a>' : Crm::PLATFORMS[$x['on']] ?></small></th>
    <td data-l="Визиты"><?= $r['v'] ?></td><td data-l="Заявки"><?= $r['l'] ?></td><td data-l="Продажи"><?= $r['d'] ?></td><td data-l="Потрачено"><?= sum($x['spent']) ?: '0' ?><?php if ($x['budget']): ?><small>из <?= sum($x['budget']) ?></small><i class="meter<?= $x['spent'] > $x['budget'] ? ' over' : '' ?>"><i style="width:<?= min(100, round($x['spent'] * 100 / $x['budget'])) ?>%"></i></i><?php endif; ?></td>
    <td data-l="Цена заявки"><?= $r['l'] && $x['spent'] ? sum((int) round($x['spent'] / $r['l'])) : 'пока нет' ?></td><td data-l="Заработали"><?= sum($r['m']) ?: '0' ?></td>
    <td class="acts"><button type="button" class="b js-copy" data-v="<?= h($url) ?>">Скопировать ссылку</button><button type="button" class="b js-open" data-d="ad-<?= h($slug) ?>">Изменить</button></td></tr>
  <?php endforeach; ?></tbody></table><p class="col__s">Визиты считаются за последние <?= Visits::KEEP ?> дней, заявки и продажи за всё время. Продажа это заявка на этапе «Сдано и оплачено».</p>
  <?php foreach ($ads as $slug => $x) $form((string) $slug, $x); ?><?php endif; ?>
<form method="post" class="box cnt"><h2>Счётчики рекламных сетей</h2><p>Вставьте номер счётчика, и он сразу заработает на всех страницах. Заявка с сайта сама уйдёт в сеть как цель, чтобы реклама искала похожих людей. Пустое поле выключает счётчик.</p><?= csrf() ?><input type="hidden" name="a" value="counters">
  <?php foreach (['google' => ['Google: реклама или аналитика', 'AW-123456789', 'Google Ads, Цели, Конверсии, «Настроить тег»'], 'label' => ['Google: метка конверсии', 'AbC-D_efG-h12', 'Там же, вторая часть send_to после косой черты'], 'meta' => ['Instagram и Facebook: Meta Pixel', '123456789012345', 'Meta Events Manager, «Источники данных»'], 'yandex' => ['Яндекс Метрика', '12345678', 'Номер рядом с названием счётчика, цель назовите lead'], 'tiktok' => ['TikTok Pixel', 'C4A1B2C3D4E5F6G7H8I9', 'TikTok Ads Manager, Events']] as $k => [$n, $ex, $where]): ?><label><?= $n ?><input name="<?= $k ?>" value="<?= h($cnt[$k] ?? '') ?>" placeholder="<?= $ex ?>" maxlength="60"><small><?= $where ?></small></label><?php endforeach; ?>
  <p class="acts"><button class="b lime">Сохранить счётчики</button></p></form>
