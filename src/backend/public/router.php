<?php

declare(strict_types=1);

// Router cho PHP built-in server: trả tệp tĩnh nếu tồn tại, còn lại chuyển cho front controller.
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$file = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $path);

if ($path !== '/' && is_file($file) && basename($file) !== 'index.php' && basename($file) !== 'router.php') {
    return false;
}

require __DIR__ . DIRECTORY_SEPARATOR . 'index.php';
