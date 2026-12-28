<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
start_session();
check_csrf();
$_SESSION = [];
session_regenerate_id(true);
session_destroy();
header('Location: login.php');
