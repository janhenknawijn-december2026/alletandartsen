<?php
declare(strict_types=1);

function create_tables(): void
{
    $my = is_mysql();
    $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt = $my ? 'TEXT' : 'TEXT';
    $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $sql = [
        "CREATE TABLE IF NOT EXISTS instellingen (k VARCHAR(64) PRIMARY KEY, v $txt)$tail",
        "CREATE TABLE IF NOT EXISTS pogingen (ip VARCHAR(45) NOT NULL, soort VARCHAR(16) NOT NULL, ts DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS logboek (id $id, ts DATETIME NOT NULL, wat VARCHAR(255) NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS praktijk_aanpassingen (
            uuid VARCHAR(40) PRIMARY KEY,
            naam VARCHAR(200) NULL, adres VARCHAR(255) NULL, website VARCHAR(255) NULL,
            telefoon VARCHAR(40) NULL, email VARCHAR(200) NULL,
            lief TINYINT NULL, verborgen TINYINT NOT NULL DEFAULT 0, nieuw TINYINT NOT NULL DEFAULT 0,
            omschrijving $txt NULL, kernwoorden $txt NULL, medewerkers $txt NULL, foto VARCHAR(255) NULL,
            google_cijfer DECIMAL(3,1) NULL, google_aantal INT NULL,
            bijgewerkt DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS abonnementen (
            id $id, uuid VARCHAR(40) NOT NULL, start DATE NOT NULL, eind DATE NOT NULL,
            bedrag DECIMAL(8,2) NOT NULL DEFAULT 100, betaald TINYINT NOT NULL DEFAULT 0,
            gecontroleerd TINYINT NOT NULL DEFAULT 0, notitie VARCHAR(255) NULL)$tail",
        "CREATE TABLE IF NOT EXISTS aanmeldingen (
            id $id, praktijk VARCHAR(200) NOT NULL, plaats VARCHAR(120) NOT NULL,
            naam VARCHAR(120) NOT NULL, email VARCHAR(200) NOT NULL, telefoon VARCHAR(40) NOT NULL,
            bericht $txt NULL, uuid VARCHAR(40) NULL, status VARCHAR(16) NOT NULL DEFAULT 'nieuw',
            ontvangen DATETIME NOT NULL)$tail",
    ];
    foreach ($sql as $s) {
        db()->exec($s);
    }
}
