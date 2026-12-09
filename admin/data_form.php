<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo   = db();
$today = date('Y-m-d');

$id    = (int)($_GET['id'] ?? 0);
$error = '';
$ev    = null;
$users = [];
$u     = null;
$soal  = [];

if ($id) {
    // ---- UBAH: evaluasi yang sudah ada ----
    $st = $pdo->prepare(
        "SELECT e.id, e.user_id, e.tanggal, e.masukan, u.nama, u.role, u.kelas
         FROM evaluations e JOIN users u ON u.id = e.user_id
         WHERE e.id = :id AND u.role <> 'admin'"
    );
    $st->execute([':id' => $id]);
    $ev = $st->fetch();
    if (!$ev) redirect('admin/data.php');
    $u       = $ev;
    $tanggal = $ev['tanggal'];
    $st = $pdo->prepare(
        'SELECT q.id, q.teks, q.tipe, a.nilai, a.jawaban
         FROM answers a JOIN questions q ON q.id = a.question_id
         WHERE a.evaluation_id = :e ORDER BY q.urutan, q.id'
    );
    $st->execute([':e' => $id]);
    $soal = $st->fetchAll();
} else {
    // ---- TAMBAH: pilih pengguna + tanggal dulu, lalu isi jawaban ----
    $users = $pdo->query(
        "SELECT id, nama, role, kelas FROM users WHERE role <> 'admin' AND aktif = TRUE ORDER BY role, nama"
    )->fetchAll();
    $tanggal = tanggal_valid($_GET['tanggal'] ?? null, $today);
    if ($tanggal > $today) $tanggal = $today;
    $uid = (int)($_GET['user'] ?? 0);
    foreach ($users as $x) if ((int)$x['id'] === $uid) $u = $x;
    if ($u) {
        foreach (pertanyaan_berlaku($u['role'], $tanggal) as $q) {
            $soal[] = $q + ['nilai' => null, 'jawaban' => null];
        }
    }
}

$masukan = $ev['masukan'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u) {
    csrf_check();
    $input   = (array)($_POST['q'] ?? []);
    $masukan = trim((string)($_POST['masukan'] ?? ''));
    $rows    = [];

    foreach ($soal as $i => $q) {
        $v = $input[$q['id']] ?? null;
        if ($q['tipe'] === 'rating') {
            $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            if ($n === false) { $error = 'Semua nilai harus diisi 1-5.'; break; }
            $rows[] = [$q['id'], $n, null];
            $soal[$i]['nilai'] = $n;
        } else {
            $t = trim((string)$v);
            if ($t === '' || mb_strlen($t) > 500) { $error = 'Jawaban teks wajib diisi (maks. 500 huruf).'; break; }
            $rows[] = [$q['id'], null, $t];
            $soal[$i]['jawaban'] = $t;
        }
    }
    if (!$soal) $error = 'Tidak ada pertanyaan untuk tanggal ini.';
    if (!$error && mb_strlen($masukan) > 1000) $error = 'Masukan maksimal 1000 karakter.';

    if (!$error && !$id) {
        $st = $pdo->prepare('SELECT 1 FROM evaluations WHERE user_id = :u AND tanggal = :t');
        $st->execute([':u' => $u['id'], ':t' => $tanggal]);
        if ($st->fetchColumn()) $error = 'Pengguna ini sudah punya evaluasi pada tanggal tersebut. Ubah data yang ada.';
    }

    if (!$error) {
        $m = $masukan !== '' ? $masukan : null;
        $pdo->beginTransaction();
        try {
            if ($id) {
                $pdo->prepare('UPDATE evaluations SET masukan = :m WHERE id = :id')->execute([':m' => $m, ':id' => $id]);
                $upd = $pdo->prepare('UPDATE answers SET nilai = ?, jawaban = ? WHERE evaluation_id = ? AND question_id = ?');
                foreach ($rows as [$qid, $nilai, $jawab]) $upd->execute([$nilai, $jawab, $id, $qid]);
            } else {
                $ins = $pdo->prepare('INSERT INTO evaluations (user_id, tanggal, masukan) VALUES (:u, :t, :m) RETURNING id');
                $ins->execute([':u' => $u['id'], ':t' => $tanggal, ':m' => $m]);
                $evId = $ins->fetchColumn();
                $a = $pdo->prepare('INSERT INTO answers (evaluation_id, question_id, nilai, jawaban) VALUES (?, ?, ?, ?)');
                foreach ($rows as [$qid, $nilai, $jawab]) $a->execute([$evId, $qid, $nilai, $jawab]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $error = 'Gagal menyimpan data. Coba lagi.';
        }
        if (!$error) {
            $_SESSION['pesan'] = 'Evaluasi ' . $u['nama'] . ' disimpan.';
            redirect('admin/data.php');
        }
    }
}

$judul = $id ? 'Ubah Evaluasi' : 'Tambah Evaluasi';
head($judul, 'has-nav');
?>
<main class="app">
    <?php page_header($judul, 'admin/data.php'); ?>

    <?php if ($id): ?>
        <section class="card">
            <h2><?= e($u['nama']) ?></h2>
            <p class="muted"><?= $u['role'] === 'guru' ? 'Guru · Wali Kelas ' : 'Siswa · Kelas ' ?><?= e($u['kelas']) ?> · <?= e(tgl_indo(strtotime($tanggal))) ?></p>
        </section>
    <?php else: ?>
        <form method="get" class="stack">
            <label>Pengguna
                <select class="input" name="user" data-autosubmit-select required>
                    <option value="">-- Pilih pengguna --</option>
                    <?php foreach ($users as $x): ?>
                        <option value="<?= (int)$x['id'] ?>" <?= $u && (int)$u['id'] === (int)$x['id'] ? 'selected' : '' ?>>
                            <?= e($x['nama']) ?> (<?= $x['role'] === 'guru' ? 'Guru' : 'Siswa' ?> <?= e($x['kelas']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Tanggal
                <input class="input" type="date" name="tanggal" max="<?= $today ?>" value="<?= e($tanggal) ?>" data-autosubmit>
            </label>
        </form>
    <?php endif; ?>

    <?php if ($u): ?>
        <form method="post" class="stack" autocomplete="off"
              action="?<?= e($id ? http_build_query(['id' => $id]) : http_build_query(['user' => $u['id'], 'tanggal' => $tanggal])) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <?php foreach ($soal as $q): ?>
                <label><?= e($q['teks']) ?>
                    <?php if ($q['tipe'] === 'rating'): ?>
                        <select class="input" name="q[<?= (int)$q['id'] ?>]" required>
                            <option value="">-- Nilai 1-5 --</option>
                            <?php for ($n = 1; $n <= 5; $n++): ?>
                                <option value="<?= $n ?>" <?= (int)($q['nilai'] ?? 0) === $n ? 'selected' : '' ?>><?= $n ?></option>
                            <?php endfor; ?>
                        </select>
                    <?php else: ?>
                        <textarea class="input" name="q[<?= (int)$q['id'] ?>]" rows="2" maxlength="500" required><?= e($q['jawaban'] ?? '') ?></textarea>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>

            <label>Masukan (opsional)
                <textarea class="input" name="masukan" rows="3" maxlength="1000"><?= e($masukan) ?></textarea>
            </label>

            <p class="form-error" role="alert"><?= e($error) ?></p>
            <button type="submit" class="btn-primary">Simpan Evaluasi</button>
        </form>
    <?php endif; ?>

    <?php $aktif = 'data'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
