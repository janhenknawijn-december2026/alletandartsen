<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/layout.php';

require_login();
rebuild_if_stale();

$p = (string)($_GET['p'] ?? 'praktijken');
$z = zorgscore();
$byUuid = [];
foreach ($z['p'] as $i => $r) {
    $byUuid[uuid_of($r)] = $i;
}

// ---------- Acties ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = (string)($_POST['a'] ?? '');
    $u = (string)($_POST['uuid'] ?? '');
    if ($a === 'praktijk' && isset($byUuid[$u])) {
        save_praktijk($u, $z['p'][$byUuid[$u]]);
        rebuild_public_json();
        flash('Opgeslagen en op de site gezet.');
        redirect('index.php?p=praktijk&u=' . rawurlencode($u));
    }
    if ($a === 'reset' && isset($byUuid[$u])) {
        db()->prepare('DELETE FROM praktijk_aanpassingen WHERE uuid = ?')->execute([$u]);
        logboek('Aanpassingen teruggedraaid: ' . $z['p'][$byUuid[$u]][0]);
        rebuild_public_json();
        flash('Teruggezet naar de gegevens van Zorgscore.');
        redirect('index.php?p=praktijk&u=' . rawurlencode($u));
    }
    if ($a === 'abo' && isset($byUuid[$u])) {
        save_abonnement($u);
        rebuild_public_json();
        flash('Abonnement opgeslagen.');
        redirect('index.php?p=praktijk&u=' . rawurlencode($u) . '#abonnement');
    }
    if ($a === 'abo_del') {
        db()->prepare('DELETE FROM abonnementen WHERE id = ?')->execute([(int)$_POST['id']]);
        logboek('Abonnement verwijderd #' . (int)$_POST['id']);
        rebuild_public_json();
        flash('Abonnement verwijderd.');
        redirect('index.php?p=' . (isset($byUuid[$u]) ? 'praktijk&u=' . rawurlencode($u) : 'abonnementen'));
    }
    if ($a === 'aanmelding') {
        $st = (string)($_POST['status'] ?? '');
        if (in_array($st, ['nieuw', 'gecontroleerd', 'afgerond', 'afgewezen'], true)) {
            $link = isset($byUuid[$u]) ? $u : null;
            db()->prepare('UPDATE aanmeldingen SET status = ?, uuid = COALESCE(?, uuid) WHERE id = ?')->execute([$st, $link, (int)$_POST['id']]);
            logboek('Aanmelding #' . (int)$_POST['id'] . ' → ' . $st);
        }
        flash('Aanmelding bijgewerkt.');
        redirect('index.php?p=aanmeldingen');
    }
    if ($a === 'rebuild') {
        $n = rebuild_public_json();
        flash("De site is opnieuw opgebouwd met $n praktijken.");
        redirect('index.php?p=update');
    }
    http_response_code(400);
    exit('Onbekende actie.');
}

function post_str(string $k, int $max = 255): ?string
{
    $v = trim((string)($_POST[$k] ?? ''));
    return $v === '' ? null : mb_substr($v, 0, $max);
}

