<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo = db();

$id   = (int)($_GET['id'] ?? 0);
$data = ['nama' => '', 'username' => '', 'role' => 'siswa', 'kelas' => '', 'aktif' => true];
if ($id) {
    $st = $pdo->prepare("SELECT nama, username, role, kelas, aktif FROM users WHERE id = :id AND role <> 'admin'");
    $st->execute([':id' => $id]);
    $data = $st->fetch() ?: null;
    if (!$data) {
        if (is_modal()) modal_json(['ok' => false, 'error' => 'Akun tidak ditemukan.'], 404);
        redirect('admin/akun.php');
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['nama']     = trim((string)($_POST['nama'] ?? ''));
    $data['username'] = trim((string)($_POST['username'] ?? ''));
    $data['kelas']    = trim((string)($_POST['kelas'] ?? ''));
    if (!$id) $data['role'] = ($_POST['role'] ?? '') === 'guru' ? 'guru' : 'siswa';
    $data['aktif']    = isset($_POST['aktif']);
    $password = (string)($_POST['password'] ?? '');

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) $error = 'Nama wajib diisi (maks. 100 huruf).';
    elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $data['username'])) $error = 'Username 3-50 karakter: huruf, angka, titik, - atau _.';
    elseif ($data['kelas'] === '' || mb_strlen($data['kelas']) > 10) $error = 'Kelas wajib diisi (maks. 10 karakter).';
    elseif ((!$id || $password !== '') && strlen($password) < 8) $error = 'Password minimal 8 karakter.';

    if (!$error) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE username = :u AND id <> :id');
        $st->execute([':u' => $data['username'], ':id' => $id]);
        if ($st->fetchColumn()) $error = 'Username sudah dipakai.';
    }

    if (!$error) {
        $param = [':n' => $data['nama'], ':u' => $data['username'], ':k' => $data['kelas'], ':a' => $data['aktif'] ? 'true' : 'false'];
        if ($id) {
            // password baru bersifat opsional: kosong = tidak diubah
            $setPw = $password !== '' ? ', password_hash = :p' : '';
            if ($setPw) $param[':p'] = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET nama = :n, username = :u, kelas = :k, aktif = :a$setPw WHERE id = :id AND role <> 'admin'")
                ->execute($param + [':id' => $id]);
        } else {
            $pdo->prepare('INSERT INTO users (nama, username, kelas, aktif, role, password_hash) VALUES (:n, :u, :k, :a, :r, :p)')
                ->execute($param + [':r' => $data['role'], ':p' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        $_SESSION['pesan'] = 'Akun ' . $data['username'] . ' disimpan.';
        if (is_modal()) modal_json(['ok' => true]);
        redirect('admin/akun.php');
    }
    if (is_modal()) http_response_code(422);
}

$judul  = $id ? 'Ubah Akun' : 'Tambah Akun';
// alamat mutlak: form ini juga dikirim dari halaman daftar akun (mode dialog)
$action = url('admin/akun_form.php') . '?' . http_build_query(array_filter(['id' => $id ?: null, 'modal' => is_modal() ? 1 : null]));

function akun_form(int $id, array $data, string $error, string $action): void
{
    $judulSimpan = $id ? 'Simpan Perubahan?' : 'Simpan Akun?';
    $pesanSimpan = $id
        ? 'Perubahan data akun {nama} ({peran} {kelas}) akan disimpan dan langsung berlaku.'
        : '{nama} ({peran} {kelas}) akan ditambahkan dan bisa langsung login ke aplikasi.';
    $kelasList = ['7A', '7B', '7C', '8A', '8B', '8C', '9A', '9B', '9C'];
?>
    <form method="post" action="<?= e($action) ?>" class="stack" autocomplete="off"
          data-save-title="<?= e($judulSimpan) ?>" data-save-message="<?= e($pesanSimpan) ?>" data-save-ok="Simpan"
          data-role="<?= e($data['role']) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($id): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>

        <?php if (!$id): ?>
            <div class="segmented seg-role" role="radiogroup" aria-label="Peran">
                <label><input type="radio" name="role" value="siswa" <?= $data['role'] === 'siswa' ? 'checked' : '' ?>><span>Siswa</span></label>
                <label><input type="radio" name="role" value="guru" <?= $data['role'] === 'guru' ? 'checked' : '' ?>><span>Guru</span></label>
            </div>
        <?php endif; ?>

        <label>Nama Lengkap <input class="input" name="nama" maxlength="100" required placeholder="Masukkan nama lengkap" value="<?= e($data['nama']) ?>"></label>
        <label>Username <input class="input" name="username" maxlength="50" required autocapitalize="none" placeholder="Contoh: andi.8a" value="<?= e($data['username']) ?>"></label>
        <div class="fld">
            <label for="fKelas">Kelas</label>
            <div class="fld-wrap">
                <input class="input" id="fKelas" name="kelas" maxlength="10" required placeholder="Pilih kelas (mis. 8A)" value="<?= e($data['kelas']) ?>">
                <button type="button" class="fld-btn" data-kelas-pick data-kelas="<?= e(implode(',', $kelasList)) ?>">Pilih</button>
            </div>
        </div>
        <div class="fld">
            <label for="fPw"><?= $id ? 'Password Baru (opsional)' : 'Password Awal' ?></label>
            <div class="fld-wrap">
                <input class="input" id="fPw" type="password" name="password" minlength="8" <?= $id ? '' : 'required' ?> autocomplete="new-password"
                       placeholder="<?= $id ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>">
                <button type="button" class="fld-btn" data-toggle-pw>Lihat</button>
            </div>
            <p class="fld-hint">Password disimpan dalam bentuk hash.</p>
        </div>

        <label class="switch-row">
            <span>Akun Aktif</span>
            <input type="checkbox" role="switch" name="aktif" value="1" <?= $data['aktif'] ? 'checked' : '' ?>>
            <i class="switch" aria-hidden="true"></i>
        </label>

        <p class="form-error" role="alert"><?= e($error) ?></p>
        <button type="submit" class="btn-primary"><?= $id ? 'Simpan Perubahan' : 'Simpan Akun' ?></button>
        <?php if ($id): ?>
            <button type="submit" class="btn-hapus" formnovalidate formaction="<?= e(url('admin/akun.php') . (is_modal() ? '?modal=1' : '')) ?>" name="aksi" value="hapus"
                    data-confirm-title="Hapus Akun Permanen?" data-confirm-ok="Hapus" data-confirm-tone="danger"
                    data-confirm="<?= e($data['nama'] . ' (' . ($data['role'] === 'guru' ? 'Guru' : 'Siswa') . ' ' . $data['kelas'] . ') akan dihapus permanen beserta riwayat evaluasinya. Tindakan ini tidak dapat dibatalkan.') ?>">Hapus Akun</button>
        <?php endif; ?>
        <a class="btn-batal<?= $id ? ' is-plain' : '' ?>" href="<?= e(url('admin/akun.php')) ?>" data-dialog-close>Batal</a>
    </form>
<?php }

// Mode dialog: hanya potongan HTML (judul + form), tanpa kerangka halaman
if (is_modal()) {
    modal_header();
    modal_head($judul);
    akun_form($id, $data, $error, $action);
    exit;
}

head($judul, 'has-nav');
?>
<main class="app">
    <?php page_header($judul, 'admin/akun.php'); ?>
    <?php akun_form($id, $data, $error, $action); ?>

    <?php $aktif = 'akun'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
