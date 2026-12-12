<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

if (Session::user() !== null) {
    \Frontend\redirect('/profile');
}

$api = $config['api']['client'];
$generalError = null;
$emailValue = trim((string) ($_POST['email'] ?? $_GET['email'] ?? ''));
$next = \Frontend\safe_next($_POST['next'] ?? $_GET['next'] ?? null, '/profile');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/login');
    }

    if (($_POST['action'] ?? '') === 'resend') {
        $resend = $api->post('api/v1/auth/email-verification-requests', ['email' => $emailValue]);
        Session::flash($resend['ok'] ? 'info' : 'error', $resend['ok']
            ? 'Nếu email cần xác minh, hướng dẫn đã được gửi.'
            : \Frontend\api_error_message($resend, 'Chưa gửi lại được email xác minh.'));
        \Frontend\redirect('/login?email=' . rawurlencode($emailValue));
    }

    $result = $api->post('api/v1/auth/login', [
        'email' => $emailValue,
        'password' => (string) ($_POST['password'] ?? ''),
    ]);

    if ($result['ok'] && is_array($result['data'])) {
        $user = $result['data']['user'] ?? null;
        $token = $result['data']['token'] ?? null;
        if (is_array($user) && is_string($token)) {
            Session::login($user, $token);
            Session::flash('success', 'Đăng nhập thành công.');
            $target = Session::isAdmin() && $next === '/profile' ? '/admin/users' : $next;
            \Frontend\redirect($target);
        }
    }

    $generalError = \Frontend\api_error_message($result, 'Email hoặc mật khẩu không đúng.');
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default auth-panel">
                    <div class="panel-heading">
                        <h1 class="panel-title">Đăng nhập</h1>
                    </div>
                    <div class="panel-body">
                        <?php if ($generalError !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($generalError) ?></div>
                        <?php endif; ?>

                        <form method="post" action="<?= \Frontend\app_url('/login') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <input type="hidden" name="next" value="<?= \Frontend\e($next) ?>">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?= \Frontend\e($emailValue) ?>">
                            </div>
                            <div class="form-group">
                                <label for="password">Mật khẩu</label>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
                        </form>

                        <?php if ($generalError !== null && str_contains($generalError, 'xác minh')): ?>
                            <form method="post" action="<?= \Frontend\app_url('/login') ?>" class="resend-form">
                                <?= \Frontend\csrf_field() ?>
                                <input type="hidden" name="action" value="resend">
                                <input type="hidden" name="email" value="<?= \Frontend\e($emailValue) ?>">
                                <button type="submit" class="btn btn-default btn-sm">Gửi lại email xác minh</button>
                            </form>
                        <?php endif; ?>

                        <p class="text-center auth-switch">
                            <a href="<?= \Frontend\app_url('/forgot-password') ?>">Quên mật khẩu?</a>
                            <span class="text-muted">·</span>
                            Chưa có tài khoản? <a href="<?= \Frontend\app_url('/register') ?>">Đăng ký</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
