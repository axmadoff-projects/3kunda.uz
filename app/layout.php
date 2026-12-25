<?php
require_once __DIR__ . '/Lead.php';
/** Shared head, header and footer. Uses $t, $lang, $config, $page from index.php. */

/** Fill {price}/{days} placeholders. */
function tx(string $s): string {
    global $config;
    return strtr($s, ['{price}' => money($config['price']), '{days}' => (string) $config['days'], '{years}' => (string) ((int) date('Y') - 2016)]);
}

/** Path of the same page in the other language, or in $l. */
function page_url(string $l, string $key): string { return ($l === 'ru' ? '/ru/' : '/') . $key; }

function tg_href(string $fallback = '#aloqa'): string {
    global $config;
    return $config['telegram'] !== '' ? $config['telegram'] : $fallback;
}

/** Brand mark: a cube that counts the days, 1, 2, 3, done. It rests on 3. */
function k3_cube(): string {
    $f = ['M3 0H14V24H6.5V6.5H3Z', 'M0 0H14Q20 0 20 6V9Q20 14.75 14 14.75H7.5V17.5H20V24H0V15Q0 9.25 6 9.25H12.5V6.5H0Z', 'M0 0H14Q20 0 20 6V8Q20 11 18 12Q20 13 20 16V18Q20 24 14 24H0V17.5H12.5V14.75H6V9.25H12.5V6.5H0Z', 'M0 12.5 4.500 8 8.500 12 16 4.500 20.500 9 8.500 21Z'];
    return '<i class="cube" aria-hidden="true"><i>' . implode('', array_map(fn($p) => '<b><svg viewBox="0 0 20 24"><path d="' . $p . '"/></svg></b>', $f)) . '</i></i>';
}

/** Logo link. */
function k3_logo(): string {
    global $lang;
    return '<a class="logo" href="' . page_url($lang, '') . '" aria-label="3 kunda">' . k3_cube() . '<span><b>kunda</b></span></a>';
}

/** Three working days starting tomorrow (Tashkent), as "26 декабря". */
function three_days(): array {
    global $t;
    $d = new DateTimeImmutable('now', new DateTimeZone('Asia/Tashkent'));
    return array_map(fn(int $n) => strtr($t['date'], ['{d}' => $d->modify("+$n day")->format('j'), '{m}' => $t['months'][(int) $d->modify("+$n day")->format('n') - 1]]), [1, 2, 3]);
}

/** Primary button. */
function btn(string $href, string $label): string { return '<a class="btn" href="' . h($href) . '">' . h($label) . '</a>'; }

/** Phone + Telegram links (phone is a test placeholder until the real one is set in config). */
function contacts(): string {
    global $t, $config;
    $tel = preg_replace('/[^\d+]/', '', $config['phone']);
    $tg = $config['telegram'] !== ''
        ? '<a href="' . h($config['telegram']) . '" target="_blank" rel="noopener">' . h($t['tg_l']) . '</a>'
        : '<span>' . h($t['tg_l']) . ' (' . h($t['tg_soon']) . ')</span>';
    return '<a href="tel:' . h($tel) . '">' . h($config['phone']) . '</a>' . $tg;
}

/** Ad counters switched on in the admin panel; every value was checked there. */
function ad_counters(): array {
    global $config;
    return array_filter((array) json_decode((string) @file_get_contents($config['storage'] . '/crm/counters.json'), true));
}

