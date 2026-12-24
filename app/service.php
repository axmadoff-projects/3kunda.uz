<?php
/** Service landing page: /<key>/. Data in services.php. */
$all = require __DIR__ . '/services.php';
$x = $all[$page][$lang];
$home = $config['url'] . page_url($lang, '');
$self = $config['url'] . page_url($lang, "$page/");
$works = require __DIR__ . '/works.php';
$offer = ['@type' => 'Offer', 'price' => (string) $config['price'], 'priceCurrency' => 'UZS', 'url' => $self];
$ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Service', '@id' => "$self#service", 'name' => $x['h1'], 'serviceType' => $x['name'], 'description' => tx($x['desc']), 'url' => $self,
     'areaServed' => ['@type' => 'Country', 'name' => $lang === 'ru' ? 'Узбекистан' : 'O‘zbekiston'], 'provider' => ['@type' => 'ProfessionalService', '@id' => $config['url'] . '/#org', 'name' => '3kunda', 'url' => $config['url'] . '/']]
        + (empty($all[$page]['offer']) ? [] : ['offers' => $offer]),
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => '3kunda', 'item' => $home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $x['name'], 'item' => $self]]],
    ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => tx($q[0]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tx($q[1])]], $x['fq'])],
]];
page_head(tx($x['title']), tx($x['desc']), "$page/", '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
?>
<main class="pg se">
  <div class="pg__top"><div class="wrap">
    <nav class="se__bc" aria-label="<?= h($t['bc']) ?>"><a href="<?= page_url($lang, '') ?>">3kunda</a><span aria-current="page"><?= h($x['name']) ?></span></nav>
    <h1><?= h($x['h1']) ?></h1><p class="pg__lead"><?= h(tx($x['lead'])) ?></p>
    <p class="se__go"><?= btn(page_url($lang, '') . '#brif', str_starts_with($page, 'sayt') ? $t['cta'] : $t['sv_cta']) ?></p>
  </div></div>
  <?php if (!empty($x['table'])): [$th, $cols, $rows, $note] = $x['table']; ?>
  <section class="wrap se__tb"><h2><?= h($th) ?></h2>
    <table><thead><tr><?php foreach ($cols as $c): ?><th scope="col"><?= h($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody><?php foreach ($rows as [$a, $b, $c]): ?><tr><th scope="row"><?= h($a) ?></th><td data-l="<?= h($cols[1]) ?>"><?= h($b) ?></td><td data-l="<?= h($cols[2]) ?>"><?= h(tx($c)) ?></td></tr><?php endforeach; ?></tbody></table>
    <p><?= h($note) ?></p>
  </section>
  <?php endif; ?>
  <section class="wrap pg__list se__in"><h2><?= h(tx($x['in'][0])) ?></h2><?php foreach ($x['in'][1] as [$a, $b]): ?><section><h3><?= h($a) ?></h3><p><?= h($b) ?></p></section><?php endforeach; ?></section>
  <section class="wrap flow"><h2><?= h(tx($x['how'][0])) ?></h2><ol><?php foreach ($x['how'][1] as [$a, $b]): ?><li><h3><?= h($a) ?></h3><p><?= h($b) ?></p></li><?php endforeach; ?></ol></section>
  <section class="wrap cs__task"><h2><?= h($x['look'][0]) ?></h2><p><?= h(tx($x['look'][1])) ?></p>
    <?php if ($x['look'][2]): ?><ul class="se__wk"><?php foreach ($x['look'][2] as $k): ?><li><a class="ln" href="<?= page_url($lang, "ishlar/$k/") ?>"><?= h($works[$k]['name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="fa"><div class="wrap fa__in"><header class="sh"><h2><?= h($t['fq_h']) ?></h2></header>
    <div><?php foreach ($x['fq'] as [$q, $a]): ?><details class="fq"><summary><?= h(tx($q)) ?><i aria-hidden="true"></i></summary><p><?= h(tx($a)) ?></p></details><?php endforeach; ?></div></div></section>
  <nav class="wrap se__more" aria-label="<?= h($t['sv_h']) ?>"><h2><?= h($t['sv_h']) ?></h2><ul><?php foreach ($all as $k => $s) if ($k !== $page): ?><li><a href="<?= page_url($lang, "$k/") ?>"><?= h($s[$lang]['name']) ?></a></li><?php endif; ?></ul></nav>
</main>
<?php page_foot();
