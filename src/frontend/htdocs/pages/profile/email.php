<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

Session::requireAuth();

$api = $config['api']['client'];
$token = Session::token();
$profileResult = $api->get('api/v1/me', [], $token);
$profile = is_array($profileResult['data']) ? $profileResult['data'] : [];
$error = null;
$fieldErrors = [];
$emailValue = (string) ($profile['email'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/profile/email');
    }

    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $result = $api->patch('api/v1/me', ['email' => $emailValue], $token);

    if ($result['ok']) {
        Session::flash('info', 'Đã gửi liên kết xác minh tới địa chỉ email mới. Email chỉ thay đổi sau khi bạn xác minh.');
        \Frontend\redirect('/profile');
    }

    $fieldErrors = \Frontend\api_field_errors($result);
    $error = \Frontend\api_error_message($result, 'Không gửi được yêu cầu đổi email.');
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel panel-default">
                    <div class="panel-heading"><h1 class="panel-title">Đổi email</h1></div>
                    <div class="panel-body">
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
                        <?php endif; ?>

                        <p>Email hiện tại: <strong><?= \Frontend\e($profile['email'] ?? '') ?></strong></p>
                        <p class="text-muted">Sau khi gửi, hệ thống sẽ gửi liên kết xác minh tới địa chỉ mới. Email chỉ được cập nhật khi bạn bấm liên kết đó.</p>

                        <form method="post" action="<?= \Frontend\app_url('/profile/email') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <div class="form-group <?= isset($fieldErrors['email']) ? 'has-error' : '' ?>">
                                <label for="email">Email mới</label>
                                <input type="email" class="form-control" id="email" name="email" maxlength="254" required value="<?= \Frontend\e($emailValue) ?>">
                                <?php if (isset($fieldErrors['email'])): ?><span class="help-block"><?= \Frontend\e($fieldErrors['email']) ?></span><?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary">Gửi liên kết xác minh</button>
                            <a class="btn btn-default" href="<?= \Frontend\app_url('/profile') ?>">Hủy</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
