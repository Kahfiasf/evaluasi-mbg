<?php
date_default_timezone_set('Asia/Jakarta');   // penting: menentukan "hari ini"

// Pengaturan rahasia (password DB dll.) TIDAK ditulis di sini.
// Isi lewat config.local.php (salin dari config.local.example.php) atau environment variable.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

function cfg(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v !== false && $v !== '' ? $v : $default;
}

// Kosongkan jika situs ada di root domain. Isi '/evaluasi-mbg' jika di subfolder.
const BASE_URL = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
            cfg('DB_HOST', 'localhost'),
            cfg('DB_PORT', '5432'),
            cfg('DB_NAME', 'evaluasi_mbg')
        );
        $pdo = new PDO($dsn, cfg('DB_USER', 'postgres'), cfg('DB_PASS', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
