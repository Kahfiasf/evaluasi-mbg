<?php
date_default_timezone_set('Asia/Jakarta');   // penting: menentukan "hari ini"

// Rahasia (password DB dll.) TIDAK ditulis di sini.
// Produksi (Vercel): isi lewat Environment Variables. Lokal: config.local.php.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

function cfg(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v !== false && $v !== '' ? $v : $default;
}

const BASE_URL = '';

/**
 * Koneksi PostgreSQL (Neon). Dibuat sekali per request, hanya saat pertama dipakai.
 * Di Vercel, DB_HOST sebaiknya host "-pooler" milik Neon.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=require;connect_timeout=8',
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
