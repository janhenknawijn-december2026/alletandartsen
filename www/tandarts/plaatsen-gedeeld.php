<?php
// Gedeeld door de plaatspagina's (/tandarts/<plaats>/), het plaatsenoverzicht en de sitemap.
// Alles wordt uit de gegevens van de zoekpagina gehaald: na de wekelijkse update of een
// aanpassing in de backoffice kloppen de pagina's vanzelf weer.
declare(strict_types=1);
require_once __DIR__ . '/gedeeld.php';

// Plaatsnamen zoals mensen ze gebruiken. De sleutel is de naam op Zorgscore.
const PLAATSNAMEN = [
    "'s-Gravenhage" => 'Den Haag',
    "'s-Hertogenbosch" => 'Den Bosch',
    'Holwert' => 'Holwerd',
    'Haren Gn' => 'Haren',
    'Beuningen Gld' => 'Beuningen',
    'Hoogvliet Rotterdam' => 'Hoogvliet',
    'Pernis Rotterdam' => 'Pernis',
    'Bergen (NH)' => 'Bergen (Noord-Holland)',
    'Bergen L' => 'Bergen (Limburg)',
    'Hengelo (Gld)' => 'Hengelo (Gelderland)',
];
// Verschillende plaatsen met dezelfde naam: [naam op Zorgscore, begin van de postcode, eigen naam]
const ZELFDE_NAAM = [
    ['Beek', '7037', 'Beek (Montferland)'],
    ['Beek', '6573', 'Beek-Ubbergen'],
    ['Laren', '7245', 'Laren (Gelderland)'],
];

// Een eigen pagina per praktijk is pas de moeite waard als er iets te vertellen is: een website en
// genoeg reviews, of kernwoorden. Lager zetten geeft meer pagina's in de sitemap.
const MIN_REVIEWS = 50;

// De rijen die de zoekpagina ook krijgt (zie data.php)
function publieke_rijen(): array
{
    static $d = null;
    if ($d === null) {
        if (is_file(getenv('ATB_CONFIG') ?: ROOT . '/../private/config.php')) {
            try {
                if (setting('pw_hash')) {
                    rebuild_if_stale();
                    $d = json_decode((string)file_get_contents(PUBLIC_JSON), true);
                }
            } catch (Throwable $e) {
                error_log('plaatspagina: ' . $e->getMessage());
            }
        }
        if (!isset($d['p'])) {
            $d = publiek_zonder_backoffice();
        }
    }
    return $d;
}

function plaatsnaam(array $r): string
{
    preg_match('/\b(\d{4})\s?[A-Z]{2}\b/', (string)$r[9], $m);
    foreach (ZELFDE_NAAM as [$naam, $pc, $eigen]) {
        if ($r[1] === $naam && ($m[1] ?? '') === $pc) {
            return $eigen;
        }
    }
    $n = PLAATSNAMEN[$r[1]] ?? trim($r[1]);
    return mb_strtoupper(mb_substr($n, 0, 1)) . mb_substr($n, 1);
}

