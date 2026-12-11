<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

$api = $config['api']['client'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    \Frontend\redirect('/');
}
if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
    Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
    \Frontend\redirect('/');
}

$token = Session::token();
if ($token !== null) {
    $api->post('api/v1/auth/logout', [], $token);
}
Session::logout();
Session::flash('info', 'Bạn đã đăng xuất.');
\Frontend\redirect('/');
