<?php

declare(strict_types=1);

// Chỉ dùng cho kiểm thử frontend; không kết nối database hoặc gửi email.
header('Content-Type: application/json; charset=utf-8');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$user = ['id' => '00000000-0000-4000-8000-000000000001', 'email' => 'frontend@example.com',
    'fullName' => 'Khách kiểm thử frontend', 'role' => 'CUSTOMER', 'status' => 'ACTIVE', 'emailVerified' => true];
$token = 'frontend-fixture-token-not-a-real-credential';
$body = json_decode(file_get_contents('php://input'), true) ?? [];
if ($path === '/health') {
    $data = ['status' => 'ok', 'database' => ['status' => 'ok']];
} elseif ($path === '/api/v1') {
    $data = ['name' => 'API giả lập frontend', 'version' => 'frontend-fixture'];
} elseif ($path === '/api/v1/provinces') {
    $data = [];
} elseif ($path === '/api/v1/auth/login' && $method === 'POST') {
    if (($body['email'] ?? '') !== $user['email'] || ($body['password'] ?? '') !== 'fixture-only') {
        http_response_code(401);
        echo json_encode(['error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'Thông tin đăng nhập không hợp lệ.']], JSON_UNESCAPED_UNICODE);
        return;
    }
    $data = ['user' => $user, 'token' => $token];
} elseif (in_array($path, ['/api/v1/me', '/api/v1/auth/logout'], true)
    && ($_SERVER['HTTP_AUTHORIZATION'] ?? '') === 'Bearer ' . $token) {
    $data = $path === '/api/v1/me' ? $user : null;
} else {
    http_response_code(401);
    echo json_encode(['error' => ['code' => 'UNAUTHENTICATED', 'message' => 'Chưa xác thực.']], JSON_UNESCAPED_UNICODE);
    return;
}
echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE);
