<?php
/** Home page (uz at /, ru at /ru/). Hero, six steps in one pinned scene (each step is a layer of the site), the year after launch, our agents, sample sites, works, price and guarantee, other services, FAQ, and only then the order form (the only form). */
$base = $config['url'];
$home = $base . page_url($lang, '');
$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'WebSite', '@id' => $base . '/#site', 'url' => $home, 'name' => '3kunda', 'inLanguage' => $lang],
        ['@type' => 'ProfessionalService', '@id' => $base . '/#org', 'name' => '3kunda', 'url' => $base . '/', 'logo' => $base . '/icon-512.png', 'foundingDate' => '2016', 'areaServed' => 'UZ',
         'makesOffer' => ['@type' => 'Offer', 'name' => tx($t['title']), 'price' => (string) $config['price'], 'priceCurrency' => 'UZS']],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => tx($q[0]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tx($q[1])]], $t['fq'])],
    ],
];
page_head(tx($t['title']), tx($t['desc']), '', '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
require __DIR__ . '/sheets.php';
require __DIR__ . '/demos.php';
$works = require __DIR__ . '/works.php';
?>
<main>
<div class="show" id="show">
  <div class="stage">
    <?php foreach (['mist', 'black', 'lime'] as $x): ?><div class="slats wash wash--<?= $x ?>" aria-hidden="true"><i></i><i></i><i></i></div><?php endforeach; ?>
    <div class="num" aria-hidden="true"><b>1</b><b>2</b><b>3</b></div>
    <section class="hx dk">
      <h1><?php foreach ($t['h1'] as $line): ?><span><i><?= h(tx($line)) ?></i> </span><?php endforeach; ?></h1>
      <p class="hx__lead"><?= h(tx($t['lead'])) ?></p>
      <p class="hx__go"><a class="btn" href="#brif"><?= h($t['cta']) ?></a> <a class="ln" href="#etaplar"><?= h($t['see']) ?></a></p>
    </section>
    <div class="deck" aria-hidden="true"><?php sheets($t['scr']); ?></div>
    <ol class="caps"><?php foreach ($t['steps'] as $k => [, $d, $n, $x, $li]): ?>
      <li class="<?= ['', 'dk', 'lm'][intdiv($k, 2)] ?>"><p class="caps__d"><?= h($d) ?></p><h2><?= h($n) ?></h2><p><?= h($x) ?></p><dl><?php foreach ($li as $j => $i): ?><div><dt><?= h($t['io'][$j]) ?></dt><dd><?= h($i) ?></dd></div><?php endforeach; ?></dl><?php if ($k === 5) echo btn('#brif', $t['cta']); ?></li><?php endforeach; ?></ol>
    <div class="rail" aria-hidden="true"><?php foreach ($t['steps'] as $x): ?><i><b></b></i><?php endforeach; ?></div>
  </div>
  <div class="slats open" aria-hidden="true"><i></i><i></i><i></i></div>
  <i class="show__to" id="etaplar"></i>
</div>

<section class="yr over" id="yil">
  <div class="wrap">
    <header class="sh"><h2><?= h($t['yr_h']) ?></h2><p><?= h($t['yr_p']) ?></p></header>
    <div class="yr__t">
      <p class="yr__a" aria-hidden="true"><?php foreach ($t['yr_a'] as $x): ?><span><?= h($x) ?></span><?php endforeach; ?></p>
      <?php foreach ($t['yr'] as $k => [$n, $x]): ?><div class="yr__r"><div><h3><?= h($n) ?></h3><p><?= h($x) ?></p></div><i aria-hidden="true"<?= $k < 2 ? ' class="is-on"' : ($k === 4 ? ' class="is-dots"' : '') ?>><b></b></i></div><?php endforeach; ?>
    </div>
    <p class="yr__n"><?= h($t['yr_after']) ?></p>
  </div>
</section>

<section class="ag dk over" id="agentlar">
  <div class="wrap">
    <header class="sh"><h2><?= h(tx($t['ag_h'])) ?></h2><p><?= h($t['ag_p']) ?></p></header>
    <div class="ag__t">
      <p class="ag__l" aria-hidden="true"><?php foreach ($t['ag_l'] as $x): ?><span><?= h($x) ?></span><?php endforeach; ?></p>
      <ol><?php foreach ($t['ag'] as $k => [$n, $x]): ?><li style="--i:<?= $k ?>"><h3><?= h($n) ?></h3><p><?= h($x) ?></p><i aria-hidden="true"><b></b></i></li><?php endforeach; ?></ol>
    </div>
    <div class="ag__m"><h3><?= h($t['hm_h']) ?></h3><p><?= h(tx($t['hm_p'])) ?></p></div>
  </div>
  <div class="ai" aria-label="<?= h($t['ai_kicker']) ?>" role="group">
    <?php $logos = require __DIR__ . '/ai-logos.php'; ?>
    <svg width="0" height="0" class="sr" aria-hidden="true"><?php foreach ($logos as $k => $l): ?><symbol id="ai<?= $k ?>" viewBox="0 0 24 24"><path d="<?= $l[2] ?>"/></symbol><?php endforeach; ?></svg>
    <div class="ai__track"><?php for ($r = 0; $r < 2; $r++): foreach ($logos as $k => $l): ?><span<?= $r ? ' aria-hidden="true"' : '' ?>><svg aria-hidden="true"><use href="#ai<?= $k ?>"/></svg><?= h($l[0]) ?></span><?php endforeach; endfor; ?></div>
  </div>
</section>

<section class="sm over" id="namuna" data-d="burger">
  <div class="wrap"><header class="sh sh--c"><h2><?= h($t['sm_h']) ?></h2><p><?= h($t['sm_p']) ?></p></header></div>
  <div class="sm__tabs" role="tablist"><?php $n = 0; foreach ($t['dm'] as $k => $d): ?><button type="button" role="tab" id="st-<?= $k ?>" aria-controls="sp-<?= $k ?>" aria-selected="<?= $n ? 'false' : 'true' ?>"<?= $n++ ? ' tabindex="-1"' : '' ?>><?= h($d[0]) ?></button><?php endforeach; ?></div>
  <div class="sm__box">
    <div class="sm__win"><?php $n = 0; foreach ($t['dm'] as $k => $d): ?><div role="tabpanel" id="sp-<?= $k ?>" data-k="<?= $k ?>" aria-labelledby="st-<?= $k ?>"<?= $n++ ? '' : ' class="is-on"' ?>><?= demo($k, $d) ?></div><?php endforeach; ?></div>
    <div class="sm__ph tall" aria-hidden="true"></div>
  </div>
  <p class="sm__go" data-like="<?= h($t['sm_like']) ?>"><?= btn('#brif', $t['sm_go']) ?></p>
</section>

<section class="wk dk over" id="ishlar">
  <div class="wk__s">
    <div class="wk__v"><div class="wk__l">
      <header class="wk__h"><h2><?= h($t['wk_h']) ?></h2><p><?= h($t['wk_p']) ?></p></header>
      <?php $of = null; $nav = []; $ti = 0; foreach ($works as $k => $w): [$kind, $short, $li, $facts] = $w[$lang]; $case = !empty($w['case']); $new = $of && $of !== $w['of']; $of = $w['of']; $nav[$works[$of]['name']][$ti++] = $w['tab'][$lang]; ?>
      <article class="work" <?= $new ? 'data-new ' : '' ?>style="--bg:<?= $w['bg'] ?>">
        <div class="work__t">
          <p class="work__k"><?= h($kind) ?></p><h3><?= h(str_replace('{l}', $lang, $w['name'])) ?></h3><p class="work__p"><?= h($short) ?></p>
          <ul><?php foreach ($li as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ul>
          <dl><?php foreach ($facts as [$a, $b]): ?><div><dd><?= h($a) ?></dd><dt><?= h($b) ?></dt></div><?php endforeach; ?></dl>
          <p class="work__go"><?php if ($case): ?><a class="btn" href="<?= page_url($lang, "ishlar/$k/") ?>"><?= h($t['wk_more']) ?></a> <?php endif; ?><a class="<?= $case ? 'ln' : 'btn' ?>" href="<?= h($w['link'][$lang]) ?>" target="_blank" rel="noopener"><?= h($t['wk_open']) ?></a></p>
        </div>
        <div class="work__v work__v--<?= count($w['img']) . $w['img'][0][0] ?>" aria-hidden="true"><?php foreach ($w['img'] as $i => [$cl, $f, $iw, $ih]): ?><img class="is-<?= $cl ?>" style="--k:<?= $i + 1 ?><?= $case && !$i ? ";view-transition-name:w-$k" : '' ?>" src="<?= asset('img/' . str_replace('{l}', $lang, $f) . '.webp') ?>" width="<?= $iw ?>" height="<?= $ih ?>" alt="" loading="lazy"><?php endforeach; ?></div>
      </article>
      <?php endforeach; ?>
      <article class="work work--you lm" data-new><h3><?= h($t['wk_you'][0]) ?></h3><p><?= h($t['wk_you'][1]) ?></p><?= btn('#brif', $t['cta']) ?></article>
    </div></div>
    <div class="wk__c"><button type="button" class="js-wk" data-d="-1" aria-label="<?= h($t['wk_prev']) ?>"></button><button type="button" class="js-wk" data-d="1" aria-label="<?= h($t['wk_next']) ?>"></button>
      <div class="wk__n"><?php $nav[''][$ti] = $t['wk_mine']; foreach ($nav as $name => $tabs): ?><p><?php if ($name): ?><span><?= h($name) ?></span><?php endif; ?><?php foreach ($tabs as $n => $tab): ?><button type="button" class="js-wt" data-i="<?= $n ?>"<?= $n ? '' : ' aria-current="true"' ?>><?= h($tab) ?></button><?php endforeach; ?></p><?php endforeach; ?></div></div>
  </div>
</section>

<section class="pr over" id="narx">
  <div class="wrap">
    <div class="tag">
      <h2 class="pr__h"><?= h($t['pr_h']) ?></h2>
      <p class="pr__n"><span class="sr"><?= money($config['price']) ?></span><?php foreach (str_split((string) $config['price']) as $i => $n): ?><span class="od" style="--i:<?= $i ?>;--n:<?= $n ?: 10 ?>" aria-hidden="true"><i><?= implode('<br>', range(0, 9)) ?><br>0</i><?= $n ?></span><?php endforeach; ?> <small><?= h($t['sum']) ?></small></p>
      <div class="tag__b">
        <div class="rc"><div class="rc__p">
          <h3><?= h($t['rc'][0]) ?></h3>
          <ul><?php foreach ($t['rc_l'] as $x): ?><li><span><?= h($x) ?></span><b><?= h($t['rc'][1]) ?></b></li><?php endforeach; ?></ul>
          <p class="rc__t"><span><?= h($t['rc'][2]) ?></span><b><?= money($config['price']) . ' ' . h($t['sum']) ?></b></p>
          <p class="rc__s"><?= h($t['rc'][3]) ?></p>
        </div></div>
        <div class="tag__r"><h3><?= h($t['gr_h']) ?></h3><ol><?php foreach ($t['gr'] as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ol><?= btn('#brif', $t['cta']) ?></div>
      </div>
    </div>
  </div>
</section>

<section class="sv over" id="xizmatlar">
  <div class="wrap">
    <header class="sh"><h2><?= h($t['sv_h']) ?></h2><p><?= h($t['sv_p']) ?></p></header>
    <?php $sk = ['internet-dokon', 'crm-tizim', 'telegram-bot', 'mobil-ilova']; foreach ($t['services'] as $i => [$n, $x, $more]): ?><details class="sv__r"><summary><span><?= h($n) ?></span><small><?= h($x) ?></small><i aria-hidden="true"></i></summary><p><?= h($more) ?><?php if (isset($sk[$i])): ?> <a class="ln" href="<?= page_url($lang, "$sk[$i]/") ?>" aria-label="<?= h($t['sv_more'] . ': ' . $n) ?>"><?= h($t['sv_more']) ?></a><?php endif; ?></p></details><?php endforeach; ?>
  </div>
</section>

<section class="fa" id="savollar">
  <div class="wrap fa__in">
    <header class="sh"><h2><?= h($t['fq_h']) ?></h2></header>
    <div><?php foreach ($t['fq'] as [$q, $a]): ?>
      <details class="fq"><summary><?= h(tx($q)) ?><i aria-hidden="true"></i></summary><p><?= h(tx($a)) ?></p></details>
    <?php endforeach; ?></div>
  </div>
</section>

<section class="bf over" id="brif">
  <div class="wrap">
    <header class="sh"><h2><?= h($t['bf_h']) ?></h2><p><?= h($t['bf_p']) ?></p></header>
    <form class="quiz js-lead js-quiz" action="/api/lead.php" method="post" novalidate>
      <input type="hidden" name="type" value="brief"><input type="hidden" name="lang" value="<?= $lang ?>"><input type="hidden" name="csrf" value="<?= (new Lead($config['storage']))->token() ?>">
      <input class="lf__hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="quiz__q">
        <p class="quiz__n"><?= h($t['bf_step']) ?> <b class="js-qn">1</b> / 5</p>
        <?php $radio = function (int $n, string $name, array $o) use ($t) { ?>
        <fieldset class="quiz__st"><legend><?= h($t['bf_q'][$n]) ?></legend><div class="opts"><?php foreach ($o as $v => $l): ?><label class="opt"><input type="radio" name="<?= $name ?>" value="<?= $v ?>" required><span><?= h($l) ?></span></label><?php endforeach; ?></div></fieldset>
        <?php }; $radio(0, 'biz', $t['bf_biz']); ?>
        <fieldset class="quiz__st"><legend><?= h($t['bf_q'][1]) ?> <small><?= h($t['bf_need_hint']) ?></small></legend><div class="opts"><?php foreach ($t['bf_need'] as $v => $l): ?><label class="opt"><input type="checkbox" name="need[]" value="<?= $v ?>"<?= $v === 'site' ? ' checked' : '' ?>><span><?= h($l) ?></span></label><?php endforeach; ?></div></fieldset>
        <?php $radio(2, 'has', $t['bf_has']); $radio(3, 'when', $t['bf_when']); ?>
        <fieldset class="quiz__st"><legend><?= h($t['bf_q'][4]) ?></legend>
          <label class="lf__f"><span><?= h($t['bf_note']) ?></span><textarea name="note" maxlength="500" rows="2" placeholder="<?= h($t['bf_note_ph']) ?>"></textarea></label>
          <div class="lf__row"><label class="lf__f"><span><?= h($t['f_name']) ?></span><input name="name" autocomplete="name" maxlength="60"></label>
          <label class="lf__f"><span><?= h($t['f_phone']) ?></span><i class="lf__in"><b aria-hidden="true">+998</b><input name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="90 123 45 67" required></i></label></div>
          <p class="quiz__agree"><?= h($t['f_agree']) ?></p>
        </fieldset>
        <div class="quiz__nav">
          <button class="ln js-back" type="button" hidden><?= h($t['bf_back']) ?></button>
          <button class="btn js-next-q" type="button"><?= h($t['bf_next']) ?></button>
          <button class="btn js-send" type="submit" hidden><?= h($t['bf_send']) ?></button>
        </div>
        <div class="done lm" aria-hidden="true"><?= k3_cube() ?><p class="done__h"><span><?= h($t['bf_done_h']) ?></span></p><p class="done__p"><?= h($t['bf_done_p']) ?></p>
          <ol><?php foreach (three_days() as $k => $d): ?><li style="--i:<?= $k ?>"><b><?= h($d) ?></b><span><?= h($t['ft_days'][$k]) ?></span></li><?php endforeach; ?></ol></div>
        <p class="lf__msg" role="status" aria-live="polite" data-ok="<?= h($t['bf_done_h'] . '. ' . $t['bf_done_p']) ?>"></p>
      </div>
      <div class="next"><h3><?= h($t['bf_n'][0]) ?></h3><ol><?php foreach (array_slice($t['bf_n'], 1) as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ol></div>
    </form>
  </div>
</section>
</main>
<script src="<?= asset('lenis.min.js') ?>" defer></script>
<?php page_foot();
