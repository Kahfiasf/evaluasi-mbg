<?php
/**
 * Session tanpa database: data disimpan di cookie bertanda tangan (HMAC).
 * Tidak ada query ke Neon untuk membaca/menulis session -> inilah penghilang lag utama.
 *
 * Pakai $_SESSION seperti biasa. Cookie hanya dikirim ulang bila isinya berubah.
 * Penting: output buffering aktif supaya cookie masih bisa dikirim di akhir request.
 */
const SESSION_COOKIE = 'mbg_sess';
const SESSION_TTL    = 28800;   // 8 jam

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function session_key(): string
{
    // Wajib set APP_SECRET di Vercel (string acak panjang). DB_PASS hanya cadangan.
    $s = cfg('APP_SECRET') !== '' ? cfg('APP_SECRET') : 'fallback|' . cfg('DB_PASS');
    return hash('sha256', $s, true);
}

function sess_b64e(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function sess_b64d(string $s): string|false
{
    return base64_decode(strtr($s, '-_', '+/'), true);
}

function sess_load(): array
{
    $raw = $_COOKIE[SESSION_COOKIE] ?? '';
    if (!is_string($raw) || !str_contains($raw, '.')) return [];
    [$payload, $sig] = explode('.', $raw, 2);
    $given = sess_b64d($sig);
    if ($given === false || !hash_equals(hash_hmac('sha256', $payload, session_key(), true), $given)) return [];
    $json = sess_b64d($payload);
    $data = $json === false ? null : json_decode($json, true);
    if (!is_array($data) || (int)($data['_exp'] ?? 0) < time()) return [];
    unset($data['_exp']);
    return $data;
}

function sess_commit(): void
{
    if (headers_sent()) return;
    $now = $_SESSION ?? [];
    if ($now === ($GLOBALS['SESS_ORIGINAL'] ?? null)) return;           // tidak berubah -> tidak perlu kirim cookie

    $opt = ['path' => '/', 'httponly' => true, 'secure' => is_https(), 'samesite' => 'Lax'];
    if (!$now) {
        setcookie(SESSION_COOKIE, '', $opt + ['expires' => time() - 3600]);
        return;
    }
    $payload = sess_b64e(json_encode($now + ['_exp' => time() + SESSION_TTL], JSON_UNESCAPED_UNICODE));
    $sig     = sess_b64e(hash_hmac('sha256', $payload, session_key(), true));
    setcookie(SESSION_COOKIE, $payload . '.' . $sig, $opt);   // cookie session (hilang saat browser ditutup)
}

if (PHP_SAPI !== 'cli') {
    if (ob_get_level() === 0) ob_start();
    $_SESSION      = sess_load();
    $GLOBALS['SESS_ORIGINAL'] = $_SESSION;
    register_shutdown_function('sess_commit');
}
