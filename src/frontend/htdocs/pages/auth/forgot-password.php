<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

$api = $config['api']['client'];
$message = null;
$error = null;
$email = trim((string) ($_POST['email'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/forgot-password');
    }

    $result = $api->post('api/v1/auth/password-reset-requests', ['email' => $email]);
    if ($result['ok']) {
        $message = (string) ($result['data']['message'] ?? 'Nếu email tồn tại, hướng dẫn đặt lại mật khẩu đã được gửi.');
    } else {
        $error = \Frontend\api_error_message($result, 'Chưa gửi được yêu cầu đặt lại mật khẩu.');
    }
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default auth-panel">
                    <div class="panel-heading"><h1 class="panel-title">Quên mật khẩu</h1></div>
                    <div class="panel-body">
                        <?php if ($message !== null): ?>
                            <div class="alert alert-info" role="alert"><?= \Frontend\e($message) ?></div>
                        <?php endif; ?>
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
                        <?php endif; ?>

                        <p class="text-muted">Nhập email đã đăng ký. Nếu email tồn tại, hệ thống sẽ gửi liên kết đặt lại mật khẩu.</p>
                        <form method="post" action="<?= \Frontend\app_url('/forgot-password') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?= \Frontend\e($email) ?>">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Gửi liên kết</button>
                        </form>
                        <p class="text-center auth-switch"><a href="<?= \Frontend\app_url('/login') ?>">Quay lại đăng nhập</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
