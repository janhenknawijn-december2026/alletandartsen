<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/layout.php';

start_session();
if (!setting('pw_hash')) {
    redirect('setup.php');
}
if (!empty($_SESSION['ok'])) {
    redirect('index.php');
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (too_many_attempts('login', 5, 900)) {
        $err = 'Te vaak geprobeerd. Wacht een kwartier en probeer het dan opnieuw.';
    } else {
        $okPw = password_verify((string)($_POST['pw'] ?? ''), (string)setting('pw_hash'));
        $okCode = $okPw && totp_check((string)setting('totp_secret'), (string)($_POST['code'] ?? ''));
        if ($okPw && $okCode) {
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            if (password_needs_rehash((string)setting('pw_hash'), PASSWORD_DEFAULT)) {
                setting('pw_hash', password_hash((string)$_POST['pw'], PASSWORD_DEFAULT));
            }
            logboek('Ingelogd vanaf ' . client_ip());
            redirect('index.php');
        }
        note_attempt('login');
        $err = 'Wachtwoord of code klopt niet.';
    }
}

page_start('Inloggen', 'none');
?>
<div class="card narrow">
  <h1>Inloggen</h1>
  <?php if ($err): ?><div class="err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label class="f"><span>Wachtwoord</span><input type="password" name="pw" required autocomplete="current-password" autofocus></label>
    <label class="f"><span>Code uit je app</span><input type="text" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" required autocomplete="one-time-code"></label>
    <button class="btn p" type="submit">Inloggen</button>
  </form>
</div>
<?php
page_end();
