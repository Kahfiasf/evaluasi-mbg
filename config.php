<?php
if (ob_get_level() === 0) {
    ob_start();
}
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
class CookieSessionHandler implements SessionHandlerInterface {
    private string $cookieName = 'mbg_sess';
    private string $secret;

    public function __construct() {
        $this->secret = hash('sha256', cfg('DB_PASS', 'mbg_fallback_secret_key'), true);
    }
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        if (empty($_COOKIE[$this->cookieName])) return '';
        $parts = explode('.', $_COOKIE[$this->cookieName], 2);
        if (count($parts) !== 2) return '';
        [$payload, $sig] = $parts;
        if (!hash_equals(hash_hmac('sha256', $payload, $this->secret), $sig)) return '';
        $decoded = base64_decode($payload, true);
        return $decoded !== false ? $decoded : '';
    }
    public function write(string $id, string $data): bool {
        $payload = base64_encode($data);
        $sig = hash_hmac('sha256', $payload, $this->secret);
        if (!headers_sent()) {
            setcookie($this->cookieName, $payload . '.' . $sig, [
                'expires'  => time() + 86400,
                'path'     => '/',
                'secure'   => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        return true;
    }
    public function destroy(string $id): bool {
        if (!headers_sent()) {
            setcookie($this->cookieName, '', ['expires' => time() - 3600, 'path' => '/']);
        }
        return true;
    }
    public function gc(int $max_lifetime): int|false { return 0; }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_save_handler(new CookieSessionHandler(), true);
}