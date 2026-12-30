<?php
// Gedeelde functies voor de backoffice van alletandartsen.nl (PHP 8.1+).
declare(strict_types=1);

const ROOT = __DIR__ . '/..';                 // de map www
const DATA_DIR = ROOT . '/beheer-data';        // zorgscore.json en rapport.json van de wekelijkse update
const UPLOAD_DIR = ROOT . '/uploads';          // foto's van praktijken
const PUBLIC_JSON = ROOT . '/data.json';       // wat de publieke site laadt

function config(): array
{
    static $c = null;
    if ($c === null) {
        $file = getenv('ATB_CONFIG') ?: ROOT . '/../private/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuratie ontbreekt: zet private/config.php naast de map www.');
        }
        $c = require $file;
    }
    return $c;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $pdo = new PDO($c['dsn'], $c['db_user'] ?? null, $c['db_pass'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if (str_starts_with($c['dsn'], 'mysql:')) {
            $pdo->exec("SET NAMES utf8mb4");
        }
    }
    return $pdo;
}

function is_mysql(): bool
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setting(string $k, ?string $v = null): ?string
{
    if ($v !== null) {
        db()->prepare('DELETE FROM instellingen WHERE k = ?')->execute([$k]);
        db()->prepare('INSERT INTO instellingen (k, v) VALUES (?, ?)')->execute([$k, $v]);
        return $v;
    }
    try {
        $st = db()->prepare('SELECT v FROM instellingen WHERE k = ?');
        $st->execute([$k]);
    } catch (PDOException $e) {
        return null; // tabellen bestaan nog niet: eerst setup.php
    }
    $r = $st->fetchColumn();
    return $r === false ? null : (string)$r;
}

function logboek(string $wat): void
{
    db()->prepare('INSERT INTO logboek (ts, wat) VALUES (?, ?)')->execute([date('Y-m-d H:i:s'), mb_substr($wat, 0, 250)]);
}

// ---------- Sessie, inloggen, CSRF ----------

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('atb_beheer');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/beheer/',
        'secure' => !empty($_SERVER['HTTPS']) || (config()['force_secure_cookie'] ?? true),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    // Na 2 uur zonder activiteit opnieuw inloggen
    if (!empty($_SESSION['ok']) && time() - ($_SESSION['seen'] ?? 0) > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['seen'] = time();
}

function require_login(): void
{
    start_session();
    if (empty($_SESSION['ok'])) {
        header('Location: login.php');
        exit;
    }
}

function csrf(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}

function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ongeldig verzoek. Ga terug en probeer het opnieuw.');
    }
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function too_many_attempts(string $soort, int $max, int $seconds): bool
{
    $since = date('Y-m-d H:i:s', time() - $seconds);
    db()->prepare('DELETE FROM pogingen WHERE ts < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
    $st = db()->prepare('SELECT COUNT(*) FROM pogingen WHERE ip = ? AND soort = ? AND ts >= ?');
    $st->execute([client_ip(), $soort, $since]);
    return (int)$st->fetchColumn() >= $max;
}

function note_attempt(string $soort): void
{
    db()->prepare('INSERT INTO pogingen (ip, soort, ts) VALUES (?, ?, ?)')->execute([client_ip(), $soort, date('Y-m-d H:i:s')]);
}

// ---------- Tweestapsverificatie (TOTP, RFC 6238) ----------

function base32_encode(string $bin): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function base32_decode(string $s): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $c) {
        $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_code(string $secret, int $t): string
{
    $key = base32_decode($secret);
    $msg = pack('N*', 0, $t);
    $h = hash_hmac('sha1', $msg, $key, true);
    $o = ord($h[19]) & 0xf;
    $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_check(string $secret, string $code): bool
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) {
        return false;
    }
    $t = intdiv(time(), 30);
    foreach ([-1, 0, 1] as $d) {
        if (hash_equals(totp_code($secret, $t + $d), $code)) {
            // Dezelfde code niet twee keer accepteren
            $last = (int)(setting('totp_last') ?? 0);
            if ($t + $d <= $last) {
                return false;
            }
            setting('totp_last', (string)($t + $d));
            return true;
        }
    }
    return false;
}

// ---------- Praktijken ----------

