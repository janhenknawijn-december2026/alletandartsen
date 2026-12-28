<?php
// Controle op de server: wordt alleen via SSH vanuit GitHub Actions gedraaid.
$home = getenv('HOME') ?: getcwd();
echo "cwd=", getcwd(), " php=", PHP_VERSION, "\n";
echo "pdo_mysql=", extension_loaded('pdo_mysql') ? 'ja' : 'nee', " gd=", extension_loaded('gd') ? 'ja' : 'nee', "\n";
foreach (['www', 'private', 'private/config.php', 'www/beheer/lib.php'] as $p) {
    echo $p, ': ', file_exists($p) ? 'ja' : 'nee', "\n";
}
try {
    $c = require 'private/config.php';
    echo "dsn=", preg_replace('/dbname=[^;]+/', 'dbname=…', $c['dsn']), "\n";
    $pdo = new PDO($c['dsn'], $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "database: verbonden, versie ", $pdo->query('SELECT VERSION()')->fetchColumn(), "\n";
    require 'www/beheer/lib.php';
    require 'www/beheer/schema.php';
    create_tables();
    echo "tabellen: ok\n";

    // Eenmalig (28-12-2026, op verzoek van Jan Henk): label Lieve Tandarts van Narcose Dental weer aan.
    // Alleen het label; de rest van de backoffice-invoer blijft staan. Daarna beslist de backoffice weer.
    if (setting('eenmalig_lief_narcose_dental') === null) {
        $st = db()->prepare('UPDATE praktijk_aanpassingen SET lief = NULL WHERE uuid = ? AND lief = 0');
        $st->execute(['a9fa89ed-08aa-4d29-bb2b-b5c994e4c383']);
        echo "label Narcose Dental: ", $st->rowCount(), " rij aangepast\n";
        if ($st->rowCount() > 0) {
            logboek('Label Lieve Tandarts weer aangezet: Narcose Dental');
            rebuild_public_json();
        }
        setting('eenmalig_lief_narcose_dental', date('Y-m-d H:i:s'));
    }
} catch (Throwable $e) {
    echo "FOUT: ", get_class($e), ': ', $e->getMessage(), ' @ ', basename($e->getFile()), ':', $e->getLine(), "\n";
}
