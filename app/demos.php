<?php
/** Live sample sites for "what your site can look like": eight invented businesses, each in its own genre: pop art, blueprint, fashion magazine, cinema, poster, widgets, brutalism, school notebook.
 *  1em = 1% of the screen width. The same markup is the wide site and, inside .tall, the phone site (app.js clones it into the phone).
 *  3D parts: src/pictures/juicy.py -> assets/img/demo. Texts: i18n 'dm' = [tab, brand, three menu items, title lines, text, button, small extras]. */

function demo_img(string $n, int $w, int $h, string $attr = ''): string {
    return '<img src="' . asset("img/demo/$n.webp") . '" width="' . $w . '" height="' . $h . '" alt="" loading="lazy" ' . $attr . '>';
}

/** Towers for the housing site: windows light up in three waves. */
function towers(bool $line = false): string {
    mt_srand(7); $o = '';
    foreach ([[24, 292, 8, '#2a3566'], [176, 268, 7, '#33407a'], [316, 104, 8, '#1d2750'], [460, 200, 6, '#33407a'], [574, 160, 6, '#222d5c']] as [$x, $y, $n, $c]) {
        $w = $n * 15 + 13; $o .= "<rect x='$x' y='$y' width='$w' height='" . (420 - $y) . "' rx='5' " . ($line ? "class='pw'" : "fill='$c'") . "/>"; $lit = ['', '', ''];
        for ($r = $y + 14; $r < 400; $r += 19) for ($k = 0; $k < $n; $k++) {
            $p = 'M' . ($x + 9 + $k * 15) . " {$r}h9v11h-9z"; $z = mt_rand(0, 5);
            if ($z < 3) $lit[$z] .= $p; else $lit['d'] = ($lit['d'] ?? '') . $p;
        }
        if ($line) { $o .= "<path class='pl' d='" . implode('', $lit) . "'/><path class='pl' d='M" . ($x - 7) . " {$y}V420M$x " . ($y - 8) . "H" . ($x + $w) . "'/>"; continue; }
        $o .= "<path fill='#0006' d='" . implode('', $lit) . "'/>";
        for ($z = 0; $z < 3; $z++) $o .= "<path class='lit' style='--z:$z' fill='#ffd36b' d='{$lit[$z]}'/>";
    }
    return $o;
}

/** Registan-like square: portals, ribbed turquoise domes, minarets. */
function registan(): string {
    $portal = fn(int $x, int $w, int $h) => "<g transform='translate($x " . (330 - $h) . ")'><rect width='$w' height='$h' fill='#e9a850'/><rect x='7' y='7' width='" . ($w - 14) . "' height='$h' fill='#1a7fb0'/><path d='M" . ($w * .2) . " {$h}V" . ($h * .48) . "Q" . ($w * .22) . ' ' . ($h * .27) . ' ' . ($w * .5) . ' ' . ($h * .15) . 'Q' . ($w * .78) . ' ' . ($h * .27) . ' ' . ($w * .8) . ' ' . ($h * .48) . "V{$h}Z' fill='#f6cf86'/><path d='M" . ($w * .36) . " {$h}V" . ($h * .66) . 'Q' . ($w * .5) . ' ' . ($h * .45) . ' ' . ($w * .64) . ' ' . ($h * .66) . "V{$h}Z' fill='#6b3a1c'/></g>";
    $dome = function (int $x, int $y, int $r) { $o = "<g transform='translate($x $y)'><rect x='" . (-$r * .8) . "' y='0' width='" . ($r * 1.6) . "' height='" . ($r * .9) . "' fill='#d9963f'/><path d='M" . -$r . ' 0C' . (-$r * 1.18) . ' ' . (-$r * .8) . ' ' . (-$r * .3) . ' ' . (-$r * 1.05) . ' 0 ' . (-$r * 1.5) . 'C' . ($r * .3) . ' ' . (-$r * 1.05) . ' ' . ($r * 1.18) . ' ' . (-$r * .8) . " $r 0Z' fill='#12b5c4'/>";
        foreach ([-.6, -.3, 0, .3, .6] as $k) $o .= "<path d='M" . ($k * $r) . ' 0Q' . ($k * $r * 1.25) . ' ' . (-$r * .8) . ' 0 ' . (-$r * 1.42) . "' stroke='#0a8fa3' stroke-width='2.500' fill='none'/>"; return $o . '</g>'; };
    $min = fn(int $x, int $h) => "<g transform='translate($x " . (330 - $h) . ")'><path d='M0 0H22L25 {$h}H-3Z' fill='#e2a04a'/><path d='M-4 0H26V-12H-4Z' fill='#12b5c4'/><g fill='#1a7fb0'>" . implode('', array_map(fn($k) => "<path d='M0 " . (14 + $k * 26) . "H22V" . (22 + $k * 26) . "H0Z'/>", range(0, (int) ($h / 26) - 1))) . '</g></g>';
    return $dome(155, 215, 34) . $dome(470, 215, 34) . "<rect x='60' y='240' width='520' height='90' fill='#dd9a45'/>" . $portal(98, 92, 120) . $portal(430, 92, 120) . $dome(310, 175, 50) . $portal(238, 146, 176) . $min(44, 176) . $min(202, 200) . $min(396, 200) . $min(560, 176);
}