// Rij in zorgscore.json:
// 0 naam, 1 plaats, 2 lat, 3 lon, 4 score, 5 aantal, 6 bron, 7 geverifieerd, 8 lieve tandarts,
// 9 adres, 10 website, 11 zorgscore-pad (plaats/naam/uuid), 12 per bron [[bron, cijfer, aantal]]
//    met een 1 als vierde waarde: Google-cijfer met de hand aangevuld, staat niet op Zorgscore
function zorgscore(): array
{
    static $d = null;
    if ($d === null) {
        $raw = @file_get_contents(DATA_DIR . '/zorgscore.json');
        $d = $raw ? json_decode($raw, true) : null;
        if (!is_array($d) || !isset($d['p'])) {
            $d = ['stamp' => '', 'p' => []];
        }
        // Links naar websites die door anderen zijn overgenomen (gokken, porno) tonen we niet. Per praktijk staat in
        // websites-weg.json de oude link; geeft Zorgscore later een andere link, dan komt die vanzelf terug.
        // Een website die je zelf in de backoffice invult, gaat altijd voor.
        $weg = json_decode((string)@file_get_contents(DATA_DIR . '/websites-weg.json'), true)['weg'] ?? [];
        foreach ($weg ? $d['p'] : [] as $i => $r) {
            $oud = $weg[uuid_of($r)]['site'] ?? null;
            if ($oud !== null && $oud === $r[10]) {
                $d['p'][$i][10] = '';
            }
        }
    }
    return $d;
}

function uuid_of(array $row): string
{
    $parts = explode('/', (string)$row[11]);
    return (string)end($parts);
}

// Kernwoorden die we van onze eigen sites hebben overgenomen (kernwoorden.json), per praktijk.
// Ze gelden zolang er in de backoffice niets anders is gekozen.
function kernwoorden_basis(): array
{
    static $k = null;
    if ($k === null) {
        $raw = @file_get_contents(DATA_DIR . '/kernwoorden.json');
        $k = $raw ? (json_decode($raw, true)['kw'] ?? []) : [];
    }
    return $k;
}

// De kernwoorden van een praktijk: jouw keuze in de backoffice gaat voor (ook als je alles uitvinkt).
function kernwoorden_van(string $u, ?array $o): array
{
    if ($o && $o['kernwoorden'] !== null && $o['kernwoorden'] !== '') {
        return json_decode($o['kernwoorden'], true) ?: [];
    }
    return kernwoorden_basis()[$u] ?? [];
}

// Basisprofielen van de Lieve Tandartsen (profielen.json): foto, voorstelling, telefoon en het adres
// van de eigen pagina. Wat in de backoffice is ingevuld gaat voor.
function profielen_basis(): array
{
    static $p = null;
    if ($p === null) {
        $raw = @file_get_contents(DATA_DIR . '/profielen.json');
        $p = $raw ? (json_decode($raw, true)['p'] ?? []) : [];
    }
    return $p;
}

// Eén profielveld: de backoffice gaat voor. Leeg ('') in de backoffice betekent: bewust weggehaald.
function profiel_veld(string $u, ?array $o, string $kolom): ?string
{
    if ($o && $o[$kolom] !== null) {
        return $o[$kolom] === '' ? null : $o[$kolom];
    }
    $k = ['foto' => 'foto', 'omschrijving' => 'oms', 'telefoon' => 'tel'][$kolom];
    return profielen_basis()[$u][$k] ?? null;
}

// Het profiel zoals de zoekpagina het toont (Lieve Tandartsen en praktijken met abonnement)
function profiel_van(string $u, ?array $o, array $kw, bool $lief): ?array
{
    $b = profielen_basis()[$u] ?? [];
    $foto = profiel_veld($u, $o, 'foto');
    $oms = profiel_veld($u, $o, 'omschrijving');
    // Zonder voorstelling is er geen eigen pagina, behalve bij een vaste pagina of een dubbele vermelding
    $pagina = $lief && isset($b['slug']) && ($oms !== null || !empty($b['vast']) || !empty($b['dubbel']));
    $prof = array_filter([
        'foto' => $foto,
        'logo' => $foto !== null && $foto === ($b['foto'] ?? null) && !empty($b['logo']) ? 1 : null,
        'oms' => $oms,
        'kw' => $kw ?: null,
        'med' => ($o['medewerkers'] ?? '') ?: null,
        'tel' => profiel_veld($u, $o, 'telefoon'),
        'nieuw' => (int)($o['nieuw'] ?? 0) === 1 ? 1 : null,
        'pag' => $pagina ? '/tandarts/' . $b['slug'] . '/' : null,
    ], fn($v) => $v !== null);
    return $prof ?: null;
}

// Herkenningsteken van de bronbestanden; verandert het, dan wordt data.json opnieuw opgebouwd.
// Verhoog v als rebuild_public_json andere gegevens gaat schrijven.
function bron_versie(): string
{
    return 'v4-' . @filemtime(DATA_DIR . '/zorgscore.json') . '-' . @filemtime(DATA_DIR . '/kernwoorden.json') . '-' . @filemtime(DATA_DIR . '/profielen.json') . '-' . @filemtime(DATA_DIR . '/websites-weg.json');
}

