<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

if (Session::user() !== null) {
    \Frontend\redirect('/profile');
}

$api = $config['api']['client'];
$errors = [];
$generalError = null;
$old = ['fullName' => '', 'email' => '', 'phone' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/register');
    }

    $old = [
        'fullName' => trim((string) ($_POST['fullName'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
    ];

    $result = $api->post('api/v1/auth/register', [
        'fullName' => $old['fullName'],
        'email' => $old['email'],
        'password' => (string) ($_POST['password'] ?? ''),
        'phone' => $old['phone'] === '' ? null : $old['phone'],
    ]);

    if ($result['ok']) {
        Session::flash('success', 'Đăng ký thành công. Vui lòng kiểm tra email để xác minh tài khoản trước khi đăng nhập.');
        \Frontend\redirect('/login');
    }

    $errors = \Frontend\api_field_errors($result);
    $generalError = \Frontend\api_error_message($result, 'Không đăng ký được tài khoản.');
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-7 col-md-offset-2">
                <div class="panel panel-default auth-panel">
                    <div class="panel-heading">
                        <h1 class="panel-title">Tạo tài khoản</h1>
                    </div>
                    <div class="panel-body">
                        <?php if ($generalError !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($generalError) ?></div>
                        <?php endif; ?>

                        <p class="text-muted">Tài khoản mới có vai trò Khách hàng. Bạn cần xác minh email trước khi đăng nhập.</p>

                        <form method="post" action="<?= \Frontend\app_url('/register') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <div class="form-group <?= isset($errors['fullName']) ? 'has-error' : '' ?>">
                                <label for="fullName">Họ và tên</label>
                                <input type="text" class="form-control" id="fullName" name="fullName" maxlength="120" required value="<?= \Frontend\e($old['fullName']) ?>">
                                <?php if (isset($errors['fullName'])): ?><span class="help-block"><?= \Frontend\e($errors['fullName']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group <?= isset($errors['email']) ? 'has-error' : '' ?>">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" maxlength="254" required value="<?= \Frontend\e($old['email']) ?>">
                                <?php if (isset($errors['email'])): ?><span class="help-block"><?= \Frontend\e($errors['email']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group <?= isset($errors['phone']) ? 'has-error' : '' ?>">
                                <label for="phone">Số điện thoại <span class="text-muted">(không bắt buộc)</span></label>
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="15" inputmode="numeric" value="<?= \Frontend\e($old['phone']) ?>">
                                <?php if (isset($errors['phone'])): ?><span class="help-block"><?= \Frontend\e($errors['phone']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                                <label for="password">Mật khẩu</label>
                                <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
                                <span class="help-block">Từ 8 đến 72 byte UTF-8, có ít nhất một chữ cái và một chữ số.</span>
                                <?php if (isset($errors['password'])): ?><span class="help-block"><?= \Frontend\e($errors['password']) ?></span><?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
                        </form>

                        <p class="text-center auth-switch">Đã có tài khoản? <a href="<?= \Frontend\app_url('/login') ?>">Đăng nhập</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
