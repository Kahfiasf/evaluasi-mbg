<?php
require __DIR__ . '/includes/helpers.php';

// Keluar hanya lewat POST + token CSRF (tombol "Keluar" di topbar).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $u = current_user();
    redirect($u ? dashboard_path($u['role']) : 'index.php');
}
csrf_check();

$_SESSION = [];   // sess_commit() menghapus cookie otomatis
redirect('index.php');
