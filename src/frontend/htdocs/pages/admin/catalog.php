<?php
use Frontend\Session;

$token = Session::token();
$api = $config['api']['client'];
$movies = $token !== null ? $api->get('api/v1/admin/movies', [], $token) : null;
$cinemas = $token !== null ? $api->get('api/v1/admin/cinemas', [], $token) : null;
$screenings = $token !== null ? $api->get('api/v1/admin/screenings', [], $token) : null;
$policies = $token !== null ? $api->get('api/v1/admin/policies', [], $token) : null;
?>
<section class="page-section">
<div class="container-fluid">
    <h1>Quản trị danh mục và suất chiếu</h1>
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><h2 class="panel-title">Phim</h2></div>
                <div class="panel-body">
                    <?php if (($movies['data']['items'] ?? []) === [] && is_array($movies['data'] ?? null)): ?>
                        <div class="empty-state"><p>Chưa có phim.</p></div>
                    <?php else: ?>
                        <?php foreach (($movies['data']['items'] ?? []) as $movie): ?>
                            <p><strong><?= \Frontend\e((string) $movie['title']) ?></strong> — <?= \Frontend\e((string) $movie['status']) ?></p>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <p class="text-muted small">Tạo/cập nhật phim qua API quản trị.</p>
                </div>
                </section>
                </section>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><h2 class="panel-title">Rạp</h2></div>
                <div class="panel-body">
                    <?php foreach (is_array($cinemas['data'] ?? null) ? $cinemas['data'] : [] as $cinema): ?>
                        <p><?= \Frontend\e((string) $cinema['name']) ?> — <?= \Frontend\e((string) ($cinema['province_name'] ?? '')) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><h2 class="panel-title">Suất chiếu</h2></div>
                <div class="panel-body">
                    <?php foreach (is_array($screenings['data'] ?? null) ? $screenings['data'] : [] as $screening): ?>
                        <p><?= \Frontend\e((string) $screening['movie_title']) ?> — <?= \Frontend\e((string) $screening['auditorium_name']) ?> — <?= \Frontend\e((string) $screening['starts_at']) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><h2 class="panel-title">Quy định rạp</h2></div>
                <div class="panel-body">
                    <?php foreach (is_array($policies['data'] ?? null) ? $policies['data'] : [] as $policy): ?>
                        <p><?= \Frontend\e((string) $policy['title']) ?> — <?= \Frontend\e((string) $policy['category']) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
