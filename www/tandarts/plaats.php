<?php
// Alle tandartspraktijken in één plaats: /tandarts/<plaats>/ (zie .htaccess).
declare(strict_types=1);
require __DIR__ . '/plaatsen-gedeeld.php';

$alle = plaatsen();
$pl = $alle[(string)($_GET['plaats'] ?? '')] ?? null;
if (!$pl) {
    http_response_code(404);
    readfile(ROOT . '/404.html');
    exit;
}
$naam = $pl['naam'];
$P = $pl['p'];
// Zelfde volgorde als de zoekpagina: uitgelicht (hooguit drie), Lieve Tandartsen, dan de meeste reviews
usort($P, fn($a, $b) => [$b['lief'], $b['aantal'], $a['naam']] <=> [$a['lief'], $a['aantal'], $b['naam']]);
$top = array_slice(array_values(array_filter($P, fn($p) => $p['uitgelicht'])), 0, 3);
$ids = array_column($top, 'uuid');
$P = array_merge($top, array_map(fn($p) => ['uitgelicht' => false] + $p, array_values(array_filter($P, fn($p) => !in_array($p['uuid'], $ids, true)))));

$n = count($P);
$reviews = count(array_filter($P, fn($p) => $p['score'] !== null));
$acht = count(array_filter($P, fn($p) => $p['score'] !== null && $p['score'] >= 8));
$lief = count(array_filter($P, fn($p) => $p['lief']));

// In de buurt: andere plaatsen, en bij weinig praktijken ook de praktijken zelf
$buurplaatsen = [];
$buren = [];
$liefste = null;
foreach ($alle as $q) {
    if ($q['slug'] === $pl['slug']) {
        continue;
    }
    $buurplaatsen[] = ['km' => afstand($pl, $q)] + $q;
    foreach ($q['p'] as $r) {
        // Ligt een praktijk ver van haar eigen plaats, dan klopt de plek op de kaart niet
        if (afstand($r, $q) > 15) {
            continue;
        }
        $r['km'] = afstand($pl, $r);
        $buren[] = $r;
        if ($r['lief'] && ($liefste === null || $r['km'] < $liefste['km'])) {
            $liefste = $r;
        }
    }
}
usort($buurplaatsen, fn($a, $b) => $a['km'] <=> $b['km']);
$buurplaatsen = array_slice($buurplaatsen, 0, 10);
usort($buren, fn($a, $b) => $a['km'] <=> $b['km']);
$buren = array_slice($buren, 0, max(0, 10 - $n));

$url = 'https://alletandartsen.nl' . plaats_link($pl);
$titel = 'Tandarts in ' . $naam . ($n > 1 ? ': ' . praktijken_tekst($n) . ' vergelijken' : ' en omgeving') . ' | alletandartsen.nl';
$oms = $n > 1
    ? 'Zoek je een tandarts in ' . $naam . '? Bekijk ' . praktijken_tekst($n) . ' met adres, cijfer en aantal reviews. Elke week bijgewerkt.'
    : 'Zoek je een tandarts in ' . $naam . '? Bekijk de praktijk in ' . $naam . ' en de praktijken in de buurt, met adres, cijfer en aantal reviews.';
$schema = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Alle tandartsen', 'item' => 'https://alletandartsen.nl/'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Plaatsen', 'item' => 'https://alletandartsen.nl/tandarts/plaatsen/'],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $naam, 'item' => $url],
]];
pagina_kop($titel, $oms, $url, null, $schema);
?>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › <a href="/tandarts/plaatsen/">Plaatsen</a> › <?= e($naam) ?></nav>
<h1>Tandarts in <?= e($naam) ?></h1>
<p>In <?= e($naam) ?><?= $pl['officieel'] ? ' (' . e($pl['officieel']) . ')' : '' ?> <?= $n === 1 ? 'vind je 1 tandartspraktijk' : 'vind je ' . number_format($n, 0, ',', '.') . ' tandartspraktijken' ?>.
<?php if ($n === 1): ?>
<?= $reviews ? '' : 'Van deze praktijk zijn nog geen reviews gevonden.' ?>
<?php elseif ($reviews === 0): ?>
Er zijn nog geen reviews van gevonden.
<?php else: ?>
<?= $reviews === $n ? 'Ze hebben allemaal reviews' : 'Daarvan ' . ($reviews === 1 ? 'heeft er 1' : 'hebben er ' . $reviews) . ' reviews' ?><?= $acht === $n ? ', en ze scoren allemaal een 8 of hoger' : ($acht ? ', en ' . $acht . ' ' . ($acht === 1 ? 'scoort' : 'scoren') . ' een 8 of hoger' : '') ?>.
<?php endif ?>
</p>
<?php if ($lief): ?>
<div class="lief"><b>♥ Zie je op tegen de tandarts?</b><br><?= $lief === 1 ? '1 praktijk in ' . e($naam) . ' heeft' : $lief . ' praktijken in ' . e($naam) . ' hebben' ?> het label De Lieve Tandarts, voor extra aandacht als je een bezoek spannend vindt.</div>
<?php elseif ($liefste && $liefste['km'] <= 30): ?>
<div class="lief"><b>♥ Zie je op tegen de tandarts?</b><br>De dichtstbijzijnde praktijk met het label De Lieve Tandarts is <a href="<?= e($liefste['link']) ?>"><?= e($liefste['naam']) ?></a> in <?= e($liefste['plaats']) ?> (<?= km_tekst($liefste['km']) ?>).</div>
<?php endif ?>
<h2><?= $n === 1 ? 'De praktijk' : 'Alle praktijken' ?> in <?= e($naam) ?></h2>
<?php if ($n > 2): ?>
<p class="uitleg"><?= $top ? 'Uitgelichte praktijken betalen voor hun plek bovenaan. Daarna volgen' : ($lief ? 'Bovenaan staan' : '') ?><?= $lief ? ' de Lieve Tandartsen, en dan de praktijken met de meeste reviews.' : ($top ? ' de praktijken met de meeste reviews.' : 'De praktijken met de meeste reviews staan bovenaan.') ?></p>
<?php endif ?>
<ul class="kaarten">
<?php foreach ($P as $p) { praktijk_kaart($p); } ?>
</ul>
<?php if ($buren): ?>
<h2>Tandartsen in de buurt van <?= e($naam) ?></h2>
<ul class="kaarten">
<?php foreach ($buren as $p) { praktijk_kaart(['uitgelicht' => false] + $p, $p['km']); } ?>
</ul>
<?php endif ?>
<h2>Plaatsen in de buurt</h2>
<ul class="plaatsen">
<?php foreach ($buurplaatsen as $q): ?>
<li><a href="<?= e(plaats_link($q)) ?>">Tandarts in <?= e($q['naam']) ?></a> <small><?= praktijken_tekst(count($q['p'])) ?>, <?= km_tekst($q['km']) ?></small></li>
<?php endforeach ?>
</ul>
<div class="btns"><a class="btn" href="/">Zoek op afstand vanaf je postcode</a><a class="btn o" href="/tandarts/plaatsen/">Alle plaatsen</a></div>
<p class="meta">Cijfers en aantallen reviews via Zorgscore, bijgewerkt op <?= e(publieke_rijen()['stamp']) ?>. Afstanden zijn hemelsbreed. Vraag bij de praktijk zelf of er plek is voor nieuwe patiënten.</p>
</main>
</body>
</html>
