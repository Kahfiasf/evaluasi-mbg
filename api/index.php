<?php
chdir(__DIR__ . '/..');

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$target = __DIR__ . '/..' . $uri;

if ($uri !== '/' && is_file($target) && pathinfo($target, PATHINFO_EXTENSION) === 'php') {
    $_SERVER['SCRIPT_FILENAME'] = realpath($target);
    $_SERVER['SCRIPT_NAME'] = $uri;
    require $target;
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = realpath(__DIR__ . '/../index.php');
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../index.php';