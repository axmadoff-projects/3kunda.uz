<?php
/** /sitemap.xml (routed by index.php and nginx). lastmod = newest app file. */
$mod = date('Y-m-d', max(array_map('filemtime', glob(__DIR__ . '/app/*.php'))));
$base = (require __DIR__ . '/app/config.php')['url'];
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', "\n";
foreach (['', 'about/', 'privacy/', 'ishlar/kurstoday/', 'ishlar/arzonbek/'] as $k) {
    foreach (['/', '/ru/'] as $p) {
        echo "<url><loc>{$base}{$p}{$k}</loc><lastmod>$mod</lastmod>",
            "<xhtml:link rel=\"alternate\" hreflang=\"uz\" href=\"$base/$k\"/>",
            "<xhtml:link rel=\"alternate\" hreflang=\"ru\" href=\"$base/ru/$k\"/></url>\n";
    }
}
echo '</urlset>';
