<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

Session::requireAuth();

$api = $config['api']['client'];
$token = Session::token();
$result = $api->get('api/v1/me', [], $token);

if ($result['status'] === 401) {
    Session::logout();
    Session::flash('warning', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
    \Frontend\redirect('/login');
}

$profile = is_array($result['data']) ? $result['data'] : [];
$generalError = $result['ok'] ? null : \Frontend\api_error_message($result, 'Không tải được hồ sơ.');
$fieldErrors = [];
$old = [
    'fullName' => (string) ($profile['fullName'] ?? ''),
    'phone' => (string) ($profile['phone'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/profile');
    }

    $old = [
        'fullName' => trim((string) ($_POST['fullName'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
    ];

    $update = $api->patch('api/v1/me', [
        'fullName' => $old['fullName'],
        'phone' => $old['phone'] === '' ? null : $old['phone'],
    ], $token);

    if ($update['ok'] && is_array($update['data'])) {
        Session::setUser($update['data']);
        Session::flash('success', 'Đã cập nhật hồ sơ.');
        \Frontend\redirect('/profile');
    }

    $fieldErrors = \Frontend\api_field_errors($update);
    $generalError = \Frontend\api_error_message($update, 'Không cập nhật được hồ sơ.');
}
?>
<section class="page-section">
    <div class="container page-content">
        <div class="row">
            <div class="col-md-4">
                <div class="panel panel-default">
                    <div class="panel-heading"><h1 class="panel-title">Tài khoản</h1></div>
                    <div class="panel-body">
                        <p class="profile-name"><?= \Frontend\e($profile['fullName'] ?? Session::user()['fullName'] ?? '') ?></p>
                        <p class="text-muted"><?= \Frontend\e($profile['email'] ?? '') ?></p>
                        <dl class="dl-horizontal profile-meta">
                            <dt>Vai trò</dt>
                            <dd><span class="label label-info"><?= \Frontend\e($profile['role'] ?? '') ?></span></dd>
                            <dt>Trạng thái</dt>
                            <dd><?= ($profile['status'] ?? '') === 'ACTIVE' ? 'Đang hoạt động' : \Frontend\e($profile['status'] ?? '') ?></dd>
                            <dt>Email</dt>
                            <dd><?= !empty($profile['emailVerified']) ? 'Đã xác minh' : 'Chưa xác minh' ?></dd>
                            <dt>Ngày tạo</dt>
                            <dd><?= \Frontend\e(\Frontend\format_datetime($profile['createdAt'] ?? null)) ?></dd>
                        </dl>
                        <?php if (Session::isAdmin()): ?>
                            <a class="btn btn-default btn-block" href="<?= \Frontend\app_url('/admin/users') ?>">Quản trị người dùng</a>
                        <?php endif; ?>
                        <a class="btn btn-default btn-block" href="<?= \Frontend\app_url('/profile/password') ?>">Đổi mật khẩu</a>
                        <a class="btn btn-default btn-block" href="<?= \Frontend\app_url('/profile/email') ?>">Đổi email</a>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel panel-default">
                    <div class="panel-heading"><h2 class="panel-title">Thông tin cá nhân</h2></div>
                    <div class="panel-body">
                        <?php if ($generalError !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= \Frontend\e($generalError) ?></div>
                        <?php endif; ?>

                        <form method="post" action="<?= \Frontend\app_url('/profile') ?>" data-loading>
                            <?= \Frontend\csrf_field() ?>
                            <div class="form-group <?= isset($fieldErrors['fullName']) ? 'has-error' : '' ?>">
                                <label for="fullName">Họ và tên</label>
                                <input type="text" class="form-control" id="fullName" name="fullName" maxlength="120" required value="<?= \Frontend\e($old['fullName']) ?>">
                                <?php if (isset($fieldErrors['fullName'])): ?><span class="help-block"><?= \Frontend\e($fieldErrors['fullName']) ?></span><?php endif; ?>
                            </div>
                            <div class="form-group <?= isset($fieldErrors['phone']) ? 'has-error' : '' ?>">
                                <label for="phone">Số điện thoại</label>
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="15" inputmode="numeric" value="<?= \Frontend\e($old['phone']) ?>">
                                <span class="help-block">Gồm 9 đến 15 chữ số. Để trống nếu không muốn cung cấp.</span>
                                <?php if (isset($fieldErrors['phone'])): ?><span class="help-block"><?= \Frontend\e($fieldErrors['phone']) ?></span><?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