function save_praktijk(string $u, array $row): void
{
    $old = db()->prepare('SELECT * FROM praktijk_aanpassingen WHERE uuid = ?');
    $old->execute([$u]);
    $old = $old->fetch() ?: [];

    $kw = array_values(array_intersect(array_merge(...array_values(KERNWOORDEN)), (array)($_POST['kw'] ?? [])));
    // Alleen opslaan als het afwijkt van de overgenomen kernwoorden; een lege lijst betekent: bewust geen
    $basis = kernwoorden_basis()[$u] ?? [];
    $kwZelfde = !array_diff($kw, $basis) && !array_diff($basis, $kw);
    $site = post_str('website');
    if ($site !== null && !preg_match('~^https?://~i', $site)) {
        $site = 'https://' . $site;
    }
    $email = post_str('email', 200);
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = null;
    }
    $g = post_str('google_cijfer', 5);
    $g = $g !== null ? (float)str_replace(',', '.', $g) : null;
    if ($g !== null && ($g <= 0 || $g > 10)) {
        $g = null;
    }
    $lief = isset($_POST['lief']) ? 1 : 0;

    // Gelijk aan het basisprofiel: niets opslaan. Leeggemaakt terwijl er een basis is: '' (bewust geen).
    $pb = profielen_basis()[$u] ?? [];
    $tegenover = fn(?string $v, ?string $b) => $b === null ? $v : ($v === null ? '' : ($v === $b ? null : $v));
    $oms = post_str('omschrijving', 1500);
    $oms = $tegenover($oms !== null ? str_replace("\r\n", "\n", $oms) : null, $pb['oms'] ?? null);

    $foto = $old['foto'] ?? null;
    if (!empty($_POST['foto_weg'])) {
        $foto = $tegenover(null, $pb['foto'] ?? null);
    }
    if (!empty($_FILES['foto']['tmp_name']) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
        $foto = store_photo($_FILES['foto']['tmp_name'], $u) ?? $foto;
    }

    $v = [
        'naam' => ($n = post_str('naam', 200)) !== $row[0] ? $n : null,
        'adres' => ($ad = post_str('adres')) !== ($row[9] ?: null) ? $ad : null,
        'website' => $site !== ($row[10] ?: null) ? $site : null,
        'telefoon' => $tegenover(post_str('telefoon', 40), $pb['tel'] ?? null),
        'email' => $email,
        'lief' => $lief === (int)$row[8] ? null : $lief,
        'verborgen' => isset($_POST['verborgen']) ? 1 : 0,
        'nieuw' => isset($_POST['nieuw']) ? 1 : 0,
        'omschrijving' => $oms,
        'kernwoorden' => $kwZelfde ? null : json_encode($kw, JSON_UNESCAPED_UNICODE),
        'medewerkers' => post_str('medewerkers', 1000),
        'foto' => $foto,
        'google_cijfer' => $g,
        'google_aantal' => $g !== null ? max(0, (int)($_POST['google_aantal'] ?? 0)) : null,
    ];
    db()->prepare('DELETE FROM praktijk_aanpassingen WHERE uuid = ?')->execute([$u]);
    $empty = !array_filter($v, fn($x) => $x !== null && $x !== 0);
    if (!$empty) {
        $cols = array_keys($v);
        $sql = 'INSERT INTO praktijk_aanpassingen (uuid, ' . implode(', ', $cols) . ', bijgewerkt) VALUES (?' . str_repeat(', ?', count($cols)) . ', ?)';
        db()->prepare($sql)->execute(array_merge([$u], array_values($v), [date('Y-m-d H:i:s')]));
    }
    logboek('Praktijk aangepast: ' . $row[0]);
}

function store_photo(string $tmp, string $u): ?string
{
    $info = @getimagesize($tmp);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || filesize($tmp) > 10 * 1024 * 1024) {
        flash('De foto is niet opgeslagen: gebruik een JPG, PNG of WebP tot 10 MB.');
        return null;
    }
    $src = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
    };
    if (!$src) {
        return null;
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
        $src = match ($o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
    }
    $w = imagesx($src); $h = imagesy($src);
    $nw = min(1200, $w); $nh = (int)round($h * $nw / $w);
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = preg_replace('/[^a-f0-9-]/', '', $u) . '-' . bin2hex(random_bytes(3)) . '.jpg';
    imagejpeg($dst, UPLOAD_DIR . '/' . $name, 82);
    return 'uploads/' . $name;
}

function save_abonnement(string $u): void
{
    $start = (string)($_POST['start'] ?? '');
    $eind = (string)($_POST['eind'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eind) || $eind < $start) {
        flash('Controleer de start- en einddatum.');
        redirect('index.php?p=praktijk&u=' . rawurlencode($u) . '#abonnement');
    }
    $bedrag = (float)str_replace(',', '.', (string)($_POST['bedrag'] ?? '100'));
    $args = [$start, $eind, $bedrag, isset($_POST['betaald']) ? 1 : 0, isset($_POST['gecontroleerd']) ? 1 : 0, post_str('notitie')];
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        db()->prepare('UPDATE abonnementen SET start = ?, eind = ?, bedrag = ?, betaald = ?, gecontroleerd = ?, notitie = ? WHERE id = ? AND uuid = ?')->execute(array_merge($args, [$id, $u]));
    } else {
        db()->prepare('INSERT INTO abonnementen (start, eind, bedrag, betaald, gecontroleerd, notitie, uuid) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute(array_merge($args, [$u]));
    }
    logboek('Abonnement opgeslagen voor ' . $u);
}

