<?php

declare(strict_types=1);

use Frontend\Session;

$config = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
Session::start();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    exit;
}

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$requestPath = parse_url($requestUri, PHP_URL_PATH);
if (!is_string($requestPath) || $requestPath === '') {
    $requestPath = (string) ($_SERVER['SCRIPT_NAME'] ?? '/');
}
$requestPath = rawurldecode($requestPath);
$basePath = (string) ($config['app']['base_path'] ?? '');
if ($basePath !== '' && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
    $requestPath = substr($requestPath, strlen($basePath));
}
$requestPath = trim($requestPath, '/');
$requestPath = $requestPath === 'index.php' ? '' : $requestPath;
$queryPage = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : null;
$page = $queryPage ?? $requestPath;
$page = $page === '' ? 'home' : $page;

$routes = [
    'home' => ['file' => 'home.php', 'title' => 'Đặt vé xem phim'],
    'register' => ['file' => 'auth/register.php', 'title' => 'Đăng ký'],
    'login' => ['file' => 'auth/login.php', 'title' => 'Đăng nhập'],
    'logout' => ['file' => 'auth/logout.php', 'title' => 'Đăng xuất'],
    'verify' => ['file' => 'auth/verify.php', 'title' => 'Xác minh email'],
    'forgot-password' => ['file' => 'auth/forgot-password.php', 'title' => 'Quên mật khẩu'],
    'reset-password' => ['file' => 'auth/reset-password.php', 'title' => 'Đặt lại mật khẩu'],
    'profile' => ['file' => 'profile/index.php', 'title' => 'Hồ sơ cá nhân'],
    'profile/password' => ['file' => 'profile/password.php', 'title' => 'Đổi mật khẩu'],
    'profile/email' => ['file' => 'profile/email.php', 'title' => 'Đổi email'],
    'provinces' => ['file' => 'provinces.php', 'title' => 'Tỉnh/thành'],
    'movies' => ['file' => 'movies.php', 'title' => 'Phim'],
    'movie' => ['file' => 'movie.php', 'title' => 'Chi tiết phim'],
    'cinemas' => ['file' => 'cinemas.php', 'title' => 'Rạp chiếu'],
    'cinema' => ['file' => 'cinema.php', 'title' => 'Chi tiết rạp'],
    'screenings' => ['file' => 'screenings.php', 'title' => 'Suất chiếu'],
    'seat-selection' => ['file' => 'booking/seat-selection.php', 'title' => 'Chọn ghế'],
    'checkout' => ['file' => 'booking/checkout.php', 'title' => 'Thanh toán mô phỏng'],
    'history' => ['file' => 'booking/history.php', 'title' => 'Lịch sử đặt vé'],
    'tickets' => ['file' => 'booking/tickets.php', 'title' => 'Vé điện tử'],
    'admin/users' => ['file' => 'admin/users.php', 'title' => 'Quản trị người dùng', 'admin' => true, 'roles' => ['ADMIN']],
    'admin/catalog' => ['file' => 'admin/catalog.php', 'title' => 'Quản trị danh mục', 'admin' => true, 'roles' => ['ADMIN', 'STAFF']],
    'admin/bookings' => ['file' => 'admin/bookings.php', 'title' => 'Quản trị đơn và vé', 'admin' => true, 'roles' => ['ADMIN', 'STAFF']],
];

if (!isset($routes[$page])) {
    http_response_code(404);
    $title = 'Không tìm thấy trang';
    $errorTitle = 'Không tìm thấy trang';
    $errorMessage = 'Đường dẫn bạn yêu cầu không tồn tại hoặc chưa được triển khai.';
    ob_start();
    require __DIR__ . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'error.php';
    $content = (string) ob_get_clean();
    require __DIR__ . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
    exit;
}

if (($routes[$page]['admin'] ?? false) === true) {
    if (Session::user() === null) {
        Session::flash('warning', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
        \Frontend\redirect('/login?next=' . rawurlencode('/admin/users'));
    }
    $allowedRoles = $routes[$page]['roles'] ?? ['ADMIN'];
    $role = (string) (Session::user()['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        $title = 'Không có quyền truy cập';
        $errorTitle = 'Không có quyền truy cập';
        $errorMessage = 'Trang này chỉ dành cho quản trị viên.';
        ob_start();
        require __DIR__ . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'error.php';
        $content = (string) ob_get_clean();
        require __DIR__ . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
        exit;
    }
}

$title = $routes[$page]['title'];
ob_start();
require __DIR__ . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . $routes[$page]['file'];
$content = (string) ob_get_clean();

require __DIR__ . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
