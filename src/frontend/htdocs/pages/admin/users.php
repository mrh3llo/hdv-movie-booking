<?php
/**
 * @var array<string, mixed> $config
 */

use Frontend\Session;

Session::requireAuth();
if (!Session::isAdmin()) {
    http_response_code(403);
    $errorTitle = 'Không có quyền truy cập';
    $errorMessage = 'Trang này chỉ dành cho quản trị viên.';
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'error.php';
    return;
}

$api = $config['api']['client'];
$token = Session::token();
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'role' => strtoupper(trim((string) ($_GET['role'] ?? ''))),
    'status' => strtoupper(trim((string) ($_GET['status'] ?? ''))),
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
];
$returnQuery = http_build_query(array_filter($filters, static fn ($value): bool => $value !== '' && $value !== 1));
$generalError = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
        Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        \Frontend\redirect('/admin/users' . ($returnQuery !== '' ? '?' . $returnQuery : ''));
    }

    $targetId = (string) ($_POST['userId'] ?? '');
    $payload = [];
    if (isset($_POST['status']) && is_string($_POST['status']) && $_POST['status'] !== '') {
        $payload['status'] = $_POST['status'];
    }
    if (isset($_POST['role']) && is_string($_POST['role']) && $_POST['role'] !== '') {
        $payload['role'] = $_POST['role'];
    }
    if (isset($_POST['reason']) && is_string($_POST['reason']) && trim($_POST['reason']) !== '') {
        $payload['reason'] = trim($_POST['reason']);
    }
    if (isset($_POST['cinemaId']) && is_string($_POST['cinemaId'])) {
        $payload['cinemaId'] = trim($_POST['cinemaId']) === '' ? null : trim($_POST['cinemaId']);
    }

    if (preg_match('/^[0-9a-f-]{36}$/i', $targetId) !== 1 || $payload === []) {
        Session::flash('error', 'Yêu cầu cập nhật không hợp lệ.');
        \Frontend\redirect('/admin/users' . ($returnQuery !== '' ? '?' . $returnQuery : ''));
    }

    $update = $api->patch('api/v1/admin/users/' . rawurlencode($targetId), $payload, $token);
    if ($update['ok']) {
        Session::flash('success', 'Đã cập nhật tài khoản.');
    } else {
        Session::flash('error', \Frontend\api_error_message($update, 'Không cập nhật được tài khoản.'));
    }
    \Frontend\redirect('/admin/users' . ($returnQuery !== '' ? '?' . $returnQuery : ''));
}

