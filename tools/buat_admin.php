<?php
// Pakai dari terminal: php tools/buat_admin.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config.php';

$username = trim((string)readline('Username admin: '));
$nama     = trim((string)readline('Nama lengkap  : ')) ?: 'Admin SPPG';
$pw       = (string)readline('Password (min 8 karakter): ');

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) || strlen($pw) < 8) {
    fwrite(STDERR, "Username tidak valid atau password kurang dari 8 karakter.\n");
    exit(1);
}
db()->prepare("INSERT INTO users (username, password_hash, role, nama, kelas) VALUES (?, ?, 'admin', ?, '-')")
    ->execute([$username, password_hash($pw, PASSWORD_DEFAULT), $nama]);
echo "Admin '$username' dibuat.\n";
