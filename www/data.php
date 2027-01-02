<?php
// Levert de praktijkgegevens aan de zoekpagina.
// Met backoffice: Zorgscore plus jouw aanpassingen (data.json, zo nodig eerst opnieuw opgebouwd).
// Zonder backoffice (nog niet ingesteld): de gegevens van Zorgscore plus de overgenomen kernwoorden.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
// Altijd navragen of er iets nieuws is, zodat een wijziging uit de backoffice meteen te zien is
header('Cache-Control: no-cache');
$cfg = getenv('ATB_CONFIG') ?: __DIR__ . '/../private/config.php';
$file = null;
if (is_file($cfg)) {
    try {
        require_once __DIR__ . '/beheer/lib.php';
        if (setting('pw_hash')) {
            rebuild_if_stale();
            $file = PUBLIC_JSON;
        }
    } catch (Throwable $e) {
        error_log('data.php: ' . $e->getMessage());
    }
}
if ($file === null) {
    require_once __DIR__ . '/beheer/lib.php';
    echo json_encode(publiek_zonder_backoffice(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$m = @filemtime($file);
if ($m) {
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $m) . ' GMT');
    // Niets veranderd sinds het vorige bezoek: niet opnieuw versturen
    if (strtotime((string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '')) === $m) {
        http_response_code(304);
        exit;
    }
}
readfile($file);