// ---------- Weergave ----------

function tags(array $r, ?array $o, bool $ab): string
{
    $lief = $o && $o['lief'] !== null ? (int)$o['lief'] : (int)$r[8];
    $t = '';
    if ($lief) $t .= '<span class="tag t-lief">♥ Lieve Tandarts</span>';
    if ($ab) $t .= '<span class="tag t-ab">Abonnement</span>';
    if ($r[7]) $t .= '<span class="tag t-ver">✓ Geverifieerd</span>';
    if ($o && (int)$o['verborgen']) $t .= '<span class="tag t-off">Verborgen</span>';
    if ($o) $t .= '<span class="tag t-edit">Aangepast</span>';
    return $t;
}

$ov = overrides();
$ab = abonnementen_actief();

if ($p === 'praktijk') {
    $u = (string)($_GET['u'] ?? '');
    if (!isset($byUuid[$u])) {
        redirect('index.php');
    }
    $r = $z['p'][$byUuid[$u]];
    $o = $ov[$u] ?? null;
    $val = fn(string $k, $fallback = '') => $o && $o[$k] !== null ? $o[$k] : $fallback;
    $lief = $o && $o['lief'] !== null ? (int)$o['lief'] : (int)$r[8];
    $kw = kernwoorden_van($u, $o);
    $foto = profiel_veld($u, $o, 'foto');
    $abs = db()->prepare('SELECT * FROM abonnementen WHERE uuid = ? ORDER BY eind DESC');
    $abs->execute([$u]);
    $abs = $abs->fetchAll();
    page_start($r[0], 'praktijken');
    ?>
    <a class="back" href="index.php?p=praktijken">← Alle praktijken</a>
    <h1><?= e($val('naam', $r[0])) ?></h1>
    <p class="sub"><?= e($val('adres', $r[9] ?: $r[1])) ?> · <a href="https://www.zorgscore.nl/tandartsenpraktijk/<?= e($r[11]) ?>" target="_blank" rel="noopener">Bekijk op Zorgscore</a></p>
    <div class="tags"><?= tags($r, $o, isset($ab[$u])) ?></div>

    <form method="post" enctype="multipart/form-data" class="grid2">
      <?= csrf_field() ?><input type="hidden" name="a" value="praktijk"><input type="hidden" name="uuid" value="<?= e($u) ?>">
      <div class="stackc">
        <div class="card"><h2>Gegevens</h2>
          <label class="f"><span>Naam</span><input type="text" name="naam" value="<?= e($val('naam', $r[0])) ?>" maxlength="200"></label>
          <label class="f"><span>Adres</span><input type="text" name="adres" value="<?= e($val('adres', $r[9])) ?>"></label>
          <div class="row2">
            <label class="f"><span>Website</span><input type="url" name="website" value="<?= e($val('website', $r[10] ? (preg_match('~^https?://~', $r[10]) ? $r[10] : 'https://' . $r[10]) : '')) ?>"></label>
            <label class="f"><span>Telefoon</span><input type="tel" name="telefoon" value="<?= e(profiel_veld($u, $o, 'telefoon')) ?>"></label>
          </div>
          <label class="f"><span>E-mail van de praktijk (niet op de site)</span><input type="email" name="email" value="<?= e($val('email')) ?>"></label>
          <p class="meta">Wat je hier aanpast, blijft staan na de wekelijkse update.</p>
        </div>
        <div class="card"><h2>Profiel</h2>
          <p class="meta">Zichtbaar op de site bij Lieve Tandartsen en praktijken met een abonnement. De kernwoorden zijn bij elke praktijk zichtbaar.</p>
          <div class="photo"><?php if ($foto): ?><img src="../<?= e($foto) ?>" alt="Foto van de praktijk"><?php else: ?>Nog geen foto<?php endif; ?></div>
          <label class="f"><span>Foto of logo (JPG, PNG of WebP)</span><input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
          <?php if ($foto): ?><label class="chk"><input type="checkbox" name="foto_weg" value="1"> Foto verwijderen</label><?php endif; ?>
          <label class="f"><span>Korte voorstelling</span><textarea name="omschrijving" rows="12" maxlength="1500"><?= e(profiel_veld($u, $o, 'omschrijving')) ?></textarea></label>
          <fieldset class="kwset"><legend>Kernwoorden</legend>
            <?php foreach (KERNWOORDEN as $groep => $woorden): ?>
              <div class="kwg"><b><?= e($groep) ?></b>
              <?php foreach ($woorden as $w): ?>
                <label class="chk"><input type="checkbox" name="kw[]" value="<?= e($w) ?>" <?= in_array($w, $kw, true) ? 'checked' : '' ?>> <?= e($w) ?></label>
              <?php endforeach; ?></div>
            <?php endforeach; ?>
          </fieldset>
          <label class="f"><span>Medewerkers, één per regel</span><textarea name="medewerkers" rows="3" maxlength="1000"><?= e($val('medewerkers')) ?></textarea></label>
        </div>
      </div>
      <div class="stackc">
        <div class="card"><h2>Zichtbaarheid en labels</h2>
          <label class="sw"><span>♥ Lieve Tandarts<small>Roze label en eigen profielpagina</small></span><input type="checkbox" class="tg" name="lief" value="1" <?= $lief ? 'checked' : '' ?>></label>
          <label class="sw"><span>Nieuwe patiënten welkom<small>Wordt op het profiel getoond</small></span><input type="checkbox" class="tg" name="nieuw" value="1" <?= (int)$val('nieuw', 0) ? 'checked' : '' ?>></label>
          <label class="sw"><span>Verbergen op de site<small>Bijvoorbeeld als de praktijk gesloten is</small></span><input type="checkbox" class="tg" name="verborgen" value="1" <?= (int)$val('verborgen', 0) ? 'checked' : '' ?>></label>
        </div>
        <div class="card"><h2>Reviews</h2>
          <?php if ($r[12]): foreach ($r[12] as [$b, $s, $n]): ?>
            <div class="rv"><b><?= e((string)$b) ?></b><b><?= e(str_replace('.', ',', (string)$s)) ?></b><span class="meta"><?= e((string)$n) ?> reviews</span><span class="meta">Zorgscore, <?= e($z['stamp']) ?></span></div>
          <?php endforeach; else: ?><p class="meta">Zorgscore toont geen reviews voor deze praktijk.</p><?php endif; ?>
          <div class="row2">
            <label class="f"><span>Eigen Google-cijfer (op 10)</span><input type="text" name="google_cijfer" inputmode="decimal" value="<?= e($val('google_cijfer') !== '' ? str_replace('.', ',', (string)$val('google_cijfer')) : '') ?>" placeholder="bijv. 9,2"></label>
            <label class="f"><span>Aantal Google-reviews</span><input type="number" name="google_aantal" min="0" value="<?= e((string)$val('google_aantal')) ?>"></label>
          </div>
          <p class="meta">Wordt alleen gebruikt zolang Zorgscore zelf 0 toont.</p>
        </div>
        <div class="save"><button class="btn p" type="submit">Opslaan</button></div>
      </div>
    </form>

    <div class="card" id="abonnement" style="margin-top:16px"><h2>Abonnement</h2>
      <?php foreach ($abs as $a): ?>
        <form method="post" class="abo">
          <?= csrf_field() ?><input type="hidden" name="a" value="abo"><input type="hidden" name="uuid" value="<?= e($u) ?>"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <div class="row4">
            <label class="f"><span>Start</span><input type="date" name="start" value="<?= e($a['start']) ?>" required></label>
            <label class="f"><span>Einde</span><input type="date" name="eind" value="<?= e($a['eind']) ?>" required></label>
            <label class="f"><span>Bedrag (€)</span><input type="text" name="bedrag" inputmode="decimal" value="<?= e(str_replace('.', ',', (string)(float)$a['bedrag'])) ?>"></label>
            <label class="f"><span>Notitie</span><input type="text" name="notitie" value="<?= e($a['notitie']) ?>"></label>
          </div>
          <label class="chk"><input type="checkbox" name="betaald" value="1" <?= $a['betaald'] ? 'checked' : '' ?>> Factuur betaald</label>
          <label class="chk"><input type="checkbox" name="gecontroleerd" value="1" <?= $a['gecontroleerd'] ? 'checked' : '' ?>> Gecontroleerd door terug te bellen</label>
          <div class="bar"><button class="btn" type="submit">Opslaan</button>
            <button class="btn o" type="submit" name="a" value="abo_del" formnovalidate>Verwijderen</button>
            <?= $a['eind'] >= date('Y-m-d') ? '<span class="tag t-ab">Actief</span>' : '<span class="tag t-off">Afgelopen</span>' ?></div>
        </form>
      <?php endforeach; ?>
      <form method="post" class="abo">
        <?= csrf_field() ?><input type="hidden" name="a" value="abo"><input type="hidden" name="uuid" value="<?= e($u) ?>">
        <p class="meta"><?= $abs ? 'Nieuwe periode toevoegen' : 'Nog geen abonnement. Voeg er een toe:' ?></p>
        <div class="row4">
          <label class="f"><span>Start</span><input type="date" name="start" value="<?= date('Y-m-d') ?>" required></label>
          <label class="f"><span>Einde</span><input type="date" name="eind" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required></label>
          <label class="f"><span>Bedrag (€)</span><input type="text" name="bedrag" inputmode="decimal" value="100"></label>
          <label class="f"><span>Notitie</span><input type="text" name="notitie"></label>
        </div>
        <label class="chk"><input type="checkbox" name="betaald" value="1"> Factuur betaald</label>
        <label class="chk"><input type="checkbox" name="gecontroleerd" value="1"> Gecontroleerd door terug te bellen</label>
        <div class="bar"><button class="btn" type="submit">Abonnement toevoegen</button></div>
      </form>
    </div>

    <?php if ($o): ?>
    <form method="post" class="danger"><?= csrf_field() ?><input type="hidden" name="a" value="reset"><input type="hidden" name="uuid" value="<?= e($u) ?>">
      <button class="btn o" type="submit">Al mijn aanpassingen bij deze praktijk terugdraaien</button></form>
    <?php endif;
    page_end();
    exit;
}

