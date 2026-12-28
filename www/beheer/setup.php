<?php
// Eenmalig: tabellen maken, wachtwoord en tweestapscode instellen.
// Werkt alleen zolang er nog geen wachtwoord is ingesteld.
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/layout.php';

create_tables();
start_session();

if (setting('pw_hash')) {
    page_start('Al ingesteld', 'none');
    echo '<div class="card narrow"><h1>Al ingesteld</h1><p>De backoffice is al ingesteld. <a href="login.php">Inloggen</a></p></div>';
    page_end();
    exit;
}

// Alleen met de eenmalige code uit config.php
$setupKey = (string)(config()['setup_key'] ?? '');
$err = '';
if (empty($_SESSION['totp_new'])) {
    $_SESSION['totp_new'] = base32_encode(random_bytes(20));
}
$secret = $_SESSION['totp_new'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pw = (string)($_POST['pw'] ?? '');
    if ($setupKey === '' || !hash_equals($setupKey, (string)($_POST['key'] ?? ''))) {
        $err = 'De installatiecode klopt niet.';
    } elseif (strlen($pw) < 12) {
        $err = 'Kies een wachtwoord van minstens 12 tekens.';
    } elseif ($pw !== (string)($_POST['pw2'] ?? '')) {
        $err = 'De twee wachtwoorden zijn niet hetzelfde.';
    } elseif (!hash_equals(totp_code($secret, intdiv(time(), 30)), preg_replace('/\D/', '', (string)($_POST['code'] ?? '')))
        && !hash_equals(totp_code($secret, intdiv(time(), 30) - 1), preg_replace('/\D/', '', (string)($_POST['code'] ?? '')))) {
        $err = 'De code uit je app klopt niet. Controleer de sleutel en de tijd op je telefoon.';
    } else {
        setting('pw_hash', password_hash($pw, PASSWORD_DEFAULT));
        setting('totp_secret', $secret);
        unset($_SESSION['totp_new']);
        rebuild_public_json();
        logboek('Backoffice ingesteld');
        flash('Ingesteld. Log nu in met je wachtwoord en de code uit je app.');
        redirect('login.php');
    }
}

$uri = 'otpauth://totp/' . rawurlencode('alletandartsen.nl:beheer') . '?secret=' . $secret . '&issuer=' . rawurlencode('alletandartsen.nl');
page_start('Instellen', 'none');
?>
<div class="card narrow">
  <h1>Backoffice instellen</h1>
  <p>Dit doe je één keer. Daarna is deze pagina uitgeschakeld.</p>
  <?php if ($err): ?><div class="err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label class="f"><span>Installatiecode uit config.php</span><input type="password" name="key" required></label>
    <label class="f"><span>Nieuw wachtwoord (minstens 12 tekens)</span><input type="password" name="pw" minlength="12" required autocomplete="new-password"></label>
    <label class="f"><span>Wachtwoord nog een keer</span><input type="password" name="pw2" minlength="12" required autocomplete="new-password"></label>
    <h2>Tweestapsverificatie</h2>
    <p>Open een authenticator-app op je telefoon, zoals Google Authenticator, Microsoft Authenticator of 1Password. Kies "sleutel invoeren" en typ deze sleutel over:</p>
    <p class="secret"><?= e(trim(chunk_split($secret, 4, ' '))) ?></p>
    <p class="meta">Op je telefoon kun je ook <a href="<?= e($uri) ?>">deze link</a> openen.</p>
    <label class="f"><span>Code van 6 cijfers uit de app</span><input type="text" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" required autocomplete="one-time-code"></label>
    <button class="btn p" type="submit">Instellen</button>
  </form>
</div>
<?php
page_end();
