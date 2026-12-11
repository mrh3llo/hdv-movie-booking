<?php
$api = $config['api']['client'];
$provinceId = isset($_GET['provinceId']) ? (string) $_GET['provinceId'] : '';
$provinces = $api->get('api/v1/provinces');
$cinemas = $api->get('api/v1/cinemas', array_filter(['provinceId' => $provinceId]));
?>
<div class="container page-content">
    <h1>Rạp chiếu</h1>
    <form method="get" action="/cinemas" class="well well-sm">
        <label for="provinceId">Tỉnh/thành</label>
        <select class="form-control" id="provinceId" name="provinceId">
            <option value="">Tất cả</option>
            <?php foreach (is_array($provinces['data']) ? $provinces['data'] : [] as $province): ?>
                <option value="<?= \Frontend\e((string) $province['id']) ?>" <?= $provinceId === (string) $province['id'] ? 'selected' : '' ?>><?= \Frontend\e((string) $province['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Lọc rạp</button>
    </form>
    <?php if (($cinemas['data'] ?? []) === []): ?>
        <div class="empty-state"><h3>Chưa có rạp phù hợp</h3></div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($cinemas['data'] as $cinema): ?>
                <div class="col-sm-6">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h2 class="panel-title"><?= \Frontend\e((string) $cinema['name']) ?></h2></div>
                        <div class="panel-body">
                            <p><?= \Frontend\e((string) $cinema['address']) ?></p>
                            <p class="text-muted"><?= \Frontend\e((string) ($cinema['province_name'] ?? '')) ?></p>
                            <a class="btn btn-default" href="/screenings?cinemaId=<?= rawurlencode((string) $cinema['id']) ?>">Xem suất chiếu</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