if ($p === 'abonnementen') {
    $rows = db()->query('SELECT * FROM abonnementen ORDER BY eind')->fetchAll();
    $today = date('Y-m-d');
    $soon = date('Y-m-d', strtotime('+45 days'));
    $act = array_filter($rows, fn($a) => $a['eind'] >= $today);
    page_start('Abonnementen', 'abonnementen');
    ?>
    <h1>Abonnementen</h1>
    <p class="sub">Een abonnement voeg je toe op de pagina van de praktijk.</p>
    <div class="kpis">
      <div class="kpi"><b><?= count($act) ?></b><span>actief</span></div>
      <div class="kpi w"><b><?= count(array_filter($act, fn($a) => $a['eind'] <= $soon)) ?></b><span>loopt binnen 45 dagen af</span></div>
      <div class="kpi p"><b><?= count(array_filter($act, fn($a) => !$a['betaald'])) ?></b><span>factuur nog open</span></div>
      <div class="kpi"><b>€ <?= number_format(array_sum(array_map(fn($a) => (float)$a['bedrag'], $act)), 0, ',', '.') ?></b><span>per jaar</span></div>
    </div>
    <?php if ($rows): ?>
    <div class="tbl"><table class="stack"><thead><tr><th>Praktijk</th><th>Start</th><th>Einde</th><th>Factuur</th><th>Gecontroleerd</th></tr></thead><tbody>
    <?php foreach ($rows as $a): $i = $byUuid[$a['uuid']] ?? null; $nm = $i !== null ? $z['p'][$i][0] : '(niet meer op Zorgscore)'; ?>
      <tr><td><a class="nm" href="index.php?p=praktijk&amp;u=<?= e(rawurlencode($a['uuid'])) ?>"><?= e($nm) ?></a><br><span class="meta"><?= $i !== null ? e($z['p'][$i][1]) : '' ?></span></td>
        <td><?= e(nl_date($a['start'])) ?></td>
        <td><?= e(nl_date($a['eind'])) ?><?= $a['eind'] < $today ? ' <span class="tag t-off">afgelopen</span>' : ($a['eind'] <= $soon ? ' <span class="tag t-off">bijna</span>' : '') ?></td>
        <td><?= $a['betaald'] ? '<span class="tag t-ab">Betaald</span>' : '<span class="tag t-lief">Open</span>' ?></td>
        <td><?= $a['gecontroleerd'] ? 'Ja' : 'Nee' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><div class="card"><p>Nog geen abonnementen. Open een praktijk en voeg daar een abonnement toe.</p></div><?php endif;
    page_end();
    exit;
}

