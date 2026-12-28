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
    echo "socket=", ini_get('pdo_mysql.default_socket'), " / ", ini_get('mysqli.default_socket'), "\n";
    foreach (['127.0.0.1', 'allez4.mysql.transip.me', 'mysql.transip.me', 'db.transip.me'] as $h) {
        try {
            new PDO(str_replace('host=localhost', "host=$h", $c['dsn']), $c['db_user'], $c['db_pass'], [PDO::ATTR_TIMEOUT => 5]);
            echo "host $h: werkt\n";
        } catch (Throwable $e) { echo "host $h: ", $e->getMessage(), "\n"; }
    }
    $pdo = new PDO($c['dsn'], $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "database: verbonden, versie ", $pdo->query('SELECT VERSION()')->fetchColumn(), "\n";
    require 'www/beheer/lib.php';
    require 'www/beheer/schema.php';
    create_tables();
    echo "tabellen: ok\n";
} catch (Throwable $e) {
    echo "FOUT: ", get_class($e), ': ', $e->getMessage(), ' @ ', basename($e->getFile()), ':', $e->getLine(), "\n";
}
