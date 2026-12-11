<?php
/**
 * @var array<string, mixed> $config
 */

$api = $config['api']['client'];
$result = $api->get('api/v1/provinces');
$provinces = is_array($result['data']) ? $result['data'] : [];
$total = (int) ($result['meta']['total'] ?? count($provinces));
$error = $result['ok'] ? null : \Frontend\api_error_message($result, 'Không tải được danh mục tỉnh/thành.');
?>
<section class="page-section">
    <div class="container page-content">
        <div class="section-heading">
            <h1>Danh mục tỉnh/thành</h1>
            <p class="text-muted">Đồng bộ từ Vietnam Provinces Open API v2. Hiện có <?= $total ?> đơn vị hành chính cấp tỉnh đang hoạt động.</p>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= \Frontend\e($error) ?></div>
        <?php endif; ?>

        <?php if ($provinces === []): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">🗺</div>
                <h3>Chưa có dữ liệu tỉnh/thành</h3>
                <p>Quản trị viên cần chạy đồng bộ danh mục tỉnh/thành trước khi sử dụng.</p>
            </div>
        <?php else: ?>
            <div class="row province-grid">
                <?php foreach ($provinces as $province): ?>
                    <div class="col-sm-6 col-md-4">
                        <div class="province-card">
                            <div class="province-code"><?= \Frontend\e($province['externalCode'] ?? $province['code'] ?? '') ?></div>
                            <h3><?= \Frontend\e($province['name'] ?? '') ?></h3>
                            <p class="text-muted"><?= \Frontend\e($province['divisionType'] ?? '') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
