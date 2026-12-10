<?php
// Router tunggal Vercel: semua request non-asset masuk ke sini.
chdir(__DIR__ . '/..');
$root = realpath(__DIR__ . '/..');

$uri = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$uri = '/' . ltrim($uri, '/');

// Hanya halaman publik; file internal tidak boleh dipanggil langsung dari URL.
$terlarang = '#^/(includes|api|\.git|vendor)(/|$)|^/config(\.local)?\.php$#i';

$target = realpath($root . $uri);
if (
    $uri !== '/' &&
    !preg_match($terlarang, $uri) &&
    $target !== false &&
    str_starts_with($target, $root . DIRECTORY_SEPARATOR) &&
    is_file($target) &&
    strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'php'
) {
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME']     = $uri;
    require $target;
    exit;
}

// Selain itu -> halaman login
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['SCRIPT_NAME']     = '/index.php';
require $root . '/index.php';
