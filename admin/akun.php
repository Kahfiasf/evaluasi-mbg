<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id   = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    if ($id) {
        if ($aksi === 'toggle') {
            $pdo->prepare("UPDATE users SET aktif = NOT aktif WHERE id = :id AND role <> 'admin'")
                ->execute([':id' => $id]);
            $_SESSION['pesan'] = 'Status akun diperbarui.';
        } elseif ($aksi === 'hapus') {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM answers WHERE evaluation_id IN (SELECT id FROM evaluations WHERE user_id = :id)')
                    ->execute([':id' => $id]);
                $pdo->prepare('DELETE FROM evaluations WHERE user_id = :id')->execute([':id' => $id]);
                $pdo->prepare("DELETE FROM users WHERE id = :id AND role <> 'admin'")->execute([':id' => $id]);
                $pdo->commit();
                $_SESSION['pesan'] = 'Akun dan evaluasinya dihapus.';
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $_SESSION['pesan'] = 'Gagal menghapus akun.';
            }
        }
    }
    if (is_modal()) modal_json(['ok' => true]);
    redirect('admin/akun.php?' . http_build_query(['f' => $_GET['f'] ?? 'semua', 'q' => $_GET['q'] ?? '']));
}

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

$filters = ['semua' => 'Semua', 'siswa' => 'Siswa', 'guru' => 'Guru'];
$filter  = isset($filters[$_GET['f'] ?? '']) ? $_GET['f'] : 'semua';
$cari    = trim((string)($_GET['q'] ?? ''));

$where = ["role <> 'admin'"];
$param = [];
if ($filter !== 'semua') { $where[] = 'role = :r'; $param[':r'] = $filter; }
if ($cari !== '') {
    $where[] = '(nama ILIKE :q1 OR username ILIKE :q2 OR kelas ILIKE :q3)';
    $like = '%' . addcslashes($cari, '%_\\') . '%';
    $param[':q1'] = $like;
    $param[':q2'] = $like;
    $param[':q3'] = $like;
}
$st = $pdo->prepare(
    'SELECT id, nama, username, role, kelas, aktif FROM users
     WHERE ' . implode(' AND ', $where) . ' ORDER BY role, nama LIMIT 200'
);
$st->execute($param);
$rows  = $st->fetchAll();
$query = http_build_query(['f' => $filter, 'q' => $cari]);

head('Kelola Akun', 'has-nav');
?>
<main class="app app-page">
    <?php page_header('Kelola Akun', 'admin/dashboard.php', '<a class="btn-tambah" href="' . e(url('admin/akun_form.php')) . '" data-dialog>+ Tambah</a>', true); ?>

    <?php if ($pesan): ?><p class="notice notice-ok flash" role="status"><?= e($pesan) ?></p><?php endif; ?>

    <div class="toolbar">
    <form method="get" role="search">
        <input type="hidden" name="f" value="<?= e($filter) ?>">
        <input type="search" class="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, username, atau kelas..." aria-label="Cari akun">
    </form>

    <nav class="chips" aria-label="Filter">
        <?php foreach ($filters as $key => $label): ?>
            <a class="<?= $filter === $key ? 'is-active' : '' ?>" href="?<?= e(http_build_query(['f' => $key, 'q' => $cari])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    </div>

    <?php if (!$rows): ?>
        <p class="card empty">Belum ada akun.</p>
    <?php endif; ?>
    <?php foreach ($rows as $r): $guru = $r['role'] === 'guru'; ?>
        <article class="card <?= $r['aktif'] ? '' : 'is-nonaktif' ?>">
            <div class="person">
                <div class="avatar <?= $guru ? 'is-guru' : '' ?>" aria-hidden="true"></div>
                <div class="person-text">
                    <h2><?= e($r['nama']) ?></h2>
                    <p>@<?= e($r['username']) ?> · <?= $guru ? 'Guru · Wali Kelas ' : 'Siswa · Kelas ' ?><?= e($r['kelas']) ?></p>
                </div>
                <span class="badge <?= $r['aktif'] ? 'is-ok' : 'is-off' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
            </div>
            <div class="actions">
                <a href="<?= e(url('admin/akun_form.php?id=' . (int)$r['id'])) ?>" data-dialog>Ubah</a>
                <form method="post" action="?<?= e($query) ?>"
                      data-confirm-title="<?= $r['aktif'] ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?' ?>"
                      data-confirm="<?= e($r['aktif']
                          ? $r['nama'] . ' (' . ($guru ? 'Guru' : 'Siswa') . ' ' . $r['kelas'] . ') tidak akan bisa login sampai akun diaktifkan kembali. Data evaluasi tetap tersimpan.'
                          : $r['nama'] . ' (' . ($guru ? 'Guru' : 'Siswa') . ' ' . $r['kelas'] . ') akan bisa login dan mengisi evaluasi kembali.') ?>"
                      data-confirm-ok="<?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>" data-confirm-tone="<?= $r['aktif'] ? 'danger' : 'ok' ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button name="aksi" value="toggle" class="<?= $r['aktif'] ? '' : 'is-ok' ?>"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
                <form method="post" action="?<?= e($query) ?>" data-confirm-title="Hapus Akun Permanen?" data-confirm-ok="Hapus" data-confirm-tone="danger"
                      data-confirm="<?= e($r['nama'] . ' (' . ($guru ? 'Guru' : 'Siswa') . ' ' . $r['kelas'] . ') akan dihapus permanen beserta riwayat evaluasinya. Tindakan ini tidak dapat dibatalkan.') ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button name="aksi" value="hapus" class="is-danger">Hapus</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>

    <?php $aktif = 'akun'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
