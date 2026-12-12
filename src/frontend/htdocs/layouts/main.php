<?php
/**
 * @var string $title
 * @var string $content
 * @var array<string, mixed> $config
 */

use Frontend\Session;

$currentUser = Session::user();
$flashes = Session::takeFlashes();
$alertTypes = ['success' => 'alert-success', 'error' => 'alert-danger', 'warning' => 'alert-warning', 'info' => 'alert-info'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= \Frontend\e($title) ?> — <?= \Frontend\e($config['app']['name']) ?></title>
    <link rel="stylesheet" href="<?= \Frontend\asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/customer.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= \Frontend\asset('css/responsive.css') ?>">
</head>
<?php
$isAdminTheme = isset($page) && str_starts_with((string) $page, 'admin/');
$bodyClass = $isAdminTheme ? 'admin-theme' : 'customer-theme';
?>
<body class="<?= $bodyClass ?>">
<?php if ($isAdminTheme): ?>
<div class="admin-shell">
    <aside class="admin-sidebar" aria-label="Điều hướng quản trị">
        <a class="brand" href="<?= \Frontend\app_url('/') ?>"><span class="brand-mark" aria-hidden="true">▶</span> Cinema Admin</a>
        <ul class="nav nav-pills nav-stacked">
            <li class="<?= (string) $page === 'admin/users' ? 'active' : '' ?>"><a href="<?= \Frontend\app_url('/admin/users') ?>">Người dùng</a></li>
            <li class="<?= (string) $page === 'admin/catalog' ? 'active' : '' ?>"><a href="<?= \Frontend\app_url('/admin/catalog') ?>">Danh mục & suất chiếu</a></li>
            <li class="<?= (string) $page === 'admin/bookings' ? 'active' : '' ?>"><a href="<?= \Frontend\app_url('/admin/bookings') ?>">Đơn & vé</a></li>
            <li><a href="<?= \Frontend\app_url('/') ?>">Xem website</a></li>
        </ul>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div class="pull-right">
                <span class="text-muted"><?= \Frontend\e($currentUser['fullName'] ?? '') ?></span>
                <span class="label label-default"><?= \Frontend\e($currentUser['role'] ?? '') ?></span>
                <form method="post" action="<?= \Frontend\app_url('/logout') ?>" class="logout-form admin-logout">
                    <?= \Frontend\csrf_field() ?>
                    <button type="submit" class="btn btn-link">Đăng xuất</button>
                </form>
            </div>
            <strong><?= \Frontend\e($title) ?></strong>
        </header>
        <div class="admin-content">
            <div class="breadcrumbs">Quản trị / <?= \Frontend\e($title) ?></div>
            <?php if ($flashes !== []): ?>
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert <?= \Frontend\e($alertTypes[$flash['type']] ?? 'alert-info') ?>" role="alert"><?= \Frontend\e($flash['message']) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?= $content ?>
        </div>
    </main>
</div>
<?php else: ?>
<nav class="navbar navbar-inverse navbar-static-top navbar-cinema">
    <div class="container">
        <div class="navbar-header">
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#main-nav" aria-expanded="false">
                <span class="sr-only">Mở menu</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="<?= \Frontend\app_url('/') ?>">
                <span class="brand-mark" aria-hidden="true">▶</span> <?= \Frontend\e($config['app']['name']) ?>
            </a>
        </div>
        <div class="collapse navbar-collapse" id="main-nav">
            <ul class="nav navbar-nav">
                <li><a href="<?= \Frontend\app_url('/') ?>">Trang chủ</a></li>
                <li><a href="<?= \Frontend\app_url('/movies') ?>">Phim</a></li>
                <li><a href="<?= \Frontend\app_url('/cinemas') ?>">Rạp</a></li>
                <li><a href="<?= \Frontend\app_url('/provinces') ?>">Tỉnh/thành</a></li>
                <?php if ($currentUser !== null): ?>
                    <li><a href="<?= \Frontend\app_url('/profile') ?>">Hồ sơ</a></li>
                    <li><a href="<?= \Frontend\app_url('/history') ?>">Đơn đặt vé</a></li>
                    <li><a href="<?= \Frontend\app_url('/tickets') ?>">Vé điện tử</a></li>
                    <?php if (Session::isAdmin()): ?>
                        <li><a href="<?= \Frontend\app_url('/admin/users') ?>">Quản trị người dùng</a></li>
                        <li><a href="<?= \Frontend\app_url('/admin/catalog') ?>">Danh mục & suất chiếu</a></li>
                        <li><a href="<?= \Frontend\app_url('/admin/bookings') ?>">Đơn & vé</a></li>
                    <?php elseif (($currentUser['role'] ?? null) === 'STAFF'): ?>
                        <li><a href="<?= \Frontend\app_url('/admin/catalog') ?>">Danh mục & suất chiếu</a></li>
                        <li><a href="<?= \Frontend\app_url('/admin/bookings') ?>">Đơn & vé</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="nav navbar-nav navbar-right">
                <?php if ($currentUser !== null): ?>
                    <li class="navbar-text">
                        <?= \Frontend\e($currentUser['fullName'] ?? $currentUser['email'] ?? '') ?>
                        <span class="label label-default"><?= \Frontend\e($currentUser['role'] ?? '') ?></span>
                    </li>
                    <li>
                        <form method="post" action="<?= \Frontend\app_url('/logout') ?>" class="navbar-form navbar-right logout-form">
                            <?= \Frontend\csrf_field() ?>
                            <button type="submit" class="btn btn-link navbar-btn">Đăng xuất</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= \Frontend\app_url('/login') ?>">Đăng nhập</a></li>
                    <li><a href="<?= \Frontend\app_url('/register') ?>">Đăng ký</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if ($flashes !== []): ?>
    <div class="container flash-container">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert <?= \Frontend\e($alertTypes[$flash['type']] ?? 'alert-info') ?> alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
                <?= \Frontend\e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $content ?>

<footer class="site-footer">
    <div class="container">
        <div class="row">
            <div class="col-sm-8">
                <p><strong><?= \Frontend\e($config['app']['name']) ?></strong> — đồ án môn Phát triển ứng dụng hướng dịch vụ.</p>
                <p class="text-muted small">Dữ liệu phim, rạp và tài khoản trong hệ thống là dữ liệu giả lập, không phải dữ liệu thương mại.</p>
            </div>
            <div class="col-sm-4 text-right">
                <p class="small text-muted">Website gọi RESTful API qua máy chủ PHP.<br>Không kết nối trực tiếp PostgreSQL.</p>
            </div>
        </div>
    </div>
</footer>
<?php endif; ?>

<script src="<?= \Frontend\asset('vendor/jquery.min.js') ?>"></script>
<script src="<?= \Frontend\asset('vendor/bootstrap.min.js') ?>"></script>
<script src="<?= \Frontend\asset('js/app.js') ?>"></script>
</body>
</html>
