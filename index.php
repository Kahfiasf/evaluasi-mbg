<?php
require __DIR__ . '/includes/helpers.php';

if ($sudahLogin = current_user()) {
    redirect(dashboard_path($sudahLogin['role']));
}

const MAKS_GAGAL_IP   = 5;    // percobaan gagal per IP dalam 10 menit
const MAKS_GAGAL_USER = 10;   // percobaan gagal per username dalam 10 menit
// Hash palsu: password_verify tetap dijalankan walau username tidak ada (waktu respons sama)
const DUMMY_HASH = '$2y$10$Cc2siT/PCwhOUie1C8Abzu3yzLR9J4iE3YrIS.LyGTVZ3iqA0FrZi';

$tabs     = ['siswa' => 'Siswa', 'guru' => 'Guru', 'admin' => 'Admin SPPG'];
$peran    = 'siswa';
$username = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $str      = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $peran    = isset($tabs[$str('role')]) ? $str('role') : 'siswa';
    $username = mb_substr(trim($str('username')), 0, 50);
    $password = $str('password');
    $ip       = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
    $pdo      = db();

    $st = $pdo->prepare(
        "SELECT COUNT(*) FILTER (WHERE ip = :ip) AS per_ip,
                COUNT(*) FILTER (WHERE username = :u) AS per_user
         FROM login_attempts WHERE waktu > NOW() - INTERVAL '10 minutes'"
    );
    $st->execute([':ip' => $ip, ':u' => $username]);
    $c = $st->fetch();

    if ((int)$c['per_ip'] >= MAKS_GAGAL_IP || (int)$c['per_user'] >= MAKS_GAGAL_USER) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash, role, nama, kelas FROM users WHERE username = :u AND aktif = TRUE');
        $st->execute([':u' => $username]);
        $row = $st->fetch();

        $cocok = password_verify($password, $row['password_hash'] ?? DUMMY_HASH);

        if ($row && $cocok && $row['role'] === $peran) {
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                    ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $row['id']]);
            }
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = :ip AND username = :u')
                ->execute([':ip' => $ip, ':u' => $username]);

            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['user'] = [
                'id'    => (int)$row['id'],
                'role'  => $row['role'],
                'nama'  => $row['nama'],
                'kelas' => $row['kelas'],
            ];
            redirect(dashboard_path($row['role']));
        }

        $pdo->prepare('INSERT INTO login_attempts (ip, username) VALUES (:ip, :u)')
            ->execute([':ip' => $ip, ':u' => $username]);
        $pdo->exec("DELETE FROM login_attempts WHERE waktu < NOW() - INTERVAL '1 day'");
        $error = 'Username atau password salah.';
    }
}

$logoFile = __DIR__ . '/assets/img/logo.png';
head('Masuk', 'page-login');
?>
<main class="app app-login">
    <section class="login-brand">
        <div class="login-logo">
            <?php if (is_file($logoFile)): ?>
                <img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="85" height="85">
            <?php else: ?>
                <!-- Placeholder: taruh logo asli di assets/img/logo.png -->
                <svg width="85" height="85" viewBox="0 0 88 88" aria-hidden="true">
                    <circle cx="44" cy="44" r="42" fill="#2a2342" stroke="#bba3f8" stroke-width="3"/>
                    <circle cx="44" cy="44" r="30" fill="none" stroke="#f5b94e" stroke-width="2"/>
                    <path fill="#f5b94e" d="M44 22l6.2 12.6 13.8 2-10 9.7 2.4 13.7L44 53.6l-12.4 6.4 2.4-13.7-10-9.7 13.8-2z"/>
                </svg>
            <?php endif; ?>
        </div>
        <h1 class="login-title">Evaluasi MBG</h1>
        <p class="login-sub">Masuk untuk menilai program Makan Bergizi Gratis</p>
    </section>

    <section class="login-panel">
        <div class="login-head">
            <h2>Masuk</h2>
            <p>Pilih peran lalu masuk dengan akun kamu.</p>
        </div>

        <form method="post" class="login-form" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="role-tabs" role="radiogroup" aria-label="Peran">
                <?php foreach ($tabs as $key => $label): ?>
                    <input type="radio" name="role" id="role_<?= $key ?>" value="<?= $key ?>" <?= $peran === $key ? 'checked' : '' ?>>
                    <label for="role_<?= $key ?>"><?= e($label) ?></label>
                <?php endforeach; ?>
            </div>

            <div class="field">
                <label class="sr-only" for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Username" value="<?= e($username) ?>"
                       maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="field">
                <label class="sr-only" for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Password"
                       autocomplete="current-password" required>
                <button type="button" class="field-toggle" id="togglePw">Lihat</button>
            </div>

            <p class="form-error" role="alert"><?= e($error) ?></p>
            <button type="submit" class="btn-primary">Masuk</button>
            <p class="login-help">Lupa password? Hubungi admin SPPG.</p>
        </form>
    </section>

    <p class="login-foot">SPPG · Program Makan Bergizi Gratis</p>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