if ($p === 'aanmeldingen') {
    $rows = db()->query("SELECT * FROM aanmeldingen ORDER BY (status = 'nieuw') DESC, ontvangen DESC")->fetchAll();
    page_start('Aanmeldingen', 'aanmeldingen');
    ?>
    <h1>Aanmeldingen</h1>
    <p class="sub">Via het formulier op <a href="../aanmelden.php" target="_blank" rel="noopener">alletandartsen.nl/aanmelden.php</a>. Bel terug op het nummer dat op Zorgscore of de eigen website staat, en zet pas daarna iets online.</p>
    <?php if (!$rows): ?><div class="card"><p>Nog geen aanmeldingen.</p></div><?php endif; ?>
    <div class="sect">
    <?php foreach ($rows as $a):
        $q = mb_strtolower($a['praktijk']);
        $match = $a['uuid'];
        if (!$match) {
            foreach ($z['p'] as $r) {
                if (mb_strtolower($r[0]) === $q && mb_strtolower($r[1]) === mb_strtolower($a['plaats'])) { $match = uuid_of($r); break; }
            }
        } ?>
      <div class="card">
        <h2><?= e($a['praktijk']) ?></h2>
        <p class="meta"><?= e($a['plaats']) ?> · ontvangen <?= e(nl_date($a['ontvangen'])) ?> · <span class="tag t-edit"><?= e($a['status']) ?></span></p>
        <p><?= nl2br(e($a['bericht'])) ?></p>
        <p class="meta"><?= e($a['naam']) ?> · <?= e($a['email']) ?> · <?= e($a['telefoon']) ?></p>
        <form method="post" class="bar"><?= csrf_field() ?><input type="hidden" name="a" value="aanmelding"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="uuid" value="<?= e((string)$match) ?>">
          <?php if ($a['status'] === 'nieuw'): ?><button class="btn" name="status" value="gecontroleerd">Teruggebeld en gecontroleerd</button><button class="btn o" name="status" value="afgewezen">Afwijzen</button>
          <?php elseif ($a['status'] === 'gecontroleerd'): ?><button class="btn p" name="status" value="afgerond">Afgerond</button>
          <?php endif; ?>
          <?php if ($match): ?><a class="ln" href="index.php?p=praktijk&amp;u=<?= e(rawurlencode((string)$match)) ?>">Praktijk openen</a><?php else: ?><span class="meta">Niet automatisch gevonden. Zoek de praktijk bij Praktijken.</span><?php endif; ?>
        </form>
      </div>
    <?php endforeach; ?>
    </div>
    <?php
    page_end();
    exit;
}