function page_head(string $title, string $desc, string $key, string $ld = ''): void {
    global $t, $lang, $config, $page;
    $base = $config['url'];
    $other = $lang === 'ru' ? 'uz' : 'ru';
    ?><!DOCTYPE html>
<html lang="<?= $lang ?>"<?= $lang === 'uz' ? ' translate="no"' : '' ?> class="no-js" data-theme="dark">
<head>
<meta charset="utf-8">
<?php if ($lang === 'uz'): // browsers offer to translate Uzbek pages ?><meta name="google" content="notranslate"><?php endif; ?>
<script>(function(r){r.className='js';try{var t=localStorage.getItem('k3t');if(t==='light')r.dataset.theme=t;else if(t==='mix')delete r.dataset.theme}catch(e){}})(document.documentElement)</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<?php if ($page === '404'): ?><meta name="robots" content="noindex">
<?php else: ?><link rel="canonical" href="<?= $base . page_url($lang, $key) ?>">
<link rel="alternate" hreflang="uz" href="<?= $base . page_url('uz', $key) ?>">
<link rel="alternate" hreflang="ru" href="<?= $base . page_url('ru', $key) ?>">
<link rel="alternate" hreflang="x-default" href="<?= $base . page_url('uz', $key) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="3kunda">
<meta property="og:locale" content="<?= $t['locale'] ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= $base . page_url($lang, $key) ?>">
<meta property="og:image" content="<?= $base . asset('og-' . $lang . '.jpg') ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#000000">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="/assets/fonts/madefor-<?= $lang === 'ru' ? 'cyrillic' : 'latin' ?>.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
<?= $ld ?>
</head>
<body id="top">
<header class="hd dk">
  <?= k3_logo() ?>
  <div class="hd__mid">
    <nav class="hd__nav" aria-label="<?= h($t['menu']) ?>"><?php foreach (array_slice($t['nav'], 0, 5, true) as $id => $label): ?><a href="<?= page_url($lang, '') ?>#<?= $id ?>"><span><?= h($label) ?></span></a><?php endforeach; ?></nav>
    <?php if ($page === 'home'): ?><p class="hd__now" aria-hidden="true"><span><?php foreach ($t['now'] as $id => $label): ?><b data-id="<?= $id ?>"><?= h($label) ?></b><?php endforeach; ?></span></p><?php endif; ?>
  </div>
  <a class="hd__lang" href="<?= page_url($other, $page === '404' ? '' : $key) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= h($t['lang_other']) ?></a>
  <a class="hd__cta" href="<?= page_url($lang, '') ?>#brif"><?= h($t['cta']) ?></a>
  <button class="hd__th js-theme" type="button" data-l="<?= h(implode('|', $t['th'])) ?>" aria-label="<?= h($t['th'][0]) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18Z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.500"/><path d="M12 1.500v3M12 19.500v3M1.500 12h3M19.500 12h3M4.600 4.600l2.100 2.100M17.300 17.300l2.100 2.100M19.400 4.600l-2.100 2.100M6.700 17.300l-2.100 2.100"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.500 14.500A9 9 0 0 1 9.500 3.500a9 9 0 1 0 11 11Z"/></svg></button>
  <button class="hd__menu js-menu" type="button" aria-controls="menu" aria-expanded="false" aria-label="<?= h($t['menu']) ?>"><i></i><i></i><i></i></button>
</header>
<nav class="menu dk" id="menu" aria-label="<?= h($t['menu']) ?>" hidden>
  <div class="slats" aria-hidden="true"><i></i><i></i><i></i></div>
  <div class="menu__in">
    <div class="menu__l"><?php foreach (array_slice($t['nav'], 0, 6, true) as $id => $label): ?><a href="<?= page_url($lang, '') ?>#<?= $id ?>"><span><?= h($label) ?></span></a><?php endforeach; ?></div>
    <div class="menu__3" aria-hidden="true"><?= k3_cube() ?></div>
    <p class="menu__ct"><?= contacts() ?><a href="<?= page_url($lang, 'about/') ?>"><?= h($t['about']) ?></a><a href="<?= page_url($other, $page === '404' ? '' : $key) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= h($t['lang_other']) ?></a></p>
  </div>
</nav>
<?php
}

function page_foot(): void {
    global $t, $lang;
    ?>
<footer class="ft lm over" id="aloqa">
  <div class="wrap">
    <?php $days = three_days(); ?>
    <div class="ft__top"><h2><?= strtr(h($t['ft_h']), ['{date}' => '<span>' . h($days[2]) . '</span>']) ?></h2><?= btn(page_url($lang, '') . '#brif', $t['cta']) ?></div>
    <ol class="ft__d"><?php foreach ($days as $k => $d): ?><li><b><?= h($d) ?></b><span><?= h($t['ft_days'][$k]) ?></span></li><?php endforeach; ?></ol>
    <div class="ft__in">
      <nav aria-label="<?= h($t['sv_nav']) ?>"><h3><?= h($t['sv_nav']) ?></h3><?php foreach (require __DIR__ . '/services.php' as $k => $s): ?><a href="<?= page_url($lang, "$k/") ?>"><?= h($s[$lang]['name']) ?></a><?php endforeach; ?></nav>
      <nav aria-label="<?= h($t['ft_nav']) ?>"><h3><?= h($t['ft_nav']) ?></h3><?php foreach (array_slice($t['nav'], 0, 6, true) as $id => $label): ?><a href="<?= page_url($lang, '') ?>#<?= $id ?>"><?= h($label) ?></a><?php endforeach; ?></nav>
      <nav aria-label="<?= h($t['wk_h']) ?>"><h3><?= h($t['wk_h']) ?></h3><?php foreach (require __DIR__ . '/works.php' as $k => $w): ?><a href="<?= !empty($w['case']) ? page_url($lang, "ishlar/$k/") : h($w['link'][$lang]) . '" target="_blank" rel="noopener' ?>"><?= h(str_replace('{l}', $lang, $w['name'])) ?></a><?php endforeach; ?></nav>
      <div class="ft__ct"><h3><?= h($t['ft_ct']) ?></h3><?= contacts() ?><a href="<?= page_url($lang, 'about/') ?>"><?= h($t['about']) ?></a><a href="<?= page_url($lang, 'privacy/') ?>"><?= h($t['privacy']) ?></a></div>
      <div class="ft__b"><p><?= h($t['ft_about']) ?></p><a class="ln" href="#top"><?= h($t['ft_top']) ?></a><small>© <?= date('Y') ?> 3kunda</small></div>
    </div>
  </div>
  <div class="ft__w" aria-hidden="true"><?= k3_cube() ?><?php foreach (str_split('kunda') as $i => $c): ?><b style="--i:<?= $i ?>"><?= $c ?></b><?php endforeach; ?></div>
</footer>
<script id="ax-i18n" type="application/json"><?= json_encode(['err' => $t['f_err']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if ($ads = ad_counters()): ?><script id="k3-ads" type="application/json"><?= json_encode($ads) ?></script>
<?php endif; ?><script src="<?= asset('track.js') ?>" defer></script>
<script src="<?= asset('app.js') ?>" defer></script>
</body>
</html>
<?php
}
