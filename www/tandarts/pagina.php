<?php
// Eigen, vindbare pagina van een Lieve Tandarts: /tandarts/<plaats>/<praktijk>/ (zie .htaccess).
// Andere praktijken gaan door naar praktijk.php.
declare(strict_types=1);
require __DIR__ . '/plaatsen-gedeeld.php';

$alle = lieve_paginas();
$p = $alle[(string)($_GET['slug'] ?? '')] ?? null;
if (!$p || $p['oms'] === null) {
    require __DIR__ . '/praktijk.php';
    exit;
}
$basis = 'https://alletandartsen.nl';
$url = $basis . '/tandarts/' . $p['slug'] . '/';
$telnr = $p['tel'] ? preg_replace('/[^0-9+]/', '', $p['tel']) : null;
$adres = preg_match('/^(.*?),\s*(\d{4}\s?[A-Z]{2}),\s*(.*)$/', (string)$p['adres'], $m) ? $m : null;
$inNaam = str_contains(mb_strtolower($p['naam']), mb_strtolower($p['plaats']));
$titel = $p['naam'] . ($inNaam ? ' | Tandarts met aandacht voor angst' : ' | Tandarts in ' . $p['plaats']);
$oms = $p['kort'] ?? mb_strimwidth(preg_replace('/\s+/', ' ', $p['oms']), 0, 155, '…');
$foto = $p['foto'] ? $basis . '/' . $p['foto'] : null;
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Dentist',
    'name' => $p['naam'],
    'url' => $p['site'],
    'telephone' => $telnr ? preg_replace('/^0/', '+31', $telnr) : null,
    'image' => $foto,
    'address' => $adres ? ['@type' => 'PostalAddress', 'streetAddress' => $adres[1], 'postalCode' => $adres[2], 'addressLocality' => $adres[3], 'addressCountry' => 'NL'] : null,
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $p['lat'], 'longitude' => $p['lon']],
]);
$buren = array_filter($alle, fn($q) => $q['uuid'] !== $p['uuid']);
uasort($buren, fn($a, $b) => afstand($p, $a) <=> afstand($p, $b));
$buren = array_slice($buren, 0, 4);

pagina_kop($titel, $oms, $url, $foto, $schema);
?>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › <a href="/tandarts/">Lieve Tandartsen</a> › <a href="/tandarts/<?= e(plaats_slug($p['plaats'])) ?>/"><?= e($p['plaats']) ?></a></nav>
<h1><?= e($p['naam']) ?></h1>
<p class="onder">Tandarts in <?= e($p['plaats']) ?></p>
<?php if ($p['foto']): ?>
<img class="foto<?= $p['logo'] ? ' logo' : (!$p['maat'] || $p['maat'][0] * 2 < $p['maat'][1] * 3 ? ' liggend' : '') ?>" src="/<?= e($p['foto']) ?>" alt="<?= e($p['alt']) ?>"<?= $p['maat'] ? ' width="' . $p['maat'][0] . '" height="' . $p['maat'][1] . '"' : '' ?>>
<?php endif ?>
<?php if ($p['cijfer'] !== null): ?>
<div class="score"><svg viewBox="0 0 100 91" role="img" aria-label="Score <?= e($p['cijfer']) ?>"><path d="M50 86.5C28 75 5 56 5 31 5 15 15 5 28.5 5 38 5 45.5 10 50 18.5 54.5 10 62 5 71.5 5 85 5 95 15 95 31 95 56 72 75 50 86.5Z" fill="#5eec9c"/><text x="50" y="55" text-anchor="middle" font-family="Nunito,sans-serif" font-weight="800" font-size="32" fill="#14213a"><?= e($p['cijfer']) ?></text></svg><div><b><?= $p['aantal'] ?> review<?= $p['aantal'] === 1 ? '' : 's' ?></b><?php if (!$p['hand']): ?><br><a href="https://www.zorgscore.nl/tandartsenpraktijk/<?= e($p['zorgscore']) ?>" target="_blank" rel="noopener">Bekijk de beoordelingen op zorgscore.nl</a><?php endif ?></div></div>
<?php endif ?>
<?php foreach (preg_split('/\R{2,}/', trim($p['oms'])) as $al): ?>
<p><?= nl2br(e($al)) ?></p>
<?php endforeach ?>
<div class="btns"><?php if ($telnr): ?><a class="btn" href="tel:<?= e($telnr) ?>">Bel <?= e($p['tel']) ?></a><?php endif ?><?php if ($p['site']): ?><a class="btn o" href="<?= e($p['site']) ?>" target="_blank" rel="noopener">Naar de website</a><?php endif ?><a class="btn o" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($p['naam'] . ' ' . $p['adres'])) ?>" target="_blank" rel="noopener">Route</a></div>
<div class="lief"><b>♥ De Lieve Tandarts</b><br>Een label voor praktijken met extra aandacht voor mensen die de tandarts spannend vinden.</div>
<?php if ($p['kw']): ?>
<h2>Waarvoor kun je hier terecht?</h2>
<ul class="kws"><?php foreach ($p['kw'] as $k): ?><li><?= e($k) ?></li><?php endforeach ?></ul>
<?php endif ?>
<?php if ($p['med']): ?>
<h2>Het team</h2>
<p><?= nl2br(e($p['med'])) ?></p>
<?php endif ?>
<h2>Adres</h2>
<p><?= e($p['naam']) ?><br><?= $adres ? e($adres[1]) . '<br>' . e($adres[2] . ' ' . $adres[3]) : e($p['adres']) ?></p>
<h2>Andere Lieve Tandartsen in de buurt</h2>
<ul>
<?php foreach ($buren as $q): $d = afstand($p, $q); ?>
<li><a href="/tandarts/<?= e($q['slug']) ?>/"><?= e($q['naam']) ?></a>, <?= e($q['plaats']) ?> (<?= $d < 10 ? number_format($d, 1, ',', '') : round($d) ?> km)</li>
<?php endforeach ?>
</ul>
<p>Liever eerst vergelijken? Bekijk <a href="/tandarts/<?= e(plaats_slug($p['plaats'])) ?>/">alle tandartsen in <?= e($p['plaats']) ?></a> of <a href="/">zoek in heel Nederland</a>.</p>
<p class="meta">Cijfer en aantal reviews via Zorgscore, elke week bijgewerkt. Openingstijden en aanbod kunnen wijzigen; kijk voor de zekerheid op de website van de praktijk.</p>
</main>
</body>
</html>
