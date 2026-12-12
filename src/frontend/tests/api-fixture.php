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
if ($path === '/fixture/echo') {
    $data = [
        'method' => $method,
        'path' => $path,
        'body' => $body,
        'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
        'accept' => $_SERVER['HTTP_ACCEPT'] ?? null,
        'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
        'query' => $_GET,
    ];
} elseif ($path === '/fixture/html') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<html>API unavailable</html>';
    return;
} elseif ($path === '/fixture/invalid-json') {
    echo '{invalid json';
    return;
} elseif ($path === '/fixture/unexpected') {
    echo json_encode(['success' => true]);
    return;
} elseif ($path === '/fixture/api-error') {
    http_response_code(422);
    echo json_encode(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Dữ liệu kiểm thử không hợp lệ.']], JSON_UNESCAPED_UNICODE);
    return;
} elseif ($path === '/fixture/redirect') {
    http_response_code(302);
    header('Location: /health');
    return;
} elseif ($path === '/fixture/no-content') {
    http_response_code(204);
    return;
} elseif ($path === '/health') {
    $data = ['status' => 'ok', 'database' => ['status' => 'ok']];
} elseif ($path === '/api/v1') {
    $data = ['name' => 'API giả lập frontend', 'version' => 'frontend-fixture'];
} elseif ($path === '/api/v1/provinces') {
    $data = [];
} elseif ($path === '/api/v1/movies') {
    $data = [[
        'id' => '00000000-0000-4000-8000-000000000011',
        'title' => 'Phim kiểm thử frontend-fixture',
        'posterUrl' => null,
        'ageRating' => 'P',
        'format' => '2D',
        'durationMinutes' => 100,
        'releaseDate' => '2026-12-12',
        'status' => ($_GET['status'] ?? 'NOW_SHOWING'),
    ]];
} elseif ($path === '/api/v1/cinemas') {
    $data = [[
        'id' => '00000000-0000-4000-8000-000000000021',
        'name' => 'Rạp kiểm thử frontend-fixture',
        'province_name' => 'TP. Hà Nội',
        'address' => 'Địa chỉ fixture',
    ]];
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
