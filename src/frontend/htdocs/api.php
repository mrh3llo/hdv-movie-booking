<?php

declare(strict_types=1);

use Frontend\Session;

$config = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
Session::start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$fail = static function (int $status, string $code, string $message): never {
    http_response_code($status);
    echo json_encode(['error' => ['code' => $code, 'message' => $message]], JSON_UNESCAPED_UNICODE);
    exit;
};
$routes = [
    'health' => ['GET'], 'api/v1' => ['GET'], 'api/v1/provinces' => ['GET'],
    'api/v1/auth/register' => ['POST'], 'api/v1/auth/email-verifications' => ['POST'],
    'api/v1/auth/email-verification-requests' => ['POST'], 'api/v1/auth/login' => ['POST'],
    'api/v1/auth/logout' => ['POST'], 'api/v1/auth/password-reset-requests' => ['POST'],
    'api/v1/auth/password-resets' => ['POST'], 'api/v1/me' => ['GET', 'PATCH'],
    'api/v1/me/password-changes' => ['POST'], 'api/v1/admin/users' => ['GET'],
];
$path = is_string($_GET['path'] ?? null) ? $_GET['path'] : '';
$methods = $routes[$path] ?? null;
if ($methods === null && preg_match('#^api/v1/admin/users/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$#i', $path)) {
    $methods = ['GET', 'PATCH'];
}
if ($methods === null) {
    $fail(404, 'NOT_FOUND', 'Đường dẫn API không được phép gọi từ website.');
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, $methods, true)) {
    header('Allow: ' . implode(', ', $methods));
    $fail(405, 'METHOD_NOT_ALLOWED', 'Phương thức không được phép.');
}
$body = null;
if ($method !== 'GET') {
    if (!Session::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        $fail(403, 'CSRF_INVALID', 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.');
    }
    $raw = file_get_contents('php://input');
    $body = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($body) || !str_starts_with(ltrim((string) $raw), '{')) {
        $fail(400, 'VALIDATION_ERROR', 'Nội dung JSON phải là object.');
    }
}
$query = [];
foreach (['q', 'page', 'pageSize', 'role', 'status', 'sort'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key])) {
        $query[$key] = mb_substr($_GET[$key], 0, 100);
    }
}
$result = $config['api']['client']->request($method, $path, $body, Session::token(), $query);
if ($result['ok'] && $path === 'api/v1/auth/login') {
    $data = $result['body']['data'] ?? [];
    if (!is_string($data['token'] ?? null) || !is_array($data['user'] ?? null)) {
        $fail(502, 'API_INVALID_RESPONSE', 'API trả phiên đăng nhập không hợp lệ.');
    }
    Session::login($data['user'], $data['token']);
    unset($result['body']['data']['token']);
}
if ($path === 'api/v1/auth/logout' || $result['status'] === 401
    || $result['ok'] && in_array($path, ['api/v1/auth/password-resets', 'api/v1/auth/email-verifications'], true)) {
    Session::logout();
}
if ($result['ok'] && $path === 'api/v1/me' && is_array($result['data'])) {
    Session::setUser($result['data']);
}
http_response_code($result['status'] > 0 ? $result['status'] : 502);
if ($result['status'] !== 204) {
    echo json_encode($result['body'] ?? ['error' => $result['error']], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
