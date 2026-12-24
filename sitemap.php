<?php
/** /sitemap.xml (routed by index.php and nginx). No lastmod: a deploy touches every file, so the date would be false. */
$base = (require __DIR__ . '/app/config.php')['url'];
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', "\n";
foreach (['', ...array_map(fn($k) => "$k/", array_keys(require __DIR__ . '/app/services.php')), 'ishlar/kurstoday/', 'ishlar/arzonbek/', 'about/', 'privacy/'] as $k) {
    foreach (['/', '/ru/'] as $p) {
        echo "<url><loc>{$base}{$p}{$k}</loc>",
            "<xhtml:link rel=\"alternate\" hreflang=\"uz\" href=\"$base/$k\"/>",
            "<xhtml:link rel=\"alternate\" hreflang=\"ru\" href=\"$base/ru/$k\"/></url>\n";
    }
}
echo '</urlset>';
