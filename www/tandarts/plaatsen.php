<?php
// Overzicht van alle plaatsen met een tandarts: /tandarts/plaatsen/ (zie .htaccess).
declare(strict_types=1);
require __DIR__ . '/plaatsen-gedeeld.php';
$alle = plaatsen();
$groot = $alle;
usort($groot, fn($a, $b) => count($b['p']) <=> count($a['p']));
$letters = [];
foreach ($alle as $pl) {
    $letters[strtoupper(plaats_sorteer($pl['naam'])[0])][] = $pl;
}
pagina_kop('Tandarts zoeken per plaats in Nederland | alletandartsen.nl', 'Kies je plaats en bekijk alle tandartspraktijken met adres, cijfer en aantal reviews. ' . count($alle) . ' plaatsen in heel Nederland, elke week bijgewerkt.', 'https://alletandartsen.nl/tandarts/plaatsen/');
?>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › Plaatsen</nav>
<h1>Zoek een tandarts per plaats</h1>
<p>Kies je plaats en bekijk welke tandartspraktijken er zijn, met hun cijfer en aantal reviews. Staat je dorp er niet bij? <a href="/">Zoek dan op postcode</a> naar praktijken in de buurt.</p>
<h2>Grootste plaatsen</h2>
<ul class="plaatsen">
<?php foreach (array_slice($groot, 0, 20) as $pl): ?>
<li><a href="<?= e(plaats_link($pl)) ?>">Tandarts in <?= e($pl['naam']) ?></a> <small><?= praktijken_tekst(count($pl['p'])) ?></small></li>
<?php endforeach ?>
</ul>
<h2>Alle plaatsen van A tot Z</h2>
<p class="letters"><?php foreach ($letters as $l => $_): ?><a href="#<?= $l ?>"><?= $l ?></a><?php endforeach ?></p>
<?php foreach ($letters as $l => $rij): ?>
<h3 id="<?= $l ?>"><?= $l ?></h3>
<ul class="plaatsen">
<?php foreach ($rij as $pl): ?>
<li><a href="<?= e(plaats_link($pl)) ?>"><?= e($pl['naam']) ?></a> <small><?= count($pl['p']) ?></small></li>
<?php endforeach ?>
</ul>
<?php endforeach ?>
<p class="meta">Het getal achter een plaats is het aantal praktijken. Gegevens via Zorgscore, bijgewerkt op <?= e(publieke_rijen()['stamp']) ?>.</p>
</main>
</body>
</html>
