<?php
// Kopieer naar private/config.php op de server, naast de map www (dus niet erin).
// Het workflow-bestand maakt dit bestand automatisch aan uit de GitHub-secrets DB_NAME, DB_USER, DB_PASS en SETUP_KEY.
return [
    'dsn' => 'mysql:host=localhost;dbname=NAAM_VAN_DE_DATABASE;charset=utf8mb4',
    'db_user' => 'GEBRUIKER',
    'db_pass' => 'WACHTWOORD',
    // Eenmalige code voor beheer/setup.php. Na het instellen doet die pagina niets meer.
    'setup_key' => 'KIES-EEN-LANGE-WILLEKEURIGE-CODE',
    'force_secure_cookie' => true,
];
