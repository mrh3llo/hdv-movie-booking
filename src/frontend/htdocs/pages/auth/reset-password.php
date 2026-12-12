<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

$api = $config['api']['client'];
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng mở lại liên kết trong email.');
        \Frontend\redirect('/reset-password?token=' . rawurlencode($token));
    }

    $password = (string) ($_POST['newPassword'] ?? '');
    $confirm = (string) ($_POST['confirmPassword'] ?? '');
    if ($password !== $confirm) {
        $error = 'Mật khẩu nhập lại không khớp.';
    } else {
        $result = $api->post('api/v1/auth/password-resets', [
            'token' => $token,
            'newPassword' => $password,
        ]);
        if ($result['ok']) {
            Session::logout();
            Session::flash('success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.');
            \Frontend\redirect('/login');
        }
        $error = \Frontend\api_error_message($result, 'Không đặt lại được mật khẩu.');
    }
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default auth-panel">
                    <div class="panel-heading"><h1 class="panel-title">Đặt lại mật khẩu</h1></div>
                    <div class="panel-body">
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
                        <?php endif; ?>

                        <?php if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1): ?>
                            <div class="alert alert-warning" role="alert">Liên kết không hợp lệ hoặc đã hết hạn.</div>
                            <p><a class="btn btn-primary" href="<?= \Frontend\app_url('/forgot-password') ?>">Yêu cầu liên kết mới</a></p>
                        <?php else: ?>
                            <form method="post" action="<?= \Frontend\app_url('/reset-password') ?>" data-loading>
                                <?= \Frontend\csrf_field() ?>
                                <input type="hidden" name="token" value="<?= \Frontend\e($token) ?>">
                                <div class="form-group">
                                    <label for="newPassword">Mật khẩu mới</label>
                                    <input type="password" class="form-control" id="newPassword" name="newPassword" minlength="8" maxlength="72" required autocomplete="new-password">
                                    <span class="help-block">Từ 8 đến 72 byte UTF-8, có ít nhất một chữ cái và một chữ số.</span>
                                </div>
                                <div class="form-group">
                                    <label for="confirmPassword">Nhập lại mật khẩu mới</label>
                                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" minlength="8" maxlength="72" required autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Đặt lại mật khẩu</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
