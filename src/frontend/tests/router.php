<?php

declare(strict_types=1);

// Máy chủ phát triển không đọc .htaccess; mô phỏng các giới hạn của document root.
$siteRoot = dirname(__DIR__) . '/htdocs';
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$basePath = trim((string) (getenv('TEST_BASE_PATH') ?: getenv('APP_BASE_PATH') ?: ''), '/');
$path = $requestPath;
if ($basePath !== '' && ($path === '/' . $basePath || str_starts_with($path, '/' . $basePath . '/'))) {
    $path = substr($path, strlen('/' . $basePath)) ?: '/';
}
if ($basePath !== '') {
    $_SERVER['SCRIPT_NAME'] = '/' . $basePath . '/index.php';
}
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
    if ($basePath !== '' && $requestPath !== $path) {
        if (in_array(basename($target), ['index.php', 'api.php'], true)) {
            $_SERVER['SCRIPT_NAME'] = '/' . $basePath . '/' . basename($target);
            require $target;
            exit;
        }

        $extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        $contentTypes = ['css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'svg' => 'image/svg+xml'];
        if (isset($contentTypes[$extension])) {
            header('Content-Type: ' . $contentTypes[$extension]);
        }
        readfile($target);
        exit;
    }

    return false;
}
require $siteRoot . '/index.php';