$result = $api->get('api/v1/admin/users', $filters, $token);
if ($result['status'] === 401) {
    Session::logout();
    Session::flash('warning', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
    \Frontend\redirect('/login');
}
if ($result['status'] === 403) {
    http_response_code(403);
    $errorTitle = 'Không có quyền truy cập';
    $errorMessage = 'Tài khoản hiện tại không có quyền quản trị người dùng.';
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'error.php';
    return;
}

$users = is_array($result['data']) ? $result['data'] : [];
$detail = null;
if (is_string($_GET['userId'] ?? null)) {
    $detailResult = $api->get('api/v1/admin/users/' . rawurlencode($_GET['userId']), [], $token);
    $detail = $detailResult['ok'] ? $detailResult['data'] : null;
    if (!$detailResult['ok']) {
        $generalError = \Frontend\api_error_message($detailResult);
    }
}
$meta = is_array($result['meta']) ? $result['meta'] : [];
$page = (int) ($meta['page'] ?? $filters['page']);
$totalPages = (int) ($meta['totalPages'] ?? 1);
$total = (int) ($meta['total'] ?? 0);
$generalError = $result['ok'] ? null : \Frontend\api_error_message($result, 'Không tải được danh sách người dùng.');

$buildQuery = static function (array $overrides) use ($filters): string {
    $query = array_filter(array_merge($filters, $overrides), static fn ($value): bool => $value !== '' && $value !== null && $value !== 1);
    $encoded = http_build_query($query);

    return \Frontend\app_url('/admin/users' . ($encoded !== '' ? '?' . $encoded : ''));
};
?>
<section class="page-section">
    <div class="container page-content">
        <div class="section-heading">
            <h1>Quản trị người dùng</h1>
            <p class="text-muted">Tổng cộng <?= $total ?> tài khoản. Chỉ quản trị viên mới truy cập được trang này qua API.</p>
        </div>

        <?php if ($generalError !== null): ?>
            <div class="alert alert-danger" role="alert"><?= \Frontend\e($generalError) ?></div>
        <?php endif; ?>
        <?php if (is_array($detail)): ?>
            <div class="panel panel-info"><div class="panel-heading">Chi tiết tài khoản</div>
                <div class="panel-body"><dl class="dl-horizontal">
                    <?php foreach (['id' => 'Mã tài khoản', 'fullName' => 'Họ tên', 'email' => 'Email', 'phone' => 'Điện thoại', 'role' => 'Vai trò', 'status' => 'Trạng thái', 'membershipTier' => 'Hạng thành viên', 'cinemaId' => 'Rạp phân công'] as $key => $label): ?>
                        <dt><?= \Frontend\e($label) ?></dt><dd><?= \Frontend\e($detail[$key] ?? '—') ?></dd>
                    <?php endforeach; ?>
                </dl></div>
            </div>
        <?php endif; ?>

        <form method="get" action="<?= \Frontend\app_url('/admin/users') ?>" class="well well-sm filter-form">
            <div class="row">
                <div class="col-sm-4">
                    <label class="sr-only" for="q">Tìm kiếm</label>
                    <input type="text" class="form-control" id="q" name="q" maxlength="100" placeholder="Email, họ tên hoặc số điện thoại" value="<?= \Frontend\e($filters['q']) ?>">
                </div>
                <div class="col-sm-3">
                    <label class="sr-only" for="role">Vai trò</label>
                    <select class="form-control" id="role" name="role">
                        <option value="">Mọi vai trò</option>
                        <?php foreach (['CUSTOMER', 'STAFF', 'ADMIN'] as $role): ?>
                            <option value="<?= $role ?>" <?= $filters['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-3">
                    <label class="sr-only" for="status">Trạng thái</label>
                    <select class="form-control" id="status" name="status">
                        <option value="">Mọi trạng thái</option>
                        <?php foreach (['ACTIVE', 'LOCKED'] as $status): ?>
                            <option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-2">
                    <button type="submit" class="btn btn-default btn-block">Lọc</button>
                </div>
            </div>
        </form>

        <?php if ($users === []): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">👥</div>
                <h3>Không có tài khoản phù hợp</h3>
                <p>Thử xóa bộ lọc hoặc dùng từ khóa khác.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover admin-users-table">
                    <thead>
                        <tr>
                            <th>Họ tên</th>
                            <th>Email</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Xác minh</th>
                            <th>Ngày tạo</th>
                            <th>Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><a href="<?= \Frontend\app_url('/admin/users') ?>?userId=<?= \Frontend\e($user['id'] ?? '') ?>"><?= \Frontend\e($user['fullName'] ?? '') ?></a><?php if (($user['phone'] ?? null) !== null): ?><br><small class="text-muted"><?= \Frontend\e($user['phone']) ?></small><?php endif; ?></td>
                            <td><?= \Frontend\e($user['email'] ?? '') ?></td>
                            <td><span class="label label-info"><?= \Frontend\e($user['role'] ?? '') ?></span></td>
                            <td><span class="label <?= ($user['status'] ?? '') === 'ACTIVE' ? 'label-success' : 'label-danger' ?>"><?= \Frontend\e($user['status'] ?? '') ?></span></td>
                            <td><?= !empty($user['emailVerified']) ? 'Có' : 'Chưa' ?></td>
                            <td><small><?= \Frontend\e(\Frontend\format_datetime($user['createdAt'] ?? null)) ?></small></td>
                            <td>
                                <form method="post" action="<?= \Frontend\app_url('/admin/users') ?>" class="admin-update-form" data-loading>
                                    <?= \Frontend\csrf_field() ?>
                                    <input type="hidden" name="userId" value="<?= \Frontend\e($user['id'] ?? '') ?>">
                                    <input type="hidden" name="returnQuery" value="<?= \Frontend\e($returnQuery) ?>">
                                    <div class="form-group">
                                        <select name="role" class="form-control input-sm" aria-label="Vai trò">
                                            <?php foreach (['CUSTOMER', 'STAFF', 'ADMIN'] as $role): ?>
                                                <option value="<?= $role ?>" <?= ($user['role'] ?? '') === $role ? 'selected' : '' ?>><?= $role ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <select name="status" class="form-control input-sm" aria-label="Trạng thái">
                                            <?php foreach (['ACTIVE', 'LOCKED'] as $status): ?>
                                                <option value="<?= $status ?>" <?= ($user['status'] ?? '') === $status ? 'selected' : '' ?>><?= $status ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <input type="text" name="reason" class="form-control input-sm" maxlength="500" placeholder="Lý do (không bắt buộc)">
                                    </div>
                                    <div class="form-group">
                                        <label class="sr-only" for="cinema-<?= \Frontend\e($user['id']) ?>">UUID rạp phân công cho nhân viên</label>
                                        <input id="cinema-<?= \Frontend\e($user['id']) ?>" name="cinemaId" class="form-control input-sm" value="<?= \Frontend\e($user['cinemaId'] ?? '') ?>" placeholder="UUID rạp (STAFF)">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-xs">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Phân trang người dùng">
                    <ul class="pager">
                        <li class="<?= $page <= 1 ? 'disabled' : '' ?>"><a href="<?= $page <= 1 ? '#' : \Frontend\e($buildQuery(['page' => $page - 1])) ?>">Trước</a></li>
                        <li class="disabled"><a href="#">Trang <?= $page ?> / <?= $totalPages ?></a></li>
                        <li class="<?= $page >= $totalPages ? 'disabled' : '' ?>"><a href="<?= $page >= $totalPages ? '#' : \Frontend\e($buildQuery(['page' => $page + 1])) ?>">Sau</a></li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
