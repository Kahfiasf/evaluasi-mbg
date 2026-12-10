<?php
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
$pdo = db();

$today   = date('Y-m-d');
$role    = ($_GET['role'] ?? '') === 'guru' ? 'guru' : 'siswa';
$tanggal = tanggal_valid($_GET['tanggal'] ?? null, $today);
if ($tanggal < $today) $tanggal = $today;   // tanggal lampau tidak boleh diubah
$tipe    = $role === 'siswa' ? 'rating' : 'teks';
$query   = http_build_query(['role' => $role, 'tanggal' => $tanggal]);

$list  = pertanyaan_berlaku($role, $tanggal);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $baru = [];
    foreach ((array)($_POST['soal'] ?? []) as $s) {
        $teks  = trim((string)($s['teks'] ?? ''));
        $label = trim((string)($s['label'] ?? ''));
        if ($teks === '') continue;
        if (mb_strlen($teks) > 300 || mb_strlen($label) > 30) { $error = 'Pertanyaan maks. 300 huruf, label maks. 30.'; }
        $baru[] = ['id' => (int)($s['id'] ?? 0), 'teks' => $teks, 'label' => $label !== '' ? $label : null];
    }
    if (!$baru) $error = 'Minimal harus ada 1 pertanyaan.';

    if (!$error) {
        $pdo->beginTransaction();
        // baris milik tanggal ini saja yang boleh diubah
        $st = $pdo->prepare('SELECT id, teks, EXISTS (SELECT 1 FROM answers a WHERE a.question_id = q.id) AS dijawab
                             FROM questions q WHERE role = :r AND berlaku = :t AND aktif = TRUE');
        $st->execute([':r' => $role, ':t' => $tanggal]);
        $lama = [];
        foreach ($st->fetchAll() as $r) $lama[(int)$r['id']] = $r;

        $upd = $pdo->prepare('UPDATE questions SET teks = :x, label = :l, urutan = :u WHERE id = :id');
        $ins = $pdo->prepare('INSERT INTO questions (role, urutan, teks, tipe, label, berlaku) VALUES (:r, :u, :x, :tp, :l, :t)');
        $dipakai = [];
        foreach ($baru as $i => $s) {
            $old = $lama[$s['id']] ?? null;
            // pertanyaan yang sudah dijawab dan teksnya diganti jadi baris baru, supaya riwayat tidak berubah
            if ($old && !isset($dipakai[$s['id']]) && (!$old['dijawab'] || $old['teks'] === $s['teks'])) {
                $upd->execute([':x' => $s['teks'], ':l' => $s['label'], ':u' => $i + 1, ':id' => $s['id']]);
                $dipakai[$s['id']] = true;
            } else {
                $ins->execute([':r' => $role, ':u' => $i + 1, ':x' => $s['teks'], ':tp' => $tipe, ':l' => $s['label'], ':t' => $tanggal]);
            }
        }
        // yang dihapus cukup dinonaktifkan (jawaban lama tetap tersimpan)
        $off = $pdo->prepare('UPDATE questions SET aktif = FALSE WHERE id = :id');
        foreach (array_keys($lama) as $id) if (!isset($dipakai[$id])) $off->execute([':id' => $id]);
        $pdo->commit();
        $_SESSION['pesan'] = 'Pertanyaan disimpan.';
        redirect('admin/soal.php?' . $query);
    }
    $list = $baru;
}

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

function baris_soal(string $i, array $q, string $role): void
{ ?>
    <div class="card soal">
        <input type="hidden" name="soal[<?= $i ?>][id]" value="<?= (int)($q['id'] ?? 0) ?>">
        <p class="soal-teks"><span class="soal-no"></span> <span class="soal-isi"><?= e($q['teks'] ?? '') ?></span></p>
        <div class="soal-edit">
            <textarea class="input" name="soal[<?= $i ?>][teks]" rows="2" maxlength="300" placeholder="Tulis pertanyaan..." aria-label="Teks pertanyaan"><?= e($q['teks'] ?? '') ?></textarea>
            <?php if ($role === 'siswa'): ?>
                <input class="input" name="soal[<?= $i ?>][label]" maxlength="30" placeholder="Label singkat, mis. Rasa" aria-label="Label singkat" value="<?= e($q['label'] ?? '') ?>">
            <?php endif; ?>
        </div>
        <div class="soal-foot">
            <span><?= $role === 'siswa' ? 'Skala 1–5' : 'Isian teks' ?></span>
            <button type="button" data-edit>Edit</button>
            <button type="button" data-hapus class="is-danger">Hapus</button>
        </div>
    </div>
<?php }

head('Kelola Pertanyaan', 'has-nav');
?>
<main class="app app-page app-soal">
    <?php page_header('Kelola Pertanyaan', 'admin/dashboard.php',
        '<span class="back-spacer only-mobile"></span><button type="submit" form="soalForm" class="btn-tambah only-desktop">Simpan Pertanyaan</button>', true); ?>

    <nav class="segmented" aria-label="Pertanyaan untuk">
        <?php foreach (['siswa' => 'Untuk Siswa', 'guru' => 'Untuk Guru'] as $key => $label): ?>
            <a class="<?= $role === $key ? 'is-active' : '' ?>" href="?<?= e(http_build_query(['role' => $key, 'tanggal' => $tanggal])) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="hero tanggal-card">
        <div>
            <p class="hero-label">Pertanyaan berlaku mulai tanggal</p>
            <strong><?= e(tgl_indo(strtotime($tanggal))) ?></strong>
        </div>
        <form method="get">
            <input type="hidden" name="role" value="<?= $role ?>">
            <label class="btn-ubah">Ubah
                <input type="date" name="tanggal" min="<?= $today ?>" value="<?= e($tanggal) ?>" data-autosubmit>
            </label>
        </form>
    </section>

    <?php if ($pesan): ?><p class="notice notice-ok flash" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <form method="post" action="?<?= e($query) ?>" id="soalForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div id="soalList">
            <?php foreach ($list as $i => $q) baris_soal((string)$i, $q, $role); ?>
        </div>
        <template id="soalBaru"><?php baris_soal('__i__', [], $role); ?></template>
        <button type="button" class="btn-outline" id="tambahSoal">+&nbsp; Tambah Pertanyaan</button>
        <button type="submit" class="btn-primary">Simpan Pertanyaan</button>
    </form>

    <?php $aktif = 'soal'; require __DIR__ . '/../includes/admin_nav.php'; ?>
</main>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