function plaats_slug(string $naam): string
{
    $s = strtr(mb_strtolower($naam), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ï' => 'i', 'î' => 'i', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

function middelste(array $a): float
{
    sort($a);
    return (float)$a[intdiv(count($a), 2)];
}

// Alle plaatsen met minstens één praktijk: slug => naam, midden en praktijken (alfabetisch)
function plaatsen(): array
{
    static $uit = null;
    if ($uit !== null) {
        return $uit;
    }
    $uit = [];
    foreach (publieke_rijen()['p'] as $r) {
        $u = uuid_of($r);
        if (!empty(profielen_basis()[$u]['dubbel'])) {
            continue;
        }
        $naam = plaatsnaam($r);
        $slug = plaats_slug($naam);
        $site = (string)$r[10];
        $p = [
            'uuid' => $u, 'naam' => $r[0], 'plaats' => $naam, 'plaatsslug' => $slug, 'lat' => $r[2], 'lon' => $r[3],
            'score' => (int)$r[5] > 0 ? (float)$r[4] : null, 'aantal' => (int)$r[5], 'bron' => $r[6],
            'hand' => !empty($r[12][0][3]), 'zorgscore' => $r[11], 'geverifieerd' => (int)$r[7] === 1, 'lief' => (int)$r[8] === 1,
            'uitgelicht' => !empty($r[14]), 'kw' => $r[15] ?? [],
            // Straat zonder de plaats erachter, want die staat al op de pagina
            'adres' => preg_replace('/^(.*?),\s*(\d{4})\s?([A-Z]{2}),.*$/u', '$1, $2 $3', (string)$r[9]),
            'link' => $r[13]['pag'] ?? null,
            'site' => $site === '' ? null : (preg_match('~^https?://~i', $site) ? $site : 'https://' . $site),
            'bronnen' => array_values(array_filter($r[12] ?? [], fn($b) => (float)$b[1] > 0)), 'prof' => $r[13] ?? [],
            // Paginanaam zoals op Zorgscore, dus die blijft gelijk als je de naam in de backoffice aanpast
            'basis' => $slug . '/' . plaats_slug(explode('/', (string)$r[11])[1] ?? $r[0]),
        ];
        $uit[$slug] ??= ['slug' => $slug, 'naam' => $naam, 'officieel' => $slug === 'den-bosch' ? "'s-Hertogenbosch" : null, 'p' => []];
        // Dezelfde praktijk op hetzelfde adres staat soms twee keer op Zorgscore: de vermelding met de meeste reviews telt
        $k = mb_strtolower($p['naam'] . '|' . $p['adres']);
        if (!isset($uit[$slug]['p'][$k]) || $uit[$slug]['p'][$k]['aantal'] < $p['aantal']) {
            $uit[$slug]['p'][$k] = $p;
        }
    }
    $keer = array_count_values(array_merge(...array_map(fn($pl) => array_column($pl['p'], 'basis'), array_values($uit))));
    foreach (profielen_basis() as $b) {
        $keer[$b['slug']] = ($keer[$b['slug']] ?? 0) + 1;
    }
    foreach ($uit as &$pl) {
        $pl['p'] = array_values($pl['p']);
        foreach ($pl['p'] as &$p) {
            $p['eigen'] = $p['link'] !== null;   // Lieve Tandarts met een geschreven pagina
            // Twee praktijken met dezelfde naam in één plaats: een stukje van het kenmerk erachter
            $p['dubbel'] = $keer[$p['basis']] > 1;
            $p['pslug'] = $p['basis'] . ($p['dubbel'] ? '-' . substr($p['uuid'], 0, 6) : '');
            $p['rijk'] = !$p['eigen'] && (array_diff($p['kw'], ['Nieuwe patiënten welkom']) || $p['uitgelicht'] || ($p['site'] !== null && array_sum(array_column($p['bronnen'], 2)) >= MIN_REVIEWS));
            $p['link'] ??= $p['rijk'] ? '/tandarts/' . $p['pslug'] . '/' : '/#' . $p['uuid'];
        }
        unset($p);
        $pl['lat'] = middelste(array_column($pl['p'], 'lat'));
        $pl['lon'] = middelste(array_column($pl['p'], 'lon'));
    }
    unset($pl);
    uasort($uit, fn($a, $b) => strcmp(plaats_sorteer($a['naam']), plaats_sorteer($b['naam'])));
    return $uit;
}

// 's-Heerenberg staat bij de H, 't Zand bij de Z
function plaats_sorteer(string $naam): string
{
    return plaats_slug(preg_replace("/^['’][st][- ]/u", '', $naam));
}

function plaats_link(array $pl): string
{
    return '/tandarts/' . $pl['slug'] . '/';
}

function km_tekst(float $d): string
{
    return ($d < 10 ? number_format($d, 1, ',', '') : (string)round($d)) . ' km';
}

function praktijken_tekst(int $n): string
{
    return number_format($n, 0, ',', '.') . ' praktijk' . ($n === 1 ? '' : 'en');
}

// Eén praktijk in de lijst; met afstand erbij als die buiten de plaats ligt
function praktijk_kaart(array $p, ?float $km = null): void
{
    $c = $p['score'] === null ? '–' : ($p['score'] === 10.0 ? '10' : number_format($p['score'], 1, ',', ''));
    ?>
<li class="kaart<?= $p['lief'] ? ' lieve' : '' ?>">
<div><h3><a href="<?= e($p['link']) ?>"><?= e($p['naam']) ?></a></h3>
<div class="adr"><?= e($p['adres']) ?><?php if ($km !== null): ?>, <?= e($p['plaats']) ?> · <?= $km < 0.05 ? 'vlakbij' : km_tekst($km) ?><?php endif ?></div>
<?php if ($p['uitgelicht'] || $p['lief'] || $p['geverifieerd'] || $p['kw']): ?>
<div class="tags"><?php if ($p['uitgelicht']): ?><span>Uitgelicht</span><?php endif ?><?php if ($p['lief']): ?><span class="l">♥ De Lieve Tandarts</span><?php endif ?><?php if ($p['geverifieerd']): ?><span>✓ Geverifieerd</span><?php endif ?><?php foreach ($p['kw'] as $k): ?><span><?= e($k) ?></span><?php endforeach ?></div>
<?php endif ?>
</div>
<div class="cijfer"><svg viewBox="0 0 100 91" role="img" aria-label="<?= $p['score'] === null ? 'Nog geen score' : 'Score ' . e($c) ?>"><path d="M50 86.5C28 75 5 56 5 31 5 15 15 5 28.5 5 38 5 45.5 10 50 18.5 54.5 10 62 5 71.5 5 85 5 95 15 95 31 95 56 72 75 50 86.5Z" fill="<?= $p['score'] === null ? '#c9d3d6' : '#5eec9c' ?>"/><text x="50" y="55" text-anchor="middle" font-family="Nunito,sans-serif" font-weight="800" font-size="32" fill="#14213a"><?= e($c) ?></text></svg>
<b><?= $p['aantal'] ? $p['aantal'] . ' review' . ($p['aantal'] === 1 ? '' : 's') : 'nog geen reviews' ?></b><?php if ($p['hand']): ?><small>op Google</small><?php else: ?><a href="https://www.zorgscore.nl/tandartsenpraktijk/<?= e($p['zorgscore']) ?>" target="_blank" rel="noopener" aria-label="<?= e($p['naam']) ?> op zorgscore.nl">zorgscore.nl</a><?php endif ?></div>
</li>
<?php
}