if ($p === 'update') {
    $rap = json_decode((string)@file_get_contents(DATA_DIR . '/rapport.json'), true) ?: [];
    $find = function (string $s) use ($z): ?string {
        if (!preg_match('/^(.*) \((.*)\)$/', $s, $m)) return null;
        foreach ($z['p'] as $r) if ($r[0] === $m[1] && $r[1] === $m[2]) return uuid_of($r);
        return null;
    };
    $li = function (array $arr, int $lim) use ($find): string {
        $h = '';
        foreach (array_slice($arr, 0, $lim) as $n) {
            $u = $find((string)$n);
            $h .= '<li>' . ($u ? '<a class="ln" href="index.php?p=praktijk&amp;u=' . e(rawurlencode($u)) . '">' . e((string)$n) . '</a>' : e((string)$n)) . '</li>';
        }
        if (count($arr) > $lim) $h .= '<li class="meta">en nog ' . (count($arr) - $lim) . '</li>';
        return $h;
    };
    $nul = array_values(array_filter($z['p'], fn($r) => !(float)$r[4] && !isset($GLOBALS['ov'][uuid_of($r)]['google_cijfer'])));
    page_start('Wekelijkse update', 'update');
    ?>
    <h1><?= count($rap['nieuw'] ?? []) ?> nieuwe praktijken deze week</h1>
    <p class="sub">Update van <?= e($z['stamp']) ?>. De site is opgebouwd op <?= e((string)setting('rebuilt_at')) ?>.</p>
    <div class="kpis">
      <div class="kpi"><b><?= number_format((int)($rap['totaal'] ?? count($z['p'])), 0, ',', '.') ?></b><span>praktijken<?= isset($rap['vorige']) ? ', was ' . number_format((int)$rap['vorige'], 0, ',', '.') : '' ?></span></div>
      <div class="kpi"><b><?= (int)($rap['score_gewijzigd'] ?? 0) ?></b><span>scores gewijzigd</span></div>
      <div class="kpi w"><b><?= count($rap['mislukt'] ?? []) ?></b><span>pagina's niet geladen</span></div>
      <div class="kpi w"><b><?= count($nul) ?></b><span>staan op 0</span></div>
    </div>
    <div class="sect">
      <div class="card"><h2>Lieve Tandarts-link, nog zonder label</h2><p class="meta">Deze praktijken linken naar delievetandarts.nl.</p><ul class="list"><?= $li($rap['lieve_tandarts_link_zonder_label'] ?? [], 10) ?></ul></div>
      <div class="card"><h2>Nieuw op Zorgscore</h2><ul class="list"><?= $li($rap['nieuw'] ?? [], 8) ?></ul></div>
      <div class="card"><h2>Score 0, nakijken</h2><ul class="list"><?php foreach (array_slice($nul, 0, 8) as $r): ?><li><a class="ln" href="index.php?p=praktijk&amp;u=<?= e(rawurlencode(uuid_of($r))) ?>"><?= e($r[0]) ?> (<?= e($r[1]) ?>)</a></li><?php endforeach; ?><?= count($nul) > 8 ? '<li class="meta">en nog ' . (count($nul) - 8) . '</li>' : '' ?></ul></div>
      <div class="card"><h2>Vinkje verdwenen op Zorgscore</h2><ul class="list"><?= $li($rap['vinkje_niet_meer_op_zorgscore'] ?? [], 8) ?></ul></div>
      <div class="card"><h2>Laatste wijzigingen</h2><ul class="list"><?php foreach (db()->query('SELECT * FROM logboek ORDER BY id DESC LIMIT 8') as $l): ?><li><span class="meta"><?= e(nl_date($l['ts'])) ?> <?= e(substr($l['ts'], 11, 5)) ?></span> <?= e($l['wat']) ?></li><?php endforeach; ?></ul></div>
    </div>
    <form method="post" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="a" value="rebuild"><button class="btn o" type="submit">Site nu opnieuw opbouwen</button></form>
    <?php
    page_end();
    exit;
}

// Praktijkenlijst
$q = trim((string)($_GET['q'] ?? ''));
$f = (string)($_GET['f'] ?? 'alle');
$page = max(0, (int)($_GET['pg'] ?? 0));
$L = [];
foreach ($z['p'] as $r) {
    $u = uuid_of($r);
    $o = $ov[$u] ?? null;
    $lief = $o && $o['lief'] !== null ? (int)$o['lief'] : (int)$r[8];
    $ok = match ($f) {
        'lief' => (bool)$lief,
        'ab' => isset($ab[$u]),
        'ver' => (bool)$r[7],
        'nul' => !(float)$r[4] && !($o && $o['google_cijfer'] !== null),
        'off' => $o && (int)$o['verborgen'],
        'edit' => (bool)$o,
        default => true,
    };
    if ($ok && $q !== '' && !str_contains(mb_strtolower($r[0] . ' ' . $r[1] . ' ' . $r[9] . ' ' . ($o['naam'] ?? '')), mb_strtolower($q))) {
        $ok = false;
    }
    if ($ok) $L[] = [$r, $o, $u];
}
$per = 50;
$pages = max(1, (int)ceil(count($L) / $per));
$page = min($page, $pages - 1);
$cnt = fn(string $ff) => count(array_filter($z['p'], fn($r) => match ($ff) {
    'lief' => (int)(($ov[uuid_of($r)]['lief'] ?? null) ?? $r[8]) === 1,
    'nul' => !(float)$r[4] && !isset($ov[uuid_of($r)]['google_cijfer']),
    'ver' => (bool)$r[7],
}));
$link = fn(array $x) => 'index.php?' . http_build_query(array_merge(['p' => 'praktijken', 'q' => $q, 'f' => $f], $x));
page_start('Praktijken', 'praktijken');
?>
<h1>Praktijken</h1>
<p class="sub">Stand van de wekelijkse update van <?= e($z['stamp']) ?>.</p>
<div class="kpis">
  <a class="kpi" href="<?= e($link(['f' => 'alle', 'pg' => 0])) ?>"><b><?= number_format(count($z['p']), 0, ',', '.') ?></b><span>praktijken</span></a>
  <a class="kpi p" href="<?= e($link(['f' => 'lief', 'pg' => 0])) ?>"><b><?= $cnt('lief') ?></b><span>Lieve Tandartsen</span></a>
  <a class="kpi" href="<?= e($link(['f' => 'ab', 'pg' => 0])) ?>"><b><?= count($ab) ?></b><span>met abonnement</span></a>
  <a class="kpi" href="<?= e($link(['f' => 'ver', 'pg' => 0])) ?>"><b><?= $cnt('ver') ?></b><span>geverifieerd</span></a>
  <a class="kpi w" href="<?= e($link(['f' => 'nul', 'pg' => 0])) ?>"><b><?= $cnt('nul') ?></b><span>met score 0</span></a>
