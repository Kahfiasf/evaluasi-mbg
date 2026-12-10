<?php
require_once __DIR__ . '/../config.php';

require_once __DIR__ . '/session.php';

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL aset + versi isi file, supaya browser memuat ulang CSS/JS setelah deploy (cache aset 1 tahun). */
function asset(string $path): string
{
    $f = __DIR__ . '/../' . ltrim($path, '/');
    return url($path) . (is_file($f) ? '?v=' . substr(md5_file($f), 0, 10) : '');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $t = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(400);
        exit('Sesi tidak valid. Muat ulang halaman.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Permintaan dari dialog (app.js menambah ?modal=1). */
function is_modal(): bool
{
    return ($_GET['modal'] ?? '') === '1';
}

/** Tanda X-Modal dibaca app.js; tanpa tanda ini ia mengira sesi habis lalu membuka halaman penuh. */
function modal_header(string $type = 'text/html; charset=UTF-8'): void
{
    header('X-Modal: 1');
    header('Content-Type: ' . $type);
    header('Cache-Control: no-store');
}

function modal_json(array $data, int $status = 200): never
{
    http_response_code($status);
    modal_header('application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Judul dialog + tombol tutup (potongan HTML, tanpa kerangka halaman). */
function modal_head(string $judul): void
{ ?>
    <div class="dlg-head">
        <h2 id="dlgTitle"><?= e($judul) ?></h2>
        <a class="back" href="<?= e(url('admin/akun.php')) ?>" data-dialog-close aria-label="Tutup">&#10005;</a>
    </div>
<?php }

function dashboard_path(string $role): string
{
    return match ($role) {
        'siswa' => 'siswa/dashboard.php',
        'guru'  => 'guru/dashboard.php',
        default => 'admin/dashboard.php',
    };
}

function require_role(string $role): array
{
    $u = current_user();
    if (!$u) redirect('index.php');
    // akun yang dinonaktifkan langsung dikeluarkan
    $st = db()->prepare('SELECT 1 FROM users WHERE id = :id AND aktif = TRUE');
    $st->execute([':id' => $u['id']]);
    if (!$st->fetchColumn()) {
        unset($_SESSION['user']);
        redirect('index.php');
    }
    if ($u['role'] !== $role) redirect(dashboard_path($u['role']));
    return $u;
}

function tgl_indo(?int $ts = null): string
{
    $ts ??= time();
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $hari[(int)date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function salam(): string
{
    $h = (int)date('G');
    if ($h < 11) return 'Pagi';
    if ($h < 15) return 'Siang';
    if ($h < 18) return 'Sore';
    return 'Malam';
}

/** Ikon foto profil (siluet orang). Dipakai di avatar kartu dan pintasan "Akun". */
function icon_user(string $class = 'ico-user'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 32 32" aria-hidden="true" focusable="false">'
        . '<path d="M3 31c0-7.2 5.6-11.5 13-11.5S29 23.8 29 31z"/>'
        . '<circle cx="16" cy="10" r="7"/></svg>';
}

/** Avatar bulat berisi ikon foto profil. */
function avatar(bool $guru = false): string
{
    return '<div class="avatar' . ($guru ? ' is-guru' : '') . '" aria-hidden="true">' . icon_user('ico-avatar') . '</div>';
}

/** Header atas: logo MBG + judul + tombol Keluar (logout). */
function topbar(string $title, string $sub, string $class = ''): void
{ ?>
    <header class="topbar<?= $class !== '' ? ' ' . e($class) : '' ?>">
        <img class="topbar-logo" src="<?= e(url('assets/img/logo.png')) ?>" alt="Logo MBG" width="44" height="44">
        <div class="topbar-text">
            <div class="topbar-title"><?= e($title) ?></div>
            <div class="topbar-sub"><?= e($sub) ?></div>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="btn-keluar">Keluar</button>
        </form>
    </header>
<?php }

function head(string $title, string $bodyClass = ''): void
{ ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#16141F">
    <title><?= e($title) ?> · Evaluasi MBG</title>
        <link rel="icon" type="image/png" href="<?= e(asset('assets/img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?php }

/** Judul halaman admin dengan tombol kembali. */
function page_header(string $judul, string $back = 'admin/dashboard.php', string $aksi = '', bool $topbarDesktop = false): void
{
    // Di layar lebar (desain "-D") halaman admin memakai header penuh + menu di atas
    if ($topbarDesktop) {
        $u = current_user();
        topbar('Halo, ' . ($u['nama'] ?? 'Admin'), 'Dashboard Evaluasi MBG', 'topbar-page');
    }
?>
    <header class="page-header">
        <a class="back" href="<?= e(url($back)) ?>" aria-label="Kembali">&#8249;</a>
        <h1><?= e($judul) ?></h1>
        <?= $aksi !== '' ? $aksi : '<span class="back-spacer"></span>' ?>
    </header>
<?php }

/** Pertanyaan yang berlaku pada tanggal tertentu: set terbaru yang tanggalnya <= $tanggal. */
function pertanyaan_berlaku(string $role, string $tanggal): array
{
    $st = db()->prepare(
        'SELECT id, teks, tipe, label, berlaku FROM questions
         WHERE role = :r1 AND aktif = TRUE AND berlaku = (
             SELECT MAX(berlaku) FROM questions WHERE role = :r2 AND aktif = TRUE AND berlaku <= :t
         ) ORDER BY urutan, id'
    );
    $st->execute([':r1' => $role, ':r2' => $role, ':t' => $tanggal]);
    return $st->fetchAll();
}

/** Ambil tanggal YYYY-MM-DD yang valid, selain itu pakai $default. */
function tanggal_valid($v, string $default): string
{
    $v = is_string($v) ? $v : '';
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : $default;
}
