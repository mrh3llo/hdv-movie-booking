<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

$api = $config['api']['client'];
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$error = null;
$verified = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng mở lại liên kết trong email.');
        \Frontend\redirect('/verify?token=' . rawurlencode($token));
    }

    $result = $api->post('api/v1/auth/email-verifications', ['token' => $token]);
    if ($result['ok']) {
        if (Session::user() !== null) {
            Session::logout();
        }
        Session::flash('success', 'Xác minh email thành công. Bạn có thể đăng nhập.');
        \Frontend\redirect('/login');
    }

    $error = \Frontend\api_error_message($result, 'Không xác minh được email.');
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default auth-panel">
                    <div class="panel-heading"><h1 class="panel-title">Xác minh email</h1></div>
                    <div class="panel-body">
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
                        <?php endif; ?>

                        <?php if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1): ?>
                            <div class="alert alert-warning" role="alert">Liên kết không hợp lệ hoặc đã hết hạn.</div>
                            <p><a class="btn btn-primary" href="<?= \Frontend\app_url('/login') ?>">Về trang đăng nhập</a></p>
                        <?php else: ?>
                            <p>Bấm nút bên dưới để hoàn tất xác minh email. Liên kết chỉ dùng được một lần.</p>
                            <form method="post" action="<?= \Frontend\app_url('/verify') ?>" data-loading>
                                <?= \Frontend\csrf_field() ?>
                                <input type="hidden" name="token" value="<?= \Frontend\e($token) ?>">
                                <button type="submit" class="btn btn-primary btn-block">Xác minh email</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
