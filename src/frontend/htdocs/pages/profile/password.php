<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

Session::requireAuth();

$api = $config['api']['client'];
$token = Session::token();
$error = null;
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/profile/password');
    }

    $current = (string) ($_POST['currentPassword'] ?? '');
    $new = (string) ($_POST['newPassword'] ?? '');
    $confirm = (string) ($_POST['confirmPassword'] ?? '');

    if ($new !== $confirm) {
        $error = 'Mật khẩu nhập lại không khớp.';
    } else {
        $result = $api->post('api/v1/me/password-changes', [
            'currentPassword' => $current,
            'newPassword' => $new,
        ], $token);

        if ($result['ok']) {
            Session::flash('success', 'Đã đổi mật khẩu. Các phiên đăng nhập khác đã bị đăng xuất.');
            \Frontend\redirect('/profile');
        }

        $fieldErrors = \Frontend\api_field_errors($result);
        $error = \Frontend\api_error_message($result, 'Không đổi được mật khẩu.');
    }
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default">
                    <div class="panel-heading"><h1 class="panel-title">Đổi mật khẩu</h1></div>
                    <div class="panel-body">
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
                        <?php endif; ?>

                        <form method="post" action="<?= \Frontend\app_url('/profile/password') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <div class="form-group <?= isset($fieldErrors['currentPassword']) ? 'has-error' : '' ?>">
                                <label for="currentPassword">Mật khẩu hiện tại</label>
                                <input type="password" class="form-control" id="currentPassword" name="currentPassword" required autocomplete="current-password">
                                <?php if (isset($fieldErrors['currentPassword'])): ?><span class="help-block"><?= \Frontend\e($fieldErrors['currentPassword']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group <?= isset($fieldErrors['newPassword']) ? 'has-error' : '' ?>">
                                <label for="newPassword">Mật khẩu mới</label>
                                <input type="password" class="form-control" id="newPassword" name="newPassword" minlength="8" maxlength="72" required autocomplete="new-password">
                                <span class="help-block">Từ 8 đến 72 byte UTF-8, có ít nhất một chữ cái và một chữ số và khác mật khẩu hiện tại.</span>
                                <?php if (isset($fieldErrors['newPassword'])): ?><span class="help-block"><?= \Frontend\e($fieldErrors['newPassword']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="confirmPassword">Nhập lại mật khẩu mới</label>
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" minlength="8" maxlength="72" required autocomplete="new-password">
                            </div>
                            <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
                            <a class="btn btn-default" href="<?= \Frontend\app_url('/profile') ?>">Hủy</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
