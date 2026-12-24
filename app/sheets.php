<?php
/** Live screens of the six steps: one sample site ("Sharbat", invented) is planned, drawn, built, run and launched.
 *  1em = 1% of the sheet width. Classes a (rise), pop, gx, gy (grow), wipe = hidden until the sheet gets .is-on (app.js); --i is the order. */

/** Citrus slice; colours come from --rind and --pulp. */
function citrus(string $cl = ''): string { return '<svg class="cz ' . $cl . '" viewBox="0 0 100 100"><use href="#cz"/></svg>'; }

/** A glass of juice. */
function glass(string $cl = ''): string {
    return '<svg class="gl ' . $cl . '" viewBox="0 0 150 220"><path d="M92 6 74 200" stroke="#fff" stroke-width="9" stroke-linecap="round"/><path d="M92 6 74 200" stroke="#000" stroke-width="9" stroke-dasharray="9 13"/>'
        . '<path d="M18 58H122L108 204Q107 214 97 214H43Q33 214 32 204Z" fill="var(--pulp)"/><path d="M18 58H122L120.500 74H19.500Z" fill="#fff" opacity=".45"/>'
        . '<g fill="#fff" opacity=".5"><rect x="38" y="84" width="27" height="27" rx="6" transform="rotate(-14 51 97)"/><rect x="74" y="98" width="27" height="27" rx="6" transform="rotate(18 87 111)"/><rect x="46" y="124" width="25" height="25" rx="6" transform="rotate(24 58 136)"/></g>'
        . '<path d="M10 40H130L115 206Q114 218 102 218H38Q26 218 25 206Z" fill="none" stroke="currentColor" stroke-width="5" stroke-linejoin="round"/><svg x="86" y="6" width="62" height="62" viewBox="0 0 100 100"><use href="#cz"/></svg></svg>';
}

/** The sample site itself. */
function sharbat(array $s): string {
    $o = '<div class="sb"><p class="sb__n a"><b>Sharbat</b>';
    foreach ($s['nav'] as $x) $o .= '<span>' . h($x) . '</span>';
    $o .= '<i>UZ / RU</i></p><div class="sb__t">';
    foreach ($s['h'] as $k => $x) $o .= '<h4 class="a" style="--i:' . ($k + 1) . '">' . h($x) . '</h4>';
    $o .= '<p class="a" style="--i:4">' . h($s['p']) . '</p><b class="sb__b pop" style="--i:5">' . h($s['btn']) . '</b></div>'
        . '<div class="sb__v pop" style="--i:3">' . glass() . citrus('c1') . citrus('c2') . '</div><div class="sb__c">';
    foreach ($s['cards'] as $k => [$n, $p]) $o .= '<div class="a k' . $k . '" style="--i:' . ($k + 6) . '">' . glass() . '<p><b>' . h($n) . '</b>' . h($p) . '</p><i></i></div>';
    return $o . '</div></div>';
}

function sheets(array $s): void {
    $i = fn(int $n) => ' style="--i:' . $n . '"';
    ?>
<svg width="0" height="0" class="sr"><symbol id="cz" viewBox="0 0 100 100"><circle cx="50" cy="50" r="50" fill="var(--rind)"/><circle cx="50" cy="50" r="44" fill="#fff"/><g fill="var(--pulp)" stroke="var(--pulp)" stroke-width="3" stroke-linejoin="round"><?php for ($k = 0; $k < 9; $k++): ?><path d="M50 44 38.500 14.500Q50 9 61.500 14.500Z" transform="rotate(<?= $k * 40 ?> 50 50)"/><?php endfor; ?></g></symbol></svg>
<div class="sheet s1">
  <div class="s1__c"><?php foreach ($s['chat'] as $k => [$who, $x]): ?><p class="pop is-<?= $who ?>"<?= $i($k * 3) ?>><?php if ($who === 'v'): ?><i></i><?php foreach ([4, 8, 13, 7, 16, 11, 18, 9, 14, 6, 12, 17, 8, 5] as $b): ?><u style="height:<?= $b / 10 ?>em"></u><?php endforeach; endif; ?><?= h($x) ?></p><?php endforeach; ?></div>
  <div class="s1__p"><h4 class="a"<?= $i(3) ?>><?= h($s['plan']) ?></h4><b class="gy"<?= $i(5) ?>></b><?php foreach ($s['tree'] as $k => [$n, $x]): ?><p class="a"<?= $i(5 + $k * 2) ?>><i class="pop"<?= $i(8 + $k * 2) ?>></i><b><?= h($n) ?></b><span><?= h($x) ?></span></p><?php endforeach; ?></div>
</div>
<div class="sheet s2">
  <div class="s2__l"><p class="a"><?= h($s['colors']) ?></p><div><?php for ($k = 0; $k < 4; $k++): ?><i class="pop"<?= $i($k + 1) ?>></i><?php endfor; ?></div><p class="a"<?= $i(5) ?>><?= h($s['font']) ?></p><b class="a"<?= $i(6) ?>>Aa</b></div>
  <div class="s2__a"><?= sharbat($s) ?></div>
  <div class="s2__ph a"<?= $i(9) ?>><?= sharbat($s) ?></div>
  <p class="s2__m"><svg viewBox="0 0 20 20"><path d="M2 2 18 9 11 11 9 18Z"/></svg><span>3K Design</span></p>
</div>
<div class="sheet s3">
  <pre class="s3__c"><?php foreach (['<header>', '  <b>Sharbat</b>', '</header>', '<h1>' . $s['h'][0], '  ' . $s['h'][1], '</h1>', '<a class="btn">', '  ' . $s['btn'], '</a>', '<ul class="menu">', '  <li>' . $s['cards'][0][0], '  <li>' . $s['cards'][1][0], '  <li>' . $s['cards'][2][0], '</ul>'] as $k => $x): ?><span class="wipe"<?= $i($k) ?>><?= h($x) ?></span><?php endforeach; ?></pre>
  <div class="s3__v"><p><i></i><i></i><i></i></p><?= sharbat($s) ?></div>
  <p class="s3__k"><?php foreach ($s['ready'] as $k => $x): ?><span class="pop"<?= $i(9 + $k * 2) ?>><?= h($x) ?></span><?php endforeach; ?></p>
</div>
<div class="sheet s4">
  <div class="s4__m"><b>Sharbat</b><?php foreach ($s['menu'] as $k => $x): ?><span<?= $k ? '' : ' class="on"' ?>><?= h($x) ?></span><?php endforeach; ?></div>
  <div class="s4__b"><h4><?= h($s['menu'][0]) ?></h4>
    <div class="s4__g"><?php foreach ([38, 52, 44, 66, 58, 82, 100] as $k => $x): ?><i class="gy" style="--i:<?= $k ?>;height:<?= $x ?>%"></i><?php endforeach; ?></div>
    <?php foreach ($s['orders'] as $k => [$n, $q, $p]): ?><p class="a"<?= $i(4 + $k * 3) ?>><b><?= h($n) ?></b><span><?= h($q) ?></span><span><?= h($p) ?></span><em><?= h($s['new']) ?></em></p><?php endforeach; ?></div>
  <div class="s4__ph"><p>Telegram</p><?php foreach ($s['orders'] as $k => [$n, $q, $p]): ?><div class="pop"<?= $i(5 + $k * 3) ?>><b><?= h($s['order']) ?></b><?= h("$n, $q") ?><br><?= h($p) ?><em><?= h($s['accept']) ?></em></div><?php endforeach; ?></div>
</div>
<div class="sheet s5">
  <p class="s5__u a"><svg viewBox="0 0 24 24"><path class="s5__k" d="M7 11V7a5 5 0 0 1 10 0v4"/><rect x="4" y="10.500" width="16" height="11.500" rx="3"/></svg><span class="wipe"<?= $i(2) ?>>sharbat.uz</span></p>
  <?php foreach ($s['on'] as $k => [$n, $x]): ?><p class="s5__r a"<?= $i(5 + $k * 3) ?>><b><?= h($n) ?></b><span><?= h($x) ?></span><i style="--i:<?= 8 + $k * 3 ?>"></i></p><?php endforeach; ?>
</div>
<div class="sheet s6"><?= sharbat($s) ?><p class="s6__o a"<?= $i(11) ?>><i></i><b><?= h($s['order']) ?></b><?= h($s['orders'][0][0] . ', ' . $s['orders'][0][1]) ?></p></div>
<?php
}
