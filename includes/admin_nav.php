<?php
// Menu bawah admin. Set $aktif sebelum require: home | data | hasil | akun | soal
$aktif = $aktif ?? '';
$menu = [
    'home'  => ['Home',  'admin/dashboard.php'],
    'data'  => ['Data',  'admin/data.php'],
    'hasil' => ['Hasil', 'admin/hasil.php'],
    'akun'  => ['Akun',  'admin/akun.php'],
    'soal'  => ['Soal',  'admin/soal.php'],
];
?>
<nav class="bottom-nav" aria-label="Menu admin">
    <?php foreach ($menu as $key => [$label, $path]): ?>
        <a href="<?= e(url($path)) ?>" class="<?= $aktif === $key ? 'is-active' : '' ?>"<?= $aktif === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
