<?php
// Pagina van een praktijk zonder geschreven profiel: /tandarts/<plaats>/<praktijk>/ (via pagina.php).
// Alles komt uit de gegevens van de zoekpagina. Praktijken met weinig gegevens krijgen noindex.
declare(strict_types=1);
require_once __DIR__ . '/plaatsen-gedeeld.php';

$slug = (string)($_GET['slug'] ?? '');
$pl = plaatsen()[explode('/', $slug)[0]] ?? null;
$p = null;
foreach ($pl['p'] ?? [] as $q) {
    if (!$q['eigen'] && $q['pslug'] === $slug) {
        $p = $q;
        break;
    }
    // Er is een naamgenoot bijgekomen of weggevallen: stuur het oude adres door
    if (!$q['eigen'] && ($q['basis'] === $slug || $q['basis'] . '-' . substr($q['uuid'], 0, 6) === $slug)) {
        header('Location: /tandarts/' . $q['pslug'] . '/', true, 302);
        exit;
    }
}
if (!$p) {
    http_response_code(404);
    readfile(ROOT . '/404.html');
    exit;
}
$cijfer = fn(float $s): string => $s === 10.0 ? '10' : number_format($s, 1, ',', '');
$reviews = fn(int $n): string => $n . ' review' . ($n === 1 ? '' : 's');
$naam = $p['naam'];
$plaats = $pl['naam'];
$inNaam = str_contains(mb_strtolower($naam), mb_strtolower($plaats));
$straat = explode(', ', $p['adres']);
$postcode = count($straat) > 1 ? array_pop($straat) : null;
$straat = implode(', ', $straat);
$tel = $p['prof']['tel'] ?? null;
$telnr = $tel ? preg_replace('/[^0-9+]/', '', $tel) : null;
$foto = isset($p['prof']['foto']) ? 'https://alletandartsen.nl/' . $p['prof']['foto'] : null;

// Vergelijking met de plaats, alleen als er genoeg praktijken zijn om te vergelijken
$scores = array_column(array_filter($pl['p'], fn($q) => $q['score'] !== null), 'score');
$gemiddeld = count($scores) >= 5 ? round(array_sum($scores) / count($scores), 1) : null;

$buren = [];
$liefste = null;
foreach (plaatsen() as $q) {
    foreach ($q['p'] as $r) {
        if ($r['uuid'] === $p['uuid'] || afstand($r, $q) > 15) {
            continue;
        }
        $r['km'] = afstand($p, $r);
        $buren[] = $r;
        if ($r['lief'] && ($liefste === null || $r['km'] < $liefste['km'])) {
            $liefste = $r;
        }
    }
}
usort($buren, fn($a, $b) => $a['km'] <=> $b['km']);
$buren = array_slice($buren, 0, 5);

$url = 'https://alletandartsen.nl/tandarts/' . $p['pslug'] . '/';
$titel = $naam . ($p['dubbel'] ? ', ' . $straat : '') . ($inNaam ? ' | Reviews en adres' : ' | Tandarts in ' . $plaats);
$oms = $naam . ', ' . $straat . ' in ' . $plaats . '. '
    . ($p['score'] !== null ? 'Cijfer ' . $cijfer($p['score']) . ' op basis van ' . $reviews($p['aantal']) . '. ' : '')
    . 'Bekijk adres, website en andere tandartsen in de buurt.';
