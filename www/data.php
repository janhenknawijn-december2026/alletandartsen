<?php
// Levert de praktijkgegevens aan de zoekpagina.
// Met backoffice: Zorgscore plus jouw aanpassingen (data.json, zo nodig eerst opnieuw opgebouwd).
// Zonder backoffice (nog niet ingesteld): de gegevens van Zorgscore plus de overgenomen kernwoorden.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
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
}
readfile($file);