function demo(string $k, array $d): string {
    [, $brand, $menu, $title, $text, $btn, $x] = $d;
    $nav = '<p class="dm__n a"><b>' . h($brand) . '</b>' . implode('', array_map(fn($m) => '<span>' . h($m) . '</span>', $menu)) . '<i></i></p>';
    $h = '<div class="dm__h">';
    foreach ($title as $i => $l) $h .= '<span><em style="--i:' . $i . '">' . h($l) . '</em></span>';
    $h .= '</div>'; $p = '<p class="dm__p a" style="--i:5">' . h($text) . '</p>'; $b = '<b class="dm__b pop" style="--i:7">' . h($btn) . '</b>';
    $row = fn(array $r, int $i) => '<p class="a" style="--i:' . $i . '"><b>' . h($r[0]) . '</b><span>' . h($r[1]) . '</span></p>';
    switch ($k) {
        case 'burger':
            $o = '<div class="dm__a">'; foreach ([6 => [0, 0], 5 => [-4.4, 1], 4 => [-6.8, 2], 3 => [-8.2, 3], 2 => [-10.2, 4], 1 => [-11.4, 5]] as $n => [$y, $e]) $o .= demo_img("b$n", 750, 585, "style=\"--y:{$y}em;--e:" . ($e * -4.6 + 9) . "em;--i:$e\"");
            $o .= "</div>$nav$h<div class=\"dm__x\">$p$b</div><p class=\"st pop\" style=\"--i:9\"><b>" . str_replace("\u{A0}000", '&nbsp;000<br>', h(preg_replace('/ (?=000)/', "\u{A0}", $x[0]))) . '</b></p><p class="tk"><span>' . str_repeat(h($x[1]) . '! ', 40) . '</span></p>'; break;
        case 'uy':
            $o = '<div class="dm__a"><svg class="bp" viewBox="0 0 640 400" preserveAspectRatio="xMidYMax slice">' . towers(true) . '</svg><div class="rl"><svg viewBox="0 0 640 400" preserveAspectRatio="xMidYMax slice"><circle cx="150" cy="96" r="26" fill="#fff6d8"/><path d="M0 400V300H50V250H90V310H150V270H200V320H290V240H340V300H420V260H470V310H560V250H610V290H640V400Z" fill="#0004"/>' . towers() . "</svg></div><i class=\"br\"></i></div>$nav<div class=\"dm__x\">$h$p$b</div><p class=\"t1 pop\">" . h($x[0]) . '</p><p class="t2 pop">' . h($x[1]) . '</p><p class="t3 pop" style="--i:12">' . h($x[2]) . '</p>'; break;
        case 'nafis':
            $o = $nav . '<div class="dm__a">' . demo_img('care', 1200, 920) . '<i></i></div><div class="dm__x">' . "$h$p$b</div><p class=\"sn a\">" . h($x[0]) . '</p><div class="ls">' . $row($x[1], 8) . $row($x[2], 9) . $row($x[3], 10) . '</div>'; break;
        case 'auto':
            $o = '<div class="dm__a"><u></u><u></u><u></u><u></u>' . demo_img('disc', 750, 750, 'class="ds"') . '<b class="roll">' . demo_img('wheel', 750, 750) . "</b></div>$nav$h<div class=\"dm__x\">$p$b</div><div class=\"sz a\" style=\"--i:8\"><p>" . h($x[0]) . '</p>'; foreach (array_slice($x, 1) as $i => $r) $o .= '<b' . ($i === 2 ? ' class="on"' : '') . '>' . $r . '</b>'; $o .= '</div>'; break;
        case 'tour':
            $o = '<div class="dm__a"><svg viewBox="0 0 640 400" preserveAspectRatio="xMidYMax slice"><circle class="p1" cx="320" cy="190" r="118" fill="#fff1b8"/><path class="p1" d="M-40 400V230L60 150 120 205 200 130 300 215 380 160 470 220 560 130 690 240V400Z" fill="#ff7d5c"/><path class="p2" d="M-40 400V270L40 215 130 275 240 220 350 275 450 210 560 280 690 220V700H-40Z" fill="#d9466a"/><g class="p3">' . registan() . '</g><path class="p4" d="M-60 400V352Q80 328 200 350T460 346T700 352V700H-60Z" fill="#7a1f4a"/><g class="p4" fill="#3d1034"><path d="M30 400Q18 330 34 262 50 330 40 400ZM74 400Q64 350 76 300 88 350 82 400ZM590 400Q578 330 594 268 610 330 600 400ZM556 400Q548 350 558 310 568 350 564 400Z"/></g></svg></div>' . "$nav<div class=\"dm__x\">$h$p</div><div class=\"bk pop\" style=\"--i:6\">" . $row($x[0], 8) . $row($x[1], 9) . $row($x[2], 10) . '<b class="dm__b">' . h($btn) . '</b></div>'; break;
        case 'tish':
            $o = "$nav<div class=\"cd c1 pop\" style=\"--i:0\">$h$p</div><div class=\"cd c2 pop\" style=\"--i:2\"><i></i><i></i><i></i>" . '<b>' . demo_img('tooth', 1200, 1333, 'class="yl"') . demo_img('tooth', 1200, 1333, 'class="wt"') . '</b><svg class="st" viewBox="0 0 24 24"><path d="M12 0 14.500 9.500 24 12 14.500 14.500 12 24 9.500 14.500 0 12 9.500 9.500Z"/></svg></div><div class="cd c3 pop" style="--i:3"><p>' . h($x[0]) . '</p>';
            foreach ($x[1] as $i => $v) $o .= '<b style="--n:' . $i . '">' . $v . '</b>';
            $o .= '</div><div class="cd c4 pop" style="--i:4"><p>' . h($x[2]) . '</p><b>' . h($x[3]) . '</b></div><div class="cd c5 pop" style="--i:5"><svg viewBox="0 0 100 100"><circle cx="30" cy="34" r="6"/><circle cx="70" cy="34" r="6"/><path d="M18 54Q50 98 82 54Z"/></svg></div>'; break;
        case 'sport':
            $w = h($x[0]); $o = "$nav<div class=\"g1\">$h$p</div><div class=\"dm__a\">"; for ($r = 0; $r < 4; $r++) $o .= '<span>' . str_repeat("$w ", 8) . '</span>';
            $o .= '<b>' . demo_img('dumb', 677, 573) . '</b></div><div class="g2">' . $row($x[1], 4) . $row($x[2], 5) . $row($x[3], 6) . '</div><b class="dm__b a" style="--i:7">' . h($btn) . '</b>'; break;
        default:
            $o = '<div class="dm__a">'; foreach ([1 => [480, 370], 2 => [414, 393], 3 => [376, 375], 4 => [308, 284]] as $n => [$iw, $ih]) $o .= '<b style="--i:' . $n . '">' . demo_img("l$n", $iw, $ih) . '</b>';
            $o .= "</div>$nav<div class=\"dm__x\">$h" . '<svg class="ul" viewBox="0 0 300 24"><path pathLength="1" d="M4 14Q40 2 76 14T148 14T220 14T296 10"/></svg>' . "$p$b</div><p class=\"qz pop\" style=\"--i:9\"><span>" . h($x[0]) . "</span><b>{$x[1]}</b><b class=\"ok\">{$x[2]}</b><b>{$x[3]}</b></p>";
    }
    return "<div class=\"dm dm--$k\">$o</div>";
}
