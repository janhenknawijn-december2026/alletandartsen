<?php
// sitemap.xml (zie .htaccess): vaste pagina's plus alle eigen praktijkpagina's.
declare(strict_types=1);
require __DIR__ . '/tandarts/gedeeld.php';
header('Content-Type: application/xml; charset=utf-8');
// Narcose Dental heeft een vaste pagina, los van het label
$paden = ['/', '/tandarts/', '/over.html', '/tandarts/almere/narcose-dental/'];
foreach (lieve_paginas() as $p) {
    $paden[] = '/tandarts/' . $p['slug'] . '/';
}
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach (array_unique($paden) as $pad) {
    echo '  <url><loc>https://alletandartsen.nl', e($pad), "</loc></url>\n";
}
echo "</urlset>\n";