$schema = ['@context' => 'https://schema.org', '@graph' => [
    array_filter([
        '@type' => 'Dentist', 'name' => $naam, 'url' => $p['site'], 'image' => $foto,
        'telephone' => $telnr ? preg_replace('/^0/', '+31', $telnr) : null,
        'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $straat, 'postalCode' => $postcode, 'addressLocality' => $plaats, 'addressCountry' => 'NL']),
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $p['lat'], 'longitude' => $p['lon']],
    ]),
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Alle tandartsen', 'item' => 'https://alletandartsen.nl/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $plaats, 'item' => 'https://alletandartsen.nl' . plaats_link($pl)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $naam, 'item' => $url],
    ]],
]];
pagina_kop($titel, $oms, $url, $foto, $schema, $p['rijk']);
?>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › <a href="<?= e(plaats_link($pl)) ?>"><?= e($plaats) ?></a> › <?= e($naam) ?></nav>
<h1><?= e($naam) ?></h1>
<p class="onder">Tandarts in <?= e($plaats) ?></p>
<?php if ($p['lief'] || $p['geverifieerd']): ?>
<div class="tags"><?php if ($p['lief']): ?><span class="l">♥ De Lieve Tandarts</span><?php endif ?><?php if ($p['geverifieerd']): ?><span>✓ Geverifieerd</span><?php endif ?></div>
<?php endif ?>
<?php if ($foto): ?>
<img class="foto<?= !empty($p['prof']['logo']) ? ' logo' : ' liggend' ?>" src="/<?= e($p['prof']['foto']) ?>" alt="Foto van <?= e($naam) ?>">
<?php endif ?>
<?php if ($p['score'] !== null): ?>
<div class="score"><svg viewBox="0 0 100 91" role="img" aria-label="Score <?= e($cijfer($p['score'])) ?>"><path d="M50 86.5C28 75 5 56 5 31 5 15 15 5 28.5 5 38 5 45.5 10 50 18.5 54.5 10 62 5 71.5 5 85 5 95 15 95 31 95 56 72 75 50 86.5Z" fill="#5eec9c"/><text x="50" y="55" text-anchor="middle" font-family="Nunito,sans-serif" font-weight="800" font-size="32" fill="#14213a"><?= e($cijfer($p['score'])) ?></text></svg><div><b><?= $reviews($p['aantal']) ?> op <?= e($p['bron']) ?></b><?php if (!$p['hand']): ?><br><a href="https://www.zorgscore.nl/tandartsenpraktijk/<?= e($p['zorgscore']) ?>" target="_blank" rel="noopener">Bekijk de beoordelingen op zorgscore.nl</a><?php endif ?></div></div>
<?php endif ?>
<?php if (!empty($p['prof']['oms'])): ?>
<?php foreach (preg_split('/\R{2,}/', trim($p['prof']['oms'])) as $al): ?>
<p><?= nl2br(e($al)) ?></p>
<?php endforeach ?>
<?php endif ?>
<div class="btns"><?php if ($telnr): ?><a class="btn" href="tel:<?= e($telnr) ?>">Bel <?= e($tel) ?></a><?php endif ?><?php if ($p['site']): ?><a class="btn<?= $telnr ? ' o' : '' ?>" href="<?= e($p['site']) ?>" target="_blank" rel="noopener">Naar de website</a><?php endif ?><a class="btn o" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($naam . ' ' . $p['adres'] . ' ' . $plaats)) ?>" target="_blank" rel="noopener">Route</a></div>
<?php if ($p['kw']): ?>
<h2>Waarvoor kun je hier terecht?</h2>
<ul class="kws"><?php foreach ($p['kw'] as $k): ?><li><?= e($k) ?></li><?php endforeach ?></ul>
<?php endif ?>
<h2>Beoordelingen</h2>
<?php if ($p['bronnen']): ?>
<ul>
<?php foreach ($p['bronnen'] as $b): ?>
<li><b><?= e($b[0]) ?></b>: <?= e($cijfer((float)$b[1])) ?> uit <?= $reviews((int)$b[2]) ?></li>
<?php endforeach ?>
</ul>
<?php else: ?>
<p>Er zijn nog geen reviews van deze praktijk gevonden.</p>
<?php endif ?>
<?php if ($gemiddeld !== null): ?>
<p>Ter vergelijking: de <?= count($scores) ?> praktijken met reviews in <?= e($plaats) ?> krijgen gemiddeld een <?= e($cijfer($gemiddeld)) ?>.</p>
<?php endif ?>
<h2>Adres</h2>
<p><?= e($naam) ?><br><?= e($straat) ?><br><?= e(trim($postcode . ' ' . $plaats)) ?></p>
<?php if (!$p['lief'] && $liefste && $liefste['km'] <= 30): ?>
<div class="lief"><b>♥ Zie je op tegen de tandarts?</b><br>De dichtstbijzijnde praktijk met het label De Lieve Tandarts is <a href="<?= e($liefste['link']) ?>"><?= e($liefste['naam']) ?></a> in <?= e($liefste['plaats']) ?> (<?= km_tekst($liefste['km']) ?>).</div>
<?php endif ?>
<h2>Andere tandartsen in de buurt</h2>
<ul class="kaarten">
<?php foreach ($buren as $q) { praktijk_kaart(['uitgelicht' => false] + $q, $q['km']); } ?>
</ul>
<div class="btns"><a class="btn" href="<?= e(plaats_link($pl)) ?>">Alle tandartsen in <?= e($plaats) ?></a><a class="btn o" href="/">Zoek op postcode</a></div>
<p class="meta">Deze pagina is gemaakt door alletandartsen.nl, niet door de praktijk zelf. Cijfers en aantallen reviews via <?= $p['hand'] ? 'Google' : 'Zorgscore' ?>, bijgewerkt op <?= e(publieke_rijen()['stamp']) ?>. Afstanden zijn hemelsbreed. Is dit jouw praktijk? <a href="/aanmelden.php">Meld je aan</a> voor een profiel met foto en voorstelling.</p>
</main>
</body>
</html>
