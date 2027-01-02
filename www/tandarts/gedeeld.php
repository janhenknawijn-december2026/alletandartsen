<?php
// Gedeeld door de vindbare praktijkpagina's, het overzicht en de sitemap.
declare(strict_types=1);
require_once __DIR__ . '/../beheer/lib.php';

// Alle Lieve Tandartsen met een eigen pagina: slug => gegevens, met de aanpassingen uit de backoffice erover.
function lieve_paginas(): array
{
    $ov = [];
    if (is_file(getenv('ATB_CONFIG') ?: ROOT . '/../private/config.php')) {
        try {
            if (setting('pw_hash')) {
                $ov = overrides();
            }
        } catch (Throwable $e) {
            // Zonder database geen aanpassingen, maar wel een pagina
            error_log('praktijkpagina: ' . $e->getMessage());
        }
    }
    $uit = [];
    foreach (zorgscore()['p'] as $r) {
        $u = uuid_of($r);
        $b = profielen_basis()[$u] ?? null;
        $o = $ov[$u] ?? null;
        $lief = $o && $o['lief'] !== null ? (int)$o['lief'] : (int)$r[8];
        if (!$b || !empty($b['dubbel']) || !$lief || ($o && (int)$o['verborgen'] === 1)) {
            continue;
        }
        $oms = profiel_veld($u, $o, 'omschrijving');
        if ($oms === null && empty($b['vast'])) {
            continue;
        }
        $of = fn(string $k, $v) => $o && $o[$k] !== null && $o[$k] !== '' ? $o[$k] : $v;
        $foto = profiel_veld($u, $o, 'foto');
        $eigen = $foto !== null && $foto === ($b['foto'] ?? null);
        $site = (string)$of('website', $r[10]);
        // Net als op de zoekpagina: eigen Google-cijfer zolang Zorgscore niets heeft, en het vinkje voor nieuwe patiënten
        $hand = $o && $o['google_cijfer'] !== null && (float)$r[4] == 0.0;
        if ($hand) {
            $r[4] = round((float)$o['google_cijfer'], 1);
            $r[5] = (int)($o['google_aantal'] ?? 0);
            $r[6] = 'Google';
        }
        $kw = kernwoorden_van($u, $o);
        if ($o && (int)$o['nieuw'] === 1 && !in_array('Nieuwe patiënten welkom', $kw, true)) {
            $kw[] = 'Nieuwe patiënten welkom';
        }
        $uit[$b['slug']] = [
            'uuid' => $u, 'slug' => $b['slug'], 'naam' => $of('naam', $r[0]), 'plaats' => $b['plaats'],
            'adres' => $of('adres', $r[9]), 'lat' => $r[2], 'lon' => $r[3],
            'cijfer' => (int)$r[5] > 0 ? ((float)$r[4] === 10.0 ? '10' : number_format((float)$r[4], 1, ',', '')) : null,
            'aantal' => (int)$r[5], 'bron' => $r[6], 'zorgscore' => $r[11], 'hand' => $hand,
            'site' => $site === '' ? null : (preg_match('~^https?://~i', $site) ? $site : 'https://' . $site),
            'tel' => profiel_veld($u, $o, 'telefoon'), 'oms' => $oms,
            'kort' => $b['kort'] ?? null, 'kw' => $kw, 'med' => ($o['medewerkers'] ?? '') ?: null,
            'foto' => $foto, 'alt' => $eigen ? $b['alt'] : 'Foto van ' . $of('naam', $r[0]),
            'maat' => $eigen ? [$b['fb'], $b['fh']] : null, 'logo' => $eigen && !empty($b['logo']),
        ];
    }
    uasort($uit, fn($a, $b) => [ltrim($a['plaats'], "'"), $a['naam']] <=> [ltrim($b['plaats'], "'"), $b['naam']]);
    return $uit;
}

function afstand(array $a, array $b): float
{
    return hypot(($a['lat'] - $b['lat']) * 110.57, ($a['lon'] - $b['lon']) * cos(deg2rad(52.5)) * 111.32);
}

function pagina_kop(string $titel, string $oms, string $url, ?string $foto = null, ?array $schema = null, bool $index = true): void
{
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titel) ?></title>
<meta name="description" content="<?= e($oms) ?>">
<?php if (!$index): ?><meta name="robots" content="noindex">
<?php endif ?>
<link rel="canonical" href="<?= e($url) ?>">
<meta property="og:title" content="<?= e($titel) ?>">
<meta property="og:description" content="<?= e($oms) ?>">
<meta property="og:url" content="<?= e($url) ?>">
<?php if ($foto): ?><meta property="og:image" content="<?= e($foto) ?>">
<?php endif ?>
<link href="/fonts/nunito.css" rel="stylesheet">
<link href="/tandarts/pagina.css?v=<?= filemtime(__DIR__ . '/pagina.css') ?>" rel="stylesheet">
<?php if ($schema): ?><script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif ?>
</head>
<body>
<header><a href="/">♥ alletandartsen.nl</a></header>
<main>
<?php
}
