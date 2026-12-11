<?php

declare(strict_types=1);

// Máy chủ phát triển không đọc .htaccess; mô phỏng các giới hạn của document root.
$siteRoot = dirname(__DIR__) . '/htdocs';
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
if (str_contains($path, "\0") || str_contains($path, '\\')
    || preg_match('#(?:^|/)\.#', $path)
    || preg_match('#^/(?:config|lib|pages|layouts|components)(?:/|$)#i', $path)
    || preg_match('#\.php(?:/|$)#i', $path) && !in_array($path, ['/index.php', '/api.php'], true)) {
    http_response_code(403);
    exit('Không được phép truy cập.');
}
$target = realpath($siteRoot . $path);
$rootPrefix = realpath($siteRoot) . DIRECTORY_SEPARATOR;
if ($target !== false && is_file($target) && str_starts_with($target, $rootPrefix)) {
    return false;
}
require $siteRoot . '/index.php';