// Voor data.php zolang de backoffice nog niet is ingesteld: Zorgscore met de overgenomen kernwoorden en basisprofielen.
function publiek_zonder_backoffice(): array
{
    $z = zorgscore();
    foreach ($z['p'] as &$r) {
        $u = uuid_of($r);
        $kw = kernwoorden_basis()[$u] ?? [];
        $r[13] = (int)$r[8] === 1 ? profiel_van($u, null, $kw, true) : null;
        $r[14] = 0;
        $r[15] = $kw;
    }
    return $z;
}

function overrides(): array
{
    $out = [];
    foreach (db()->query('SELECT * FROM praktijk_aanpassingen') as $r) {
        $out[$r['uuid']] = $r;
    }
    return $out;
}

function abonnementen_actief(): array
{
    $st = db()->prepare('SELECT * FROM abonnementen WHERE eind >= ? ORDER BY eind');
    $st->execute([date('Y-m-d')]);
    $out = [];
    foreach ($st as $r) {
        $out[$r['uuid']] = $r;
    }
    return $out;
}

const OVERRIDE_FIELDS = ['naam', 'adres', 'website', 'telefoon', 'email', 'lief', 'verborgen', 'nieuw', 'omschrijving', 'kernwoorden', 'medewerkers', 'foto', 'google_cijfer', 'google_aantal'];

const KERNWOORDEN = [
    'Angst' => ['Angstbehandeling', 'Narcosebehandeling', 'Lachgasbehandeling'],
    'Behandelingen' => ['Orthodontie', 'Onzichtbare beugels', 'Implantaten', 'Snurken en apneu'],
    'Praktijk' => ['Nieuwe patiënten welkom', 'Kindertandarts', 'Avond- of weekendopening'],
];

// Maakt www/data.json: gegevens van Zorgscore met jouw aanpassingen erover.
function rebuild_public_json(): int
{
    $z = zorgscore();
    $ov = overrides();
    $ab = abonnementen_actief();
    $rows = [];
    foreach ($z['p'] as $r) {
        $u = uuid_of($r);
        $o = $ov[$u] ?? null;
        if ($o) {
            if ((int)$o['verborgen'] === 1) {
                continue;
            }
            if ($o['naam'] !== null && $o['naam'] !== '') $r[0] = $o['naam'];
            if ($o['adres'] !== null && $o['adres'] !== '') $r[9] = $o['adres'];
            if ($o['website'] !== null && $o['website'] !== '') $r[10] = $o['website'];
            if ($o['lief'] !== null) $r[8] = (int)$o['lief'] ? 1 : 0;
            // Eigen Google-cijfer alleen zolang Zorgscore zelf niets heeft
            if ($o['google_cijfer'] !== null && (float)$r[4] == 0.0) {
                $g = round((float)$o['google_cijfer'], 1);
                $n = (int)($o['google_aantal'] ?? 0);
                $r[4] = $g; $r[5] = $n; $r[6] = 'Google'; $r[12] = [['Google', $g, $n, 1]];
            }
        }
        $kw = kernwoorden_van($u, $o);
        // 13: profiel, alleen voor Lieve Tandartsen en praktijken met abonnement
        $r[13] = (int)$r[8] === 1 || isset($ab[$u]) ? profiel_van($u, $o, $kw, (int)$r[8] === 1) : null;
        $r[14] = isset($ab[$u]) ? 1 : 0;   // uitgelicht
        // 15: kernwoorden om op te filteren
        if ($o && (int)$o['nieuw'] === 1 && !in_array('Nieuwe patiënten welkom', $kw, true)) {
            $kw[] = 'Nieuwe patiënten welkom';
        }
        $r[15] = $kw;
        $rows[] = $r;
    }
    $out = ['stamp' => $z['stamp'], 'p' => $rows];
    $tmp = PUBLIC_JSON . '.tmp';
    file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename($tmp, PUBLIC_JSON);
    setting('rebuilt_at', date('Y-m-d H:i:s'));
    setting('rebuilt_from', bron_versie());
    return count($rows);
}

// Na een nieuwe wekelijkse update opnieuw opbouwen
function rebuild_if_stale(): void
{
    if (!is_file(PUBLIC_JSON) || setting('rebuilt_from') !== bron_versie()) {
        rebuild_public_json();
    }
}

function nl_date(?string $d): string
{
    if (!$d) return '';
    $m = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    [$y, $mo, $da] = array_map('intval', explode('-', substr($d, 0, 10)));
    return $da . ' ' . $m[$mo - 1] . ' ' . $y;
}
