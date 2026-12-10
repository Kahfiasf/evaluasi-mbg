<?php
require __DIR__ . '/../includes/helpers.php';
$user  = require_role('admin');
$pdo   = db();
$today = date('Y-m-d');

// Satu query untuk semua angka ringkasan (hemat bolak-balik ke database)
$st = $pdo->prepare(
    "SELECT
       (SELECT COUNT(*) FROM evaluations e JOIN users u ON u.id = e.user_id
         WHERE e.tanggal = :t1 AND u.role = 'siswa') AS n_siswa,
       (SELECT COUNT(*) FROM evaluations e JOIN users u ON u.id = e.user_id
         WHERE e.tanggal = :t2 AND u.role = 'guru')  AS n_guru,
       (SELECT COUNT(*) FROM users WHERE role <> 'admin' AND aktif = TRUE) AS akun,
       (SELECT ROUND(AVG(a.nilai)::numeric, 1) FROM answers a JOIN evaluations e ON e.id = a.evaluation_id
         WHERE e.tanggal = :t3 AND a.nilai IS NOT NULL) AS skor,
       (SELECT COUNT(*) FROM evaluations WHERE tanggal = :t4 AND masukan IS NOT NULL AND masukan <> '') AS masukan_baru"
);
$st->execute([':t1' => $today, ':t2' => $today, ':t3' => $today, ':t4' => $today]);
$r = $st->fetch();
$per         = ['siswa' => (int)$r['n_siswa'], 'guru' => (int)$r['n_guru']];
$masuk       = $per['siswa'] + $per['guru'];
$akun        = (int)$r['akun'];
$persen      = $akun > 0 ? min(100, round($masuk / $akun * 100)) : 0;
$skor        = $r['skor'];
$masukanBaru = (int)$r['masukan_baru'];

$terbaru = $pdo->query(
    "SELECT u.nama, u.role, u.kelas, e.masukan FROM evaluations e JOIN users u ON u.id = e.user_id
     WHERE e.masukan IS NOT NULL AND e.masukan <> '' ORDER BY e.dibuat DESC LIMIT 5"
)->fetchAll();

$aktif = 'home';
head('Dashboard Admin', 'has-nav');
?>
<main class="app app-admin">
    <?php topbar('Halo, ' . $user['nama'], 'Dashboard Evaluasi MBG'); ?>

    <section class="hero" aria-label="Evaluasi masuk hari ini">
        <p class="hero-label">Evaluasi masuk hari ini</p>
        <p class="hero-number"><?= $masuk ?></p>
        <p class="hero-meta">Siswa <?= $per['siswa'] ?> · Guru <?= $per['guru'] ?></p>
        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persen ?>">
            <span style="width: <?= $persen ?>%"></span>
        </div>
    </section>

    <section class="stats" aria-label="Ringkasan">
        <div class="stat"><span class="stat-label">Skor Siswa</span><span class="stat-value"><?= $skor !== null && $skor !== false ? e((string)$skor) : '-' ?></span></div>
        <div class="stat"><span class="stat-label">Jawaban Guru</span><span class="stat-value"><?= $per['guru'] ?></span></div>
        <div class="stat"><span class="stat-label">Masukan Baru</span><span class="stat-value is-warn"><?= $masukanBaru ?></span></div>
        <div class="stat"><span class="stat-label">Akun Aktif</span><span class="stat-value"><?= $akun ?></span></div>
    </section>

    <nav class="quick" aria-label="Pintasan">
        <a href="<?= e(url('admin/data.php')) ?>"><span class="quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24" class="ico-data"><rect x="3" y="3" width="18" height="18" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="M7 8.5h10M7 12h10M7 15.5h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span><span>Data</span></a>
        <a href="<?= e(url('admin/hasil.php')) ?>"><span class="quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24" class="ico-hasil"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Hasil</span></a>
        <a href="<?= e(url('admin/akun.php')) ?>"><span class="quick-icon" aria-hidden="true"><?= icon_user('ico-user') ?></span><span>Akun</span></a>
        <a href="<?= e(url('admin/soal.php')) ?>"><span class="quick-icon quick-q" aria-hidden="true">?</span><span>Soal</span></a>
    </nav>

    <div class="section-head">
        <h2 class="section-title">Masukan &amp; Permasalahan Terbaru</h2>
        <a class="section-link" href="<?= e(url('admin/data.php')) ?>">Lihat semua &#8250;</a>
    </div>
    <section class="card feed">
        <?php if (!$terbaru): ?>
            <p class="empty">Belum ada masukan yang masuk.</p>
        <?php endif; ?>
        <?php foreach ($terbaru as $m): ?>
            <article>
                <h3><?= e($m['nama']) ?> (<?= $m['role'] === 'siswa' ? 'Siswa ' . e($m['kelas']) : 'Guru' ?>)</h3>
                <p><?= e($m['masukan']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>

    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
</body>
</html>
