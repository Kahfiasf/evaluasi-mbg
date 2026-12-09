<?php
require __DIR__ . '/includes/helpers.php';

// Keluar hanya lewat POST + token CSRF (tombol "Keluar" di topbar).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $u = current_user();
    redirect($u ? dashboard_path($u['role']) : 'index.php');
}
csrf_check();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?: 'Lax',
    ]);
}
session_destroy();
redirect('index.php');
