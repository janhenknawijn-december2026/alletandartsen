<?php
// Levert de praktijkgegevens aan de zoekpagina.
// Met backoffice: Zorgscore plus jouw aanpassingen (data.json, zo nodig eerst opnieuw opgebouwd).
// Zonder backoffice (nog niet ingesteld): de gegevens van Zorgscore zoals ze zijn.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
$cfg = getenv('ATB_CONFIG') ?: __DIR__ . '/../private/config.php';
$file = __DIR__ . '/beheer-data/zorgscore.json';
if (is_file($cfg)) {
    try {
        require __DIR__ . '/beheer/lib.php';
        if (setting('pw_hash')) {
            rebuild_if_stale();
            $file = PUBLIC_JSON;
        }
    } catch (Throwable $e) {
        error_log('data.php: ' . $e->getMessage());
    }
}
$m = @filemtime($file);
if ($m) {
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $m) . ' GMT');
}
readfile($file);
