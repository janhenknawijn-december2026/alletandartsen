<?php
// Aanmeldformulier voor praktijken die een profiel willen.
declare(strict_types=1);
require __DIR__ . '/beheer/lib.php';

session_name('atb_form');
session_set_cookie_params(['path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || (config()['force_secure_cookie'] ?? true), 'httponly' => true, 'samesite' => 'Lax']);
session_start();
if (empty($_SESSION['t'])) {
    $_SESSION['t'] = bin2hex(random_bytes(16));
    $_SESSION['ts'] = time();
}

$done = false;
$err = '';
$v = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tooFast = time() - (int)($_SESSION['ts'] ?? time()) < 4;
    if (!hash_equals((string)$_SESSION['t'], (string)($_POST['t'] ?? '')) || $v('website_url', 10) !== '' || $tooFast) {
        $err = 'Er ging iets mis. Probeer het opnieuw.';
    } elseif (too_many_attempts('form', 5, 3600)) {
        $err = 'Er zijn al een paar aanmeldingen vanaf dit adres binnen. Probeer het later opnieuw of mail ons.';
    } elseif ($v('praktijk', 200) === '' || $v('plaats', 120) === '' || $v('naam', 120) === '' || !filter_var($v('email', 200), FILTER_VALIDATE_EMAIL) || strlen(preg_replace('/\D/', '', $v('telefoon', 40))) < 9) {
        $err = 'Vul alle velden in, met een geldig e-mailadres en telefoonnummer.';
    } elseif (empty($_POST['akkoord'])) {
        $err = 'Geef aan dat we contact met je mogen opnemen.';
    } else {
        db()->prepare('INSERT INTO aanmeldingen (praktijk, plaats, naam, email, telefoon, bericht, ontvangen) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$v('praktijk', 200), $v('plaats', 120), $v('naam', 120), $v('email', 200), $v('telefoon', 40), $v('bericht', 2000), date('Y-m-d H:i:s')]);
        note_attempt('form');
        $notify = (string)(config()['notify_email'] ?? '');
        if ($notify !== '') {
            @mail($notify, 'Nieuwe aanmelding: ' . $v('praktijk', 200), "Er is een nieuwe aanmelding binnen in de backoffice.\n\nhttps://alletandartsen.nl/beheer/index.php?p=aanmeldingen\n", 'From: noreply@alletandartsen.nl');
        }
        $_SESSION['t'] = bin2hex(random_bytes(16));
        $done = true;
    }
}
header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aanmelden als praktijk | alletandartsen.nl</title>
<meta name="description" content="Meld je praktijk aan voor een eigen profiel op alletandartsen.nl.">
<link href="fonts/nunito.css" rel="stylesheet">
<style>
:root{color-scheme:light dark;--bg:light-dark(#f5f7fb,#0e1522);--card:light-dark(#fff,#161f30);--ink:light-dark(#14213a,#e9eef8);--mute:light-dark(#5d6880,#9eabc4);--line:light-dark(#e1e6ef,#263248);--navy:#13315c;--pink:#e2557a;--pinkbg:light-dark(#fdebf0,#3a1c26)}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:17px/1.6 Nunito,system-ui,sans-serif}
header{background:var(--navy);color:#fff;padding:18px max(16px,5vw)}
header a{color:#fff;font-weight:900;font-size:20px;text-decoration:none}
main{max-width:640px;margin:0 auto;padding:28px 16px 60px}
h1{font-size:clamp(30px,5vw,42px);line-height:1.1;margin:0 0 10px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px}
label{display:block;font-weight:800;font-size:15px;margin-bottom:14px}
label span{display:block;margin-bottom:5px}
input,textarea{width:100%;font:inherit;font-size:16px;color:inherit;background:var(--card);border:1px solid var(--line);border-radius:10px;padding:10px 12px;min-height:46px}
.chk{display:flex;gap:10px;align-items:flex-start;font-weight:600}
.chk input{width:22px;height:22px;min-height:0;margin-top:3px;accent-color:var(--pink)}
.hp{position:absolute;left:-9999px}
button{font:inherit;font-weight:800;border:0;border-radius:24px;background:var(--pink);color:#fff;padding:0 26px;height:50px;cursor:pointer}
.err{background:var(--pinkbg);color:var(--pink);font-weight:800;border-radius:12px;padding:12px 16px;margin-bottom:16px}
.meta{color:var(--mute);font-size:14px}
ul{padding-left:20px}
</style>
</head>
<body>
<header><a href="/">♥ alletandartsen.nl</a></header>
<main>
<?php if ($done): ?>
  <h1>Bedankt voor je aanmelding</h1>
  <p>We bellen je binnen een paar werkdagen terug op het nummer van de praktijk. Daarna maken we samen het profiel.</p>
  <p><a href="/">Terug naar alle tandartsen</a></p>
<?php else: ?>
  <h1>Je praktijk in de kijker</h1>
  <p>Voor ongeveer € 100 per jaar krijgt je praktijk op alletandartsen.nl:</p>
  <ul>
    <li>een eigen profiel met foto, voorstelling en kernwoorden zoals "angstbehandeling" of "nieuwe patiënten welkom"</li>
    <li>een plek als uitgelichte praktijk in de zoekresultaten bij jou in de buurt</li>
    <li>een widget met je cijfer voor je eigen website</li>
  </ul>
  <p class="meta">Je cijfer verandert er niet door. Dat komt altijd uit de reviews.</p>
  <div class="card">
    <?php if ($err): ?><div class="err" role="alert"><?= e($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="t" value="<?= e($_SESSION['t']) ?>">
      <label class="hp" aria-hidden="true">Laat leeg <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
      <label><span>Naam van de praktijk</span><input type="text" id="praktijk" name="praktijk" required maxlength="200" value="<?= e($v('praktijk', 200)) ?>"></label>
      <label><span>Plaats</span><input type="text" id="plaats" name="plaats" required maxlength="120" value="<?= e($v('plaats', 120)) ?>"></label>
      <label><span>Je naam</span><input type="text" id="naam" name="naam" required maxlength="120" autocomplete="name" value="<?= e($v('naam', 120)) ?>"></label>
      <label><span>E-mailadres</span><input type="email" id="email" name="email" required maxlength="200" autocomplete="email" value="<?= e($v('email', 200)) ?>"></label>
      <label><span>Telefoonnummer van de praktijk</span><input type="tel" id="telefoon" name="telefoon" required maxlength="40" autocomplete="tel" value="<?= e($v('telefoon', 40)) ?>"></label>
      <label><span>Vraag of opmerking (mag leeg)</span><textarea id="bericht" name="bericht" rows="4" maxlength="2000"><?= e($v('bericht', 2000)) ?></textarea></label>
      <label class="chk"><input type="checkbox" name="akkoord" value="1" <?= !empty($_POST['akkoord']) ? 'checked' : '' ?>> <span>We mogen contact met je opnemen over een profiel. Lees ook onze <a href="privacy.html">privacyverklaring</a>.</span></label>
      <button type="submit">Aanmelden</button>
    </form>
  </div>
<?php endif; ?>
</main>
</body>
</html>
