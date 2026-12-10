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
class DbSessionHandler implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $stmt = db()->prepare("SELECT data FROM php_sessions WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $row['data'] : '';
    }
    public function write(string $id, string $data): bool {
        $stmt = db()->prepare("
            INSERT INTO php_sessions (id, data, timestamp) 
            VALUES (:id, :data, :ts)
            ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, timestamp = EXCLUDED.timestamp
        ");
        return $stmt->execute([':id' => $id, ':data' => $data, ':ts' => time()]);
    }
    public function destroy(string $id): bool {
        $stmt = db()->prepare("DELETE FROM php_sessions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
    public function gc(int $max_lifetime): int|false {
        $stmt = db()->prepare("DELETE FROM php_sessions WHERE timestamp < :old");
        $stmt->execute([':old' => time() - $max_lifetime]);
        return $stmt->rowCount();
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_save_handler(new DbSessionHandler(), true);
}