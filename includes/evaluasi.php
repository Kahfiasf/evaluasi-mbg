<?php
// Dipakai oleh siswa/dashboard.php dan guru/dashboard.php
// Variabel yang harus di-set sebelum require: $ROLE ('siswa' | 'guru')
require_once __DIR__ . '/helpers.php';

$user  = require_role($ROLE);
$pdo   = db();
$today = date('Y-m-d');

$questions = pertanyaan_berlaku($ROLE, $today);

$st = $pdo->prepare('SELECT id, masukan FROM evaluations WHERE user_id = :u AND tanggal = :t');
$st->execute([':u' => $user['id'], ':t' => $today]);
$evaluasi = $st->fetch();
$sudah = (bool)$evaluasi;

// Kalau sudah mengisi, tampilkan pertanyaan yang waktu itu dijawab
if ($sudah) {
    $st = $pdo->prepare(
        'SELECT q.id, q.teks, q.tipe FROM answers a JOIN questions q ON q.id = a.question_id
         WHERE a.evaluation_id = :e ORDER BY q.urutan, q.id'
    );
    $st->execute([':e' => $evaluasi['id']]);
    $questions = $st->fetchAll();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$sudah) {
    csrf_check();
    $input   = $_POST['q'] ?? [];
    $masukan = trim((string)($_POST['masukan'] ?? ''));
    $rows    = [];

    foreach ($questions as $q) {
        $v = $input[$q['id']] ?? null;
        if ($q['tipe'] === 'rating') {
            $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            if ($n === false) { $errors[] = 'Lengkapi semua pertanyaan sebelum mengirim'; break; }
            $rows[] = [$q['id'], $n, null];
        } else {
            $t = trim((string)$v);
            if ($t === '' || mb_strlen($t) > 500) { $errors[] = 'Lengkapi semua pertanyaan sebelum mengirim'; break; }
            $rows[] = [$q['id'], null, $t];
        }
    }
    if (mb_strlen($masukan) > 1000) $errors[] = 'Masukan maksimal 1000 karakter';

    if (!$errors) {
        $pdo->beginTransaction();
        try {
        $ins = $pdo->prepare(
            'INSERT INTO evaluations (user_id, tanggal, masukan) VALUES (:u, :t, :m)
             ON CONFLICT (user_id, tanggal) DO NOTHING RETURNING id'
        );
        $ins->execute([':u' => $user['id'], ':t' => $today, ':m' => $masukan !== '' ? $masukan : null]);
        $evId = $ins->fetchColumn();
        if ($evId) {
            // satu INSERT multi-baris (bukan satu query per jawaban)
            $ph = []; $val = [];
            foreach ($rows as [$qid, $nilai, $jawab]) { $ph[] = '(?, ?, ?, ?)'; array_push($val, $evId, $qid, $nilai, $jawab); }
            if ($ph) $pdo->prepare('INSERT INTO answers (evaluation_id, question_id, nilai, jawaban) VALUES ' . implode(',', $ph))->execute($val);
        }
        $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan evaluasi. Coba lagi.';
        }
        if (!$errors) redirect(dashboard_path($ROLE));
    }
}

// Jawaban yang sudah tersimpan (untuk tampilan terkunci)
$tersimpan = [];
if ($sudah) {
    $st = $pdo->prepare('SELECT question_id, nilai, jawaban FROM answers WHERE evaluation_id = :e');
    $st->execute([':e' => $evaluasi['id']]);
    foreach ($st->fetchAll() as $r) $tersimpan[$r['question_id']] = $r;
}

$total    = count($questions);
$terjawab = $sudah ? $total : 0;
$sub      = $ROLE === 'siswa' ? 'Siswa · Kelas ' . $user['kelas'] : 'Guru · Wali Kelas ' . $user['kelas'];

head('Evaluasi MBG');
?>
<main class="app app-eval">
    <?php topbar('Selamat ' . salam() . ', ' . $user['nama'], $sub); ?>

    <section class="hero" aria-label="Progres evaluasi">
        <h1>Evaluasi MBG Hari Ini</h1>
        <p class="hero-date"><?= e(tgl_indo()) ?></p>
        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $terjawab ?>">
            <span id="progressBar" style="width: <?= $total ? round($terjawab / $total * 100) : 0 ?>%"></span>
        </div>
        <p class="hero-meta"><span id="progressText"><?= $terjawab ?> dari <?= $total ?> pertanyaan terjawab</span></p>
    </section>

    <form method="post" id="evalForm" data-total="<?= $total ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="questions">
        <?php foreach ($questions as $i => $q): $s = $tersimpan[$q['id']] ?? null; ?>
            <fieldset class="card" <?= $sudah ? 'disabled' : '' ?>>
                <legend><?= ($i + 1) ?>. <?= e($q['teks']) ?></legend>

                <?php if ($q['tipe'] === 'rating'): ?>
                    <div class="rating">
                        <?php for ($n = 1; $n <= 5; $n++):
                            $id = 'q' . $q['id'] . '_' . $n;
                            $cek = $s ? ((int)$s['nilai'] === $n) : (isset($_POST['q'][$q['id']]) && (int)$_POST['q'][$q['id']] === $n); ?>
                            <input type="radio" id="<?= $id ?>" name="q[<?= (int)$q['id'] ?>]" value="<?= $n ?>" <?= $cek ? 'checked' : '' ?>>
                            <label for="<?= $id ?>"><span class="sr-only">Nilai </span><?= $n ?></label>
                        <?php endfor; ?>
                        <span class="rating-hint" aria-hidden="true">1 = Sangat kurang · 5 = Sangat baik</span>
                    </div>
                <?php else:
                    $val = $s['jawaban'] ?? ($_POST['q'][$q['id']] ?? ''); ?>
                    <input type="text" class="text-answer" name="q[<?= (int)$q['id'] ?>]" maxlength="500"
                           placeholder="Tulis jawaban Anda di sini..." value="<?= e($val) ?>"
                           aria-label="<?= e($q['teks']) ?>">
                <?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
        </div>

        <div class="card card-masukan">
            <label for="masukan" class="card-title">Masukan / Permasalahan</label>
            <textarea id="masukan" name="masukan" rows="3" maxlength="1000" <?= $sudah ? 'disabled' : '' ?>
                      placeholder="Tulis masukan atau masalah terkait MBG hari ini..."><?= e($evaluasi['masukan'] ?? ($_POST['masukan'] ?? '')) ?></textarea>
        </div>

        <?php if ($sudah): ?>
            <p class="notice notice-ok" role="status">Evaluasi hari ini sudah terkirim. Terima kasih!</p>
        <?php else: ?>
            <p class="notice notice-warn" id="warning" <?= $errors ? '' : '' ?> role="alert">
                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2 1 21h22L12 2zm1 15h-2v-2h2v2zm0-4h-2V9h2v4z"/></svg>
                <span><?= e($errors[0] ?? 'Lengkapi semua pertanyaan sebelum mengirim') ?></span>
            </p>
            <button type="submit" class="btn-primary">Kirim Evaluasi</button>
        <?php endif; ?>
    </form>
</main>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
