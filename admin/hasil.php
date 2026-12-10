<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo = db();

$role    = ($_GET['role'] ?? '') === 'guru' ? 'guru' : 'siswa';
$tanggal = tanggal_valid($_GET['tanggal'] ?? null, date('Y-m-d'));
$param   = [':r' => $role, ':t' => $tanggal];

// Unduh rekap (CSV, bisa dibuka di Excel)
if (isset($_GET['unduh'])) {
    $st = $pdo->prepare(
        'SELECT e.tanggal, u.nama, u.kelas, q.teks, a.nilai, a.jawaban, e.masukan
         FROM evaluations e JOIN users u ON u.id = e.user_id
         JOIN answers a ON a.evaluation_id = e.id JOIN questions q ON q.id = a.question_id
         WHERE u.role = :r AND e.tanggal = :t ORDER BY u.kelas, u.nama, q.urutan'
    );
    $st->execute($param);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rekap-' . $role . '-' . $tanggal . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    // teks yang diawali = + - @ diberi kutip supaya tidak dijalankan Excel sebagai rumus
    $aman = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    fputcsv($out, ['Tanggal', 'Nama', 'Kelas', 'Pertanyaan', 'Nilai', 'Jawaban', 'Masukan'], ';', '"', '');
    foreach ($st->fetchAll(PDO::FETCH_NUM) as $row) fputcsv($out, array_map($aman, $row), ';', '"', '');
    exit;
}

$st = $pdo->prepare(
    "SELECT COUNT(*) AS responden, COUNT(NULLIF(e.masukan, '')) AS masukan
     FROM evaluations e JOIN users u ON u.id = e.user_id WHERE u.role = :r AND e.tanggal = :t"
);
$st->execute($param);
$total = $st->fetch();

$st = $pdo->prepare(
    'SELECT q.id, q.teks, q.label, ROUND(AVG(a.nilai), 1) AS rata, COUNT(*) AS n
     FROM answers a JOIN evaluations e ON e.id = a.evaluation_id
     JOIN users u ON u.id = e.user_id JOIN questions q ON q.id = a.question_id
     WHERE u.role = :r AND e.tanggal = :t GROUP BY q.id ORDER BY q.urutan, q.id'
);
$st->execute($param);
$per = $st->fetchAll();

$st = $pdo->prepare(
    'SELECT AVG(a.nilai) FROM answers a JOIN evaluations e ON e.id = a.evaluation_id
     JOIN users u ON u.id = e.user_id WHERE u.role = :r AND e.tanggal = :t'
);
$st->execute($param);
$rata = $st->fetchColumn();

$jawaban = [];
if ($role === 'guru') {
    $st = $pdo->prepare(
        'SELECT a.question_id, u.nama, a.jawaban FROM answers a JOIN evaluations e ON e.id = a.evaluation_id
         JOIN users u ON u.id = e.user_id WHERE u.role = :r AND e.tanggal = :t ORDER BY u.nama'
    );
    $st->execute($param);
    foreach ($st->fetchAll() as $r) $jawaban[$r['question_id']][] = $r;
}

$hariIni = $tanggal === date('Y-m-d');
head('Hasil Evaluasi', 'has-nav');
?>
<main class="app app-page app-hasil">
    <?php page_header('Hasil Evaluasi ' . ucfirst($role), 'admin/dashboard.php', '', true); ?>

    <nav class="segmented" aria-label="Jenis responden">
        <?php foreach (['siswa' => 'Siswa', 'guru' => 'Guru'] as $key => $label): ?>
            <a class="<?= $role === $key ? 'is-active' : '' ?>" href="?<?= e(http_build_query(['role' => $key, 'tanggal' => $tanggal])) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="card card-chart">
        <h2 class="card-title"><?= $role === 'siswa' ? 'Rata-rata Skor Siswa per Pertanyaan' : 'Jawaban Guru per Pertanyaan' ?></h2>
        <?php if (!$per): ?><p class="empty">Belum ada evaluasi pada tanggal ini.</p><?php endif; ?>
        <?php foreach ($per as $p): ?>
            <?php if ($role === 'siswa'): ?>
                <div class="bar-row" title="<?= e($p['teks']) ?>">
                    <span class="bar-label"><?= e($p['label'] ?: $p['teks']) ?></span>
                    <span class="bar"><span class="<?= $p['rata'] < 4 ? 'is-warn' : '' ?>" style="width: <?= round($p['rata'] / 5 * 100) ?>%"></span></span>
                    <strong><?= e($p['rata']) ?></strong>
                </div>
            <?php else: ?>
                <details class="jawaban">
                    <summary><?= e($p['teks']) ?> (<?= (int)$p['n'] ?>)</summary>
                    <?php foreach ($jawaban[$p['id']] ?? [] as $j): ?>
                        <p><strong><?= e($j['nama']) ?>:</strong> <?= e($j['jawaban']) ?></p>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>

    <div class="stats">
        <div class="stat is-accent">
            <?php if ($role === 'siswa'): ?>
                <span class="stat-label">Rata-rata Skor</span>
                <span class="stat-value"><?= $rata !== null && $rata !== false ? number_format((float)$rata, 1) : '-' ?></span>
                <span class="stat-label"><?= (int)$total['responden'] ?> responden</span>
            <?php else: ?>
                <span class="stat-label">Evaluasi Masuk</span>
                <span class="stat-value"><?= (int)$total['responden'] ?></span>
                <span class="stat-label">responden</span>
            <?php endif; ?>
        </div>
        <div class="stat">
            <span class="stat-label">Masukan Masuk</span>
            <span class="stat-value"><?= (int)$total['masukan'] ?></span>
            <span class="stat-label">dari <?= (int)$total['responden'] ?> <?= $role ?></span>
        </div>
    </div>

    <section class="card card-rekap">
        <h2 class="card-title"><?= $hariIni ? 'Rekap Hari Ini' : 'Rekap' ?></h2>
        <p class="muted"><?= (int)$total['responden'] ?> evaluasi <?= $role ?> · <?= (int)$total['masukan'] ?> masukan · <?= e(tgl_indo(strtotime($tanggal))) ?></p>
        <form method="get" class="pilih-tanggal">
            <input type="hidden" name="role" value="<?= $role ?>">
            <label>Tanggal lain <input type="date" name="tanggal" value="<?= e($tanggal) ?>" data-autosubmit></label>
        </form>
    </section>

    <a class="btn-primary btn-link" href="?<?= e(http_build_query(['role' => $role, 'tanggal' => $tanggal, 'unduh' => 1])) ?>">Unduh Rekap &#8250;</a>

    <?php $aktif = 'hasil'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
