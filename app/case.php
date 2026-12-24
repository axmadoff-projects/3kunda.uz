<?php
/** Portfolio story: /ishlar/<key>/. Data in cases.php. */
$all = require __DIR__ . '/cases.php';
$c = $all[$page]; $x = $c[$lang]; $img = fn(string $s) => asset("img/case/$page-$lang$s.webp");
$next = array_key_first(array_diff_key($all, [$page => 1]));
$site = 'https://' . $c['host'] . ($lang === 'ru' ? '/ru/' : '/');
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => '3kunda', 'item' => $config['url'] . page_url($lang, '')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $c['host'], 'item' => $config['url'] . page_url($lang, "ishlar/$page/")],
]];
page_head($x['title'], $x['desc'], "ishlar/$page/", '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
?>
<main class="cs" style="--bg:<?= $c['bg'] ?>;--f:<?= $c['font'] ?>">
  <section class="cs__top">
    <h1><?= h($c['host']) ?></h1><p><?= h($x['short']) ?></p>
    <a class="btn" href="<?= h($site) ?>" target="_blank" rel="noopener"><?= h(strtr($t['open'], ['{host}' => $c['host']])) ?></a>
    <div class="cs__cover"><img style="view-transition-name:w-<?= $page ?>" src="<?= $img('-top') ?>" width="1200" height="933" alt="" fetchpriority="high"></div>
  </section>

  <section class="wrap cs__task">
    <h2><?= h($x['task'][0]) ?></h2><p><?= h($x['task'][1]) ?></p>
    <dl><?php foreach ($x['facts'] as [$a, $b]): ?><div><dd><?= h($a) ?></dd><dt><?= h($b) ?></dt></div><?php endforeach; ?></dl>
  </section>

  <section class="cs__look">
    <header class="wrap sh"><h2><?= h($x['look'][0]) ?></h2><p><?= h($x['look'][1]) ?></p></header>
    <ul class="cs__col"><?php foreach ($c['colors'] as $i => $hex): ?><li style="background:<?= $hex ?>;color:<?= in_array($hex, ['#1652f0', '#5b4cf0', '#071233'], true) ? '#fff' : '#000' ?>"><b><?= h($x['roles'][$i]) ?></b><span><?= $hex ?></span></li><?php endforeach; ?></ul>
    <div class="cs__two">
      <figure class="cs__logo"><img src="<?= asset("img/case/$page.svg") ?>" alt="<?= h($c['host']) ?>" width="350" height="<?= $page === 'arzonbek' ? 350 : 68 ?>" loading="lazy"><figcaption><?= h($x['logo']) ?></figcaption></figure>
      <figure class="cs__type"><p aria-hidden="true"><b>Aa</b><span><?= $page === 'arzonbek' ? '9 859 000' : '12 070' ?></span></p><figcaption><?= h($x['type']) ?></figcaption></figure>
    </div>
  </section>

  <section class="wrap walk">
    <h2><?= h($x['walk_h']) ?></h2>
    <div class="walk__in">
      <div class="walk__win"><p><i></i><i></i><i></i><span><?= h($c['host']) ?></span></p><div><img src="<?= $img('') ?>" width="1280" height="<?= (int) ($c['len'] * 1280 / 1440) ?>" alt="" loading="lazy"></div></div>
      <ol><?php foreach ($x['walk'] as [$y, $a, $b]): ?><li data-y="<?= round($y / $c['len'], 4) ?>"><h3><?= h($a) ?></h3><p><?= h($b) ?></p></li><?php endforeach; ?></ol>
    </div>
  </section>

  <section class="cs__ph">
    <div class="wrap"><header class="sh"><h2><?= h($x['phone_h']) ?></h2><p><?= h($x['phone']) ?></p></header>
      <div class="cs__phs" aria-hidden="true"><?php foreach ([1, 0, 2] as $i): ?><img src="<?= $img("-p$i") ?>" width="560" height="1149" alt="" loading="lazy"><?php endforeach; ?></div></div>
  </section>

  <section class="wrap flow">
    <h2><?= h($x['flow_h']) ?></h2>
    <ol><?php foreach ($x['flow'] as [$a, $b]): ?><li><h3><?= h($a) ?></h3><p><?= h($b) ?></p></li><?php endforeach; ?></ol>
  </section>

  <section class="wrap cs__done"><h2><?= h($x['done_h']) ?></h2><ul><?php foreach ($x['done'] as $a): ?><li><?= h($a) ?></li><?php endforeach; ?></ul></section>

  <section class="cs__end"><div class="wrap"><?= btn(page_url($lang, '') . '#brif', $t['cta']) ?></div></section>
  <a class="cs__next" style="--bg:<?= $all[$next]['bg'] ?>" href="<?= page_url($lang, "ishlar/$next/") ?>"><span class="wrap"><b><?= h($all[$next]['host']) ?></b><?= h($all[$next][$lang]['short']) ?></span></a>
</main>
<script src="<?= asset('lenis.min.js') ?>" defer></script>
<?php page_foot();
