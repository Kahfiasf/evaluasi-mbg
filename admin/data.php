<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'hapus' && $id) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM answers WHERE evaluation_id = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM evaluations WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
            $_SESSION['pesan'] = 'Evaluasi dihapus.';
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $_SESSION['pesan'] = 'Gagal menghapus evaluasi.';
        }
    }
    redirect('admin/data.php?' . http_build_query(['f' => $_GET['f'] ?? 'semua', 'q' => $_GET['q'] ?? '']));
}

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

$filters = ['semua' => 'Semua', 'siswa' => 'Siswa', 'guru' => 'Guru', 'masukan' => 'Ada Masukan'];
$filter  = isset($filters[$_GET['f'] ?? '']) ? $_GET['f'] : 'semua';
$cari    = trim((string)($_GET['q'] ?? ''));

$where = ["u.role <> 'admin'"];
$param = [];
if ($filter === 'siswa' || $filter === 'guru') { $where[] = 'u.role = :r'; $param[':r'] = $filter; }
if ($filter === 'masukan') $where[] = "e.masukan IS NOT NULL AND e.masukan <> ''";
if ($cari !== '') {
    $where[] = "(u.nama ILIKE :q1 OR u.kelas ILIKE :q2)";
    $like = '%' . addcslashes($cari, '%_\\') . '%';
    $param[':q1'] = $like;
    $param[':q2'] = $like;
}
$st = $pdo->prepare(
    'SELECT e.id, u.nama, u.role, u.kelas, e.masukan, e.dibuat,
            (SELECT ROUND(AVG(a.nilai), 1) FROM answers a WHERE a.evaluation_id = e.id) AS skor,
            (SELECT STRING_AGG(q.teks || \': \' || a.jawaban, E\'\n\' ORDER BY q.urutan)
               FROM answers a JOIN questions q ON q.id = a.question_id
              WHERE a.evaluation_id = e.id AND a.jawaban IS NOT NULL) AS isian
     FROM evaluations e JOIN users u ON u.id = e.user_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY e.dibuat DESC LIMIT 100'
);
$st->execute($param);
$rows = $st->fetchAll();
$query = http_build_query(['f' => $filter, 'q' => $cari]);
$bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

head('Data Evaluasi', 'has-nav');
?>
<main class="app app-page">
    <?php page_header('Data Evaluasi', 'admin/dashboard.php', '<a class="btn-tambah" href="' . e(url('admin/data_form.php')) . '">+ Tambah</a>', true); ?>

    <?php if ($pesan): ?><p class="notice notice-ok flash" role="status"><?= e($pesan) ?></p><?php endif; ?>

    <div class="toolbar">
    <form method="get" role="search">
        <input type="hidden" name="f" value="<?= e($filter) ?>">
        <input type="search" class="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama atau kelas..." aria-label="Cari nama atau kelas">
    </form>

    <nav class="chips" aria-label="Filter">
        <?php foreach ($filters as $key => $label): ?>
            <a class="<?= $filter === $key ? 'is-active' : '' ?>" href="?<?= e(http_build_query(['f' => $key, 'q' => $cari])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    </div>

    <?php if (!$rows): ?>
        <p class="card empty">Tidak ada data evaluasi.</p>
    <?php endif; ?>
    <?php foreach ($rows as $r): $ts = strtotime($r['dibuat']); $guru = $r['role'] === 'guru'; ?>
        <article class="card">
            <div class="person">
                <div class="avatar <?= $guru ? 'is-guru' : '' ?>" aria-hidden="true"></div>
                <div class="person-text">
                    <h2><?= e($r['nama']) ?></h2>
                    <p><?= $guru ? 'Guru · Wali Kelas ' : 'Siswa · Kelas ' ?><?= e($r['kelas']) ?> · <?= date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('H:i', $ts) ?></p>
                </div>
                <span class="badge"><?= $guru ? 'Isian' : e($r['skor'] ?? '-') ?></span>
            </div>
            <?php if ((string)$r['masukan'] !== ''): ?>
                <p class="masukan">Masukan: <?= e($r['masukan']) ?></p>
            <?php else: ?>
                <p class="masukan is-kosong">Tidak ada masukan</p>
            <?php endif; ?>
            <?php if ($guru && $r['isian']): ?>
                <details><summary>Lihat jawaban</summary><p><?= nl2br(e($r['isian'])) ?></p></details>
            <?php endif; ?>
            <div class="actions">
                <a href="<?= e(url('admin/data_form.php?id=' . (int)$r['id'])) ?>">Ubah</a>
                <form method="post" action="?<?= e($query) ?>" data-confirm="Hapus evaluasi <?= e($r['nama']) ?>? Tindakan ini tidak bisa dibatalkan.">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button name="aksi" value="hapus" class="is-danger">Hapus</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>

    <?php $aktif = 'data'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
