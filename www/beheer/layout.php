<?php
declare(strict_types=1);

function page_start(string $title, string $nav = ''): void
{
    $nieuw = 0;
    if (!empty($_SESSION['ok'])) {
        $nieuw = (int)db()->query("SELECT COUNT(*) FROM aanmeldingen WHERE status = 'nieuw'")->fetchColumn();
    }
    $items = [
        ['praktijken', 'Praktijken', ''],
        ['abonnementen', 'Abonnementen', ''],
        ['aanmeldingen', 'Aanmeldingen', $nieuw ? (string)$nieuw : ''],
        ['update', 'Wekelijkse update', ''],
    ];
    $GLOBALS['atb_solo'] = $nav === 'none';
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'none'");
    header('X-Robots-Tag: noindex, nofollow');
    ?><!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Beheer alletandartsen.nl</title>
<link href="../fonts/nunito.css" rel="stylesheet">
<link href="beheer.css" rel="stylesheet">
</head>
<body>
<?php if ($nav !== 'none'): ?>
<div class="app">
<aside>
  <div class="logo"><svg width="26" height="24" viewBox="0 0 100 92" aria-hidden="true"><path d="M50 90C22 68 3 52 3 30 3 14 15 3 29 3c9 0 16 5 21 12C55 8 62 3 71 3c14 0 26 11 26 27 0 22-19 38-47 60z" fill="#e2557a"/></svg>Beheer</div>
  <?php foreach ($items as [$k, $l, $c]): ?>
    <a href="index.php?p=<?= $k ?>" class="<?= $nav === $k ? 'on' : '' ?>"><?= e($l) ?><?= $c !== '' ? ' <span class="cnt hot">' . e($c) . '</span>' : '' ?></a>
  <?php endforeach; ?>
  <a href="../" target="_blank" rel="noopener">Bekijk de site ↗</a>
  <form method="post" action="logout.php" class="who"><?= csrf_field() ?><button type="submit" class="linkbtn">Uitloggen</button></form>
</aside>
<main>
<?php else: ?>
<main class="solo">
<?php endif;
    if (!empty($_SESSION['flash'])) {
        echo '<div class="flash" role="status">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function page_end(): void
{
    echo "</main>\n";
    if (empty($GLOBALS['atb_solo'])) {
        echo "</div>\n";
    }
    echo "</body>\n</html>\n";
}

function flash(string $m): void
{
    $_SESSION['flash'] = $m;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