</div>
<form method="get" class="bar"><input type="hidden" name="p" value="praktijken"><input type="hidden" name="f" value="<?= e($f) ?>">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Zoek op naam, plaats of adres" aria-label="Zoeken"><button class="btn" type="submit">Zoeken</button></form>
<div class="chips">
<?php foreach (['alle' => 'Alle', 'lief' => 'Lieve Tandarts', 'ab' => 'Abonnement', 'ver' => 'Geverifieerd', 'nul' => 'Score 0', 'off' => 'Verborgen', 'edit' => 'Aangepast'] as $k => $l): ?>
  <a class="chip<?= $f === $k ? ' on' : '' ?>" href="<?= e($link(['f' => $k, 'pg' => 0])) ?>"><?= e($l) ?></a>
<?php endforeach; ?>
</div>
<?php if ($L): ?>
<div class="tbl"><table class="stack"><thead><tr><th>Praktijk</th><th>Plaats</th><th>Score</th><th>Labels</th></tr></thead><tbody>
<?php foreach (array_slice($L, $page * $per, $per) as [$r, $o, $u]): $s = (float)$r[4] ?: (float)($o['google_cijfer'] ?? 0); ?>
  <tr><td><a class="nm" href="index.php?p=praktijk&amp;u=<?= e(rawurlencode($u)) ?>"><?= e($o['naam'] ?? $r[0]) ?></a><br><span class="meta"><?= e($o['adres'] ?? $r[9]) ?></span></td>
    <td><?= e($r[1]) ?></td>
    <td><span class="sc<?= $s ? '' : ' z' ?>"><?= $s ? e(str_replace('.', ',', (string)$s)) : '0' ?></span></td>
    <td><?= tags($r, $o, isset($ab[$u])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="pager"><span class="meta"><?= $page * $per + 1 ?> tot <?= min(count($L), $page * $per + $per) ?> van <?= number_format(count($L), 0, ',', '.') ?></span>
  <span class="bar"><?php if ($page > 0): ?><a class="btn o" href="<?= e($link(['pg' => $page - 1])) ?>">Vorige</a><?php endif; ?><?php if ($page < $pages - 1): ?><a class="btn o" href="<?= e($link(['pg' => $page + 1])) ?>">Volgende</a><?php endif; ?></span></div>
<?php else: ?><div class="card"><p>Geen praktijken gevonden. Probeer een andere zoekterm of filter.</p></div><?php endif;
page_end();
