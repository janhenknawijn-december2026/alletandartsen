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
} catch (Throwable $e) {
    echo "FOUT: ", get_class($e), ': ', $e->getMessage(), ' @ ', basename($e->getFile()), ':', $e->getLine(), "\n";
}
