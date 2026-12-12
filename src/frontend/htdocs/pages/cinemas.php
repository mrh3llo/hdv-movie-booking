<?php
$api = $config['api']['client'];
$provinceId = isset($_GET['provinceId']) ? (string) $_GET['provinceId'] : '';
$provinces = $api->get('api/v1/provinces');
$cinemas = $api->get('api/v1/cinemas', array_filter(['provinceId' => $provinceId]));
$apiFailures = array_values(array_filter(
    [$provinces, $cinemas],
    static fn (array $response): bool => !($response['ok'] ?? false)
));
?>
<div class="container page-content">
    <h1>Rạp chiếu</h1>
    <form method="get" action="<?= \Frontend\app_url('/cinemas') ?>" class="well well-sm">
        <label for="provinceId">Tỉnh/thành</label>
        <select class="form-control" id="provinceId" name="provinceId">
            <option value="">Tất cả</option>
            <?php foreach (is_array($provinces['data']) ? $provinces['data'] : [] as $province): ?>
                <option value="<?= \Frontend\e((string) $province['id']) ?>" <?= $provinceId === (string) $province['id'] ? 'selected' : '' ?>><?= \Frontend\e((string) $province['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Lọc rạp</button>
    </form>
    <?php if ($apiFailures !== []): ?>
        <div class="alert alert-danger" role="alert"><?= \Frontend\e(\Frontend\api_error_message($apiFailures[0], 'Không tải được dữ liệu rạp.')) ?></div>
    <?php elseif (($cinemas['data'] ?? []) === []): ?>
        <div class="empty-state"><h3>Chưa có rạp phù hợp</h3></div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($cinemas['data'] as $cinema): ?>
                <div class="col-sm-6">
                    <article class="cinema-card">
                    <h2 class="panel-title"><?= \Frontend\e((string) $cinema['name']) ?></h2>
                            <p><?= \Frontend\e((string) $cinema['address']) ?></p>
                            <p class="text-muted"><?= \Frontend\e((string) ($cinema['province_name'] ?? '')) ?></p>
                    <a class="btn btn-default" href="<?= \Frontend\app_url('/cinema') ?>?id=<?= rawurlencode((string) $cinema['id']) ?>">Chi tiết rạp</a>
                    <a class="btn btn-primary" href="<?= \Frontend\app_url('/screenings') ?>?cinemaId=<?= rawurlencode((string) $cinema['id']) ?>">Xem suất chiếu</a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
