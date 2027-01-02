<?php
// Eigen, vindbare pagina voor Narcose Dental (Almere). De uitleg over narcose en de openingstijden staan hier vast.
// De rest (foto, naam, adres, telefoon, website, kenmerken, team, label) komt uit de backoffice; een eigen
// voorstelling uit de backoffice komt in de plaats van de vaste inleiding.
declare(strict_types=1);
require_once __DIR__ . '/../../gedeeld.php';

$slug = 'almere/narcose-dental';
$p = lieve_paginas()[$slug] ?? null;
if (!$p) {
    // Verborgen of zonder label: zelfde gedrag als bij de andere praktijken
    $_GET['slug'] = $slug;
    require __DIR__ . '/../../praktijk.php';
    exit;
}
$eigenOms = $p['oms'] !== null && $p['oms'] !== (profielen_basis()[$p['uuid']]['oms'] ?? null) ? $p['oms'] : null;
$telnr = $p['tel'] ? preg_replace('/[^0-9+]/', '', $p['tel']) : null;
$adres = preg_match('/^(.*?),\s*(\d{4}\s?[A-Z]{2}),\s*(.*)$/', (string)$p['adres'], $m) ? $m : null;
$foto = $p['foto'] ? 'https://alletandartsen.nl/' . $p['foto'] : null;
$url = 'https://alletandartsen.nl/tandarts/almere/narcose-dental/';
$titel = 'Tandarts onder narcose in Almere | ' . $p['naam'];
$oms = 'Bang voor de tandarts of een grote behandeling nodig? Bij Narcose Dental in Almere word je onder narcose behandeld. Lees hoe het gaat en bekijk reviews.';
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Dentist',
    'name' => $p['naam'],
    'url' => $p['site'],
    'telephone' => $telnr ? preg_replace('/^0/', '+31', $telnr) : null,
    'image' => $foto,
    'address' => $adres ? ['@type' => 'PostalAddress', 'streetAddress' => $adres[1], 'postalCode' => $adres[2], 'addressLocality' => $adres[3], 'addressCountry' => 'NL'] : null,
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $p['lat'], 'longitude' => $p['lon']],
    'openingHoursSpecification' => [
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Thursday', 'Friday'], 'opens' => '08:30', 'closes' => '17:00'],
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Tuesday', 'Wednesday'], 'opens' => '08:30', 'closes' => '20:00'],
    ],
]);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titel) ?></title>
<meta name="description" content="<?= e($oms) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta property="og:title" content="<?= e($titel) ?>">
<meta property="og:description" content="<?= e($oms) ?>">
<meta property="og:url" content="<?= e($url) ?>">
<?php if ($foto): ?><meta property="og:image" content="<?= e($foto) ?>">
<?php endif ?><link href="/fonts/nunito.css" rel="stylesheet">
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<style>
:root{color-scheme:light dark;--bg:light-dark(#f5f7fb,#0e1522);--card:light-dark(#fff,#161f30);--ink:light-dark(#14213a,#e9eef8);--mute:light-dark(#5d6880,#9eabc4);--line:light-dark(#e1e6ef,#263248);--navy:#13315c;--navy2:light-dark(#13315c,#2b4f86);--pink:light-dark(#b8325a,#f08aa6);--pinkbg:light-dark(#fdebf0,#3a1c26)}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:17px/1.65 Nunito,system-ui,sans-serif}
:focus-visible{outline:3px solid var(--pink);outline-offset:2px}
header{background:var(--navy);color:#fff;padding:18px max(16px,5vw)}
header a{color:#fff;font-weight:900;font-size:20px;text-decoration:none}
main{max-width:720px;margin:0 auto;padding:20px 16px 60px}
nav{font-size:15px;color:var(--mute);margin-bottom:18px}
h1{font-size:clamp(30px,5.5vw,42px);line-height:1.12;margin:0 0 14px;text-wrap:balance}
h2{font-size:24px;line-height:1.25;margin:36px 0 8px}
h3{font-size:18px;margin:20px 0 2px}
p{margin:0 0 14px}h3+p{margin-bottom:0}
a{color:var(--pink)}
nav a{color:inherit}
.intro{font-size:19px}
.score{display:flex;gap:16px;align-items:center;margin:20px 0}
.score svg{flex:none;width:84px;height:76px}
.lief{background:var(--pinkbg);border-radius:16px;padding:14px 16px;margin:20px 0}
.btns{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0}
.btn{display:inline-flex;align-items:center;min-height:48px;padding:0 18px;border-radius:14px;background:var(--navy2);color:#fff;font-weight:800;text-decoration:none}
.btn.o{background:transparent;color:var(--ink);border:1.5px solid var(--line)}
li{margin-bottom:6px}
.foto{display:block;width:100%;height:auto;aspect-ratio:3/2;object-fit:cover;object-position:50% 20%;border-radius:18px;margin:16px 0}
.foto.logo{width:min(360px,100%);aspect-ratio:auto;object-fit:contain;background:#fff;padding:12px;border:1px solid var(--line)}
.kws{list-style:none;display:flex;flex-wrap:wrap;gap:8px;padding:0;margin:20px 0}
.kws li{margin:0;background:var(--pinkbg);color:var(--pink);border-radius:99px;padding:4px 12px;font-weight:800;font-size:15px}
dl{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px;margin:12px 0;display:grid;grid-template-columns:auto minmax(0,1fr);gap:8px 20px}
dt{font-weight:800}dd{margin:0}
.meta{color:var(--mute);font-size:14px;margin-top:32px}
</style>
</head>
<body>
<header><a href="/">♥ alletandartsen.nl</a></header>
<main>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › <a href="/tandarts/almere/">Almere</a> › <?= e($p['naam']) ?></nav>
<h1>Tandarts onder narcose in Almere: <?= e($p['naam']) ?></h1>
<?php if ($p['foto']): ?>
<img class="foto<?= $p['logo'] ? ' logo' : '' ?>" src="/<?= e($p['foto']) ?>" alt="<?= e($p['alt']) ?>">
<?php endif ?>
<?php if ($eigenOms !== null): foreach (preg_split('/\R{2,}/', trim($eigenOms)) as $al): ?>
<p><?= nl2br(e($al)) ?></p>
<?php endforeach; else: ?>
<p class="intro">Stel je een bezoek aan de tandarts al jaren uit? Heb je een sterke kokhalsreflex of zie je op tegen een grote behandeling? Narcose Dental in Almere is gespecialiseerd in tandheelkunde onder volledige narcose. Je slaapt terwijl de tandarts je gebit behandelt.</p>
<?php endif ?>
<?php if ($p['cijfer'] !== null): ?>
<div class="score"><svg viewBox="0 0 100 91" role="img" aria-label="Score <?= e($p['cijfer']) ?>"><path d="M50 86.5C28 75 5 56 5 31 5 15 15 5 28.5 5 38 5 45.5 10 50 18.5 54.5 10 62 5 71.5 5 85 5 95 15 95 31 95 56 72 75 50 86.5Z" fill="#5eec9c"/><text x="50" y="55" text-anchor="middle" font-family="Nunito,sans-serif" font-weight="800" font-size="32" fill="#14213a"><?= e($p['cijfer']) ?></text></svg><div><b><?= $p['aantal'] ?> reviews</b><?php if (!$p['hand']): ?><br><a href="https://www.zorgscore.nl/tandartsenpraktijk/<?= e($p['zorgscore']) ?>" target="_blank" rel="noopener">Bekijk de beoordelingen op zorgscore.nl</a><?php endif ?></div></div>
<?php endif ?>
<div class="btns"><?php if ($telnr): ?><a class="btn" href="tel:<?= e($telnr) ?>">Bel <?= e($p['tel']) ?></a><?php endif ?><?php if ($p['site']): ?><a class="btn o" href="<?= e($p['site']) ?>" target="_blank" rel="noopener">Naar de website</a><?php endif ?></div>
<?php if ($p['kw']): ?>
<ul class="kws"><?php foreach ($p['kw'] as $k): ?><li><?= e($k) ?></li><?php endforeach ?></ul>
<?php endif ?>

<h2>Voor wie is een narcosetandarts?</h2>
<p>Mensen kiezen om verschillende redenen voor een behandeling onder narcose. De één is bang voor de tandarts, de ander moet kokhalzen zodra er iets in de mond komt. Ook als er veel tegelijk moet gebeuren, kan narcose een mogelijkheid zijn.</p>
<p>Ben je lang niet geweest en schaam je je voor je gebit? Het team laat weten dat het niet oordeelt, wat je reden ook is. Je vindt er geen witte jassen en je krijgt rustig uitleg over elke stap.</p>
<div class="lief"><b>♥ De Lieve Tandarts</b><br><?= e($p['naam']) ?> heeft het keurmerk van De Lieve Tandarts, voor praktijken met extra aandacht voor mensen die de tandarts spannend vinden.</div>

<h2>Welke behandelingen kunnen onder narcose?</h2>
<p>Bij Narcose Dental kun je voor de gewone tandheelkundige behandelingen onder narcose terecht:</p>
<ul>
<li>controle en gebitsreiniging</li>
<li>gaatjes vullen</li>
<li>één of meer verstandskiezen trekken</li>
<li>wortelkanaalbehandeling</li>
<li>tanden en kiezen trekken, ook allemaal tegelijk</li>
<li>een kunstgebit of klikgebit</li>
<li>implantaten</li>
<li>een volledige gebitsrenovatie</li>
</ul>
<p>Vaak kunnen meerdere behandelingen in één keer worden gedaan. Tijdens de intake hoor je wat er in jouw situatie kan.</p>

<h2>Zo verloopt een behandeling onder narcose</h2>
<h3>1. Intake</h3>
<p>Je begint met een vrijblijvend gesprek van 20 tot 40 minuten. De tandarts gebruikt daarbij alleen een spiegeltje en een röntgenfoto. Neem je identiteitsbewijs mee.</p>
<h3>2. Behandelplan</h3>
<p>Je bespreekt je klachten, wensen en gezondheid, en of narcose bij je past. Je krijgt ook te horen wat de behandeling kost. Pas als jij dat wilt, wordt de behandeling ingepland.</p>
<h3>3. Behandeling</h3>
<p>Een anesthesioloog dient de narcose toe en bewaakt je tijdens de hele behandeling. De tandarts voert intussen het afgesproken plan uit.</p>

<h2>Veelgestelde vragen</h2>
<h3>Wat kost een tandarts onder narcose?</h3>
<p>Dat hangt af van de behandeling. Voor de intake betaal je ook; vraag bij het maken van de afspraak naar het actuele bedrag. De kosten van de behandeling zelf bespreek je tijdens de intake.</p>
<h3>Vergoedt mijn zorgverzekering de narcose?</h3>
<p>Dat verschilt per situatie en per verzekering. Vraag het vóór de behandeling na bij je zorgverzekeraar, zodat je weet waar je aan toe bent.</p>
<h3>Zit ik na de intake ergens aan vast?</h3>
<p>Nee. De intake is vrijblijvend. Je beslist zelf of je een behandeling wilt plannen.</p>
<h3>Kan ik ook ’s avonds terecht?</h3>
<p>Op dinsdag en woensdag is de praktijk tot 20.00 uur open. Soms zijn ook andere avonden of het weekend mogelijk. Vraag ernaar als je belt.</p>

<?php if ($p['med']): ?>
<h2>Het team</h2>
<p><?= nl2br(e($p['med'])) ?></p>
<?php endif ?>
<h2>Adres en openingstijden</h2>
<p>De praktijk zit in het centrum van Almere, volgens de praktijk op 3 minuten lopen van het station. Kom je met de auto, dan is er een parkeergarage vlakbij.</p>
<dl>
<dt>Adres</dt><dd><?= e($adres ? $adres[1] . ', ' . $adres[2] . ' ' . $adres[3] : $p['adres']) ?></dd>
<?php if ($telnr): ?><dt>Telefoon</dt><dd><a href="tel:<?= e($telnr) ?>"><?= e($p['tel']) ?></a></dd>
<?php endif ?><dt>Ma, do, vr</dt><dd>08.30 – 17.00 uur</dd>
<dt>Di, wo</dt><dd>08.30 – 20.00 uur</dd>
</dl>
<div class="btns"><a class="btn" href="https://www.narcosedental.nl/inschrijven/" target="_blank" rel="noopener">Intake aanvragen</a><a class="btn o" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($p['naam'] . ' ' . $p['adres'])) ?>" target="_blank" rel="noopener">Route</a></div>
<p>Liever eerst vergelijken? <a href="/tandarts/almere/">Bekijk alle tandartsen in Almere</a>.</p>
<p class="meta">Cijfer en aantal reviews via Zorgscore, elke week bijgewerkt. Deze pagina geeft algemene informatie en vervangt geen advies van je tandarts of arts.</p>
</main>
</body>
</html>
