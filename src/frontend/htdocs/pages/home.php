<?php
/**
 * @var array<string, mixed> $config
 */

$api = $config['api']['client'];
$health = $api->get('health');
$info = $api->get('api/v1');

$healthData = is_array($health['data']) ? $health['data'] : [];
$healthOk = $health['ok'] && ($healthData['status'] ?? null) === 'ok';
$databaseOk = ($healthData['database']['status'] ?? null) === 'ok';
$healthError = $health['error']['message'] ?? 'Không kết nối được API.';

$infoData = is_array($info['data']) ? $info['data'] : [];
$apiBase = rtrim((string) $config['api']['base_url'], '/');
$moviesResponse = $api->get('api/v1/movies', ['status' => 'NOW_SHOWING', 'pageSize' => 6]);
$movies = is_array($moviesResponse['data']) ? $moviesResponse['data'] : [];
?>
<section class="hero">
    <div class="container">
        <div class="row">
            <div class="col-md-8">
                <p class="hero-kicker">Phase 01 — Nền tảng dự án và CSDL</p>
                <h1>Đặt vé xem phim,<br><span>đơn giản và rõ ràng.</span></h1>
                <p class="lead">
                    Website PHP sử dụng Bootstrap 3, gọi RESTful API PHP 8.2 và PostgreSQL.
                    Phase 01 tập trung vào nền tảng: cấu hình, migration, seed và kiểm tra sức khỏe hệ thống.
                </p>
                <p>
                    <a class="btn btn-primary btn-lg" href="#platform-status">Xem trạng thái nền tảng</a>
                    <a class="btn btn-default btn-lg" href="#catalog">Danh mục phim</a>
                </p>
            </div>
            <div class="col-md-4 hidden-sm hidden-xs">
                <div class="hero-card">
                    <div class="hero-card-label">API health</div>
                    <div class="hero-card-value <?= $healthOk ? 'is-ok' : 'is-down' ?>">
                        <?= $healthOk ? 'Đang hoạt động' : 'Cần kiểm tra' ?>
                    </div>
                    <div class="hero-card-meta">
                        Database: <?= $databaseOk ? 'kết nối tốt' : 'chưa kết nối' ?><br>
                        API: <?= \Frontend\e($apiBase) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container page-content">
    <?php if (!$health['ok']): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Không đọc được trạng thái API.</strong>
            <?= \Frontend\e($healthError) ?>
            Kiểm tra API đang chạy tại <code><?= \Frontend\e($apiBase) ?></code>.
        </div>
    <?php endif; ?>

    <section id="platform-status" class="section-block">
        <div class="row">
            <div class="col-md-7">
                <div class="panel <?= $healthOk ? 'panel-success' : 'panel-danger' ?>" id="health-panel" data-health-url="/api.php?path=health">
                    <div class="panel-heading">
                        <div class="pull-right">
                            <button type="button" class="btn btn-default btn-xs" id="health-refresh">Kiểm tra lại</button>
                        </div>
                        <h2 class="panel-title">Trạng thái nền tảng</h2>
                    </div>
                    <div class="panel-body">
                        <div id="health-loading" class="text-muted hide">
                            <span class="spinner" aria-hidden="true"></span> Đang kiểm tra API...
                        </div>
                        <div id="health-error" class="alert alert-danger hide" role="alert"></div>

                        <dl class="dl-horizontal status-list">
                            <dt>API</dt>
                            <dd><span id="health-status" class="status-dot <?= $healthOk ? 'is-ok' : 'is-down' ?>"></span><span id="health-status-text"><?= $healthOk ? 'Hoạt động' : 'Không xác định' ?></span></dd>

                            <dt>Database</dt>
                            <dd><span id="health-database" class="status-dot <?= $databaseOk ? 'is-ok' : 'is-down' ?>"></span><span id="health-database-text"><?= $databaseOk ? 'Kết nối tốt' : 'Chưa kết nối' ?></span></dd>

                            <dt>Môi trường</dt>
                            <dd><span id="health-environment"><?= \Frontend\e($healthData['environment'] ?? $config['app']['environment']) ?></span></dd>

                            <dt>Phiên bản API</dt>
                            <dd><span id="health-version"><?= \Frontend\e($healthData['version'] ?? $infoData['version'] ?? '—') ?></span></dd>

                            <dt>Giờ máy chủ</dt>
                            <dd><span id="health-time"><?= \Frontend\e($healthData['time'] ?? '—') ?></span></dd>
                        </dl>

                        <p class="text-muted small no-margin">
                            Health check gọi <code>GET /health</code> và kiểm tra kết nối PostgreSQL. Không có thông tin bí mật trong phản hồi.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h2 class="panel-title">API đang cung cấp</h2>
                    </div>
                    <div class="panel-body">
                        <ul class="api-list">
                            <li>
                                <code>GET /health</code>
                                <span class="text-muted">Kiểm tra dịch vụ và CSDL</span>
                                <a href="<?= \Frontend\e($apiBase . '/health') ?>" target="_blank" rel="noopener">Mở</a>
                            </li>
                            <li>
                                <code>GET /api/v1</code>
                                <span class="text-muted">Thông tin phiên bản API</span>
                                <a href="<?= \Frontend\e($apiBase . '/api/v1') ?>" target="_blank" rel="noopener">Mở</a>
                            </li>
                        </ul>
                        <p class="text-muted small no-margin">
                            Các endpoint phim, rạp, suất chiếu và đặt vé sẽ được bổ sung theo roadmap Phase 02–05.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="catalog" class="section-block">
        <div class="section-heading">
            <h2>Phim đang chiếu</h2>
            <p class="text-muted">Dữ liệu được lấy trực tiếp từ RESTful API.</p>
        </div>
        <?php if ($movies === []): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">🎬</div>
                <h3>Chưa có phim đang chiếu</h3>
                <p>Danh sách sẽ được cập nhật khi quản trị xuất bản lịch chiếu và phim.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($movies as $movie): ?>
                    <div class="col-sm-6 col-md-4">
                        <div class="panel panel-default movie-card">
                            <div class="panel-body">
                                <h3><?= \Frontend\e((string) ($movie['title'] ?? '')) ?></h3>
                                <p class="text-muted"><?= \Frontend\e((string) ($movie['ageRating'] ?? '')) ?> · <?= \Frontend\e((string) ($movie['format'] ?? '')) ?></p>
                                <p><?= \Frontend\e(mb_strimwidth((string) ($movie['synopsis'] ?? ''), 0, 100, '...')) ?></p>
                                <a class="btn btn-primary" href="/movie?id=<?= rawurlencode((string) $movie['id']) ?>">Xem chi tiết</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section-block">
        <div class="row">
            <div class="col-sm-4">
                <div class="info-tile">
                    <div class="info-tile-icon">01</div>
                    <h3>Nền tảng ổn định</h3>
                    <p>Router, JSON envelope, xử lý lỗi tập trung, logging và health check đã hoạt động.</p>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="info-tile">
                    <div class="info-tile-icon">02</div>
                    <h3>CSDL có kiểm chứng</h3>
                    <p>Migration forward-only, khóa ngoại, unique, check và exclusion constraint chống trùng lịch.</p>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="info-tile">
                    <div class="info-tile-icon">03</div>
                    <h3>Không lộ bí mật</h3>
                    <p>Website chỉ gọi API. Credential nằm trong biến môi trường, không xuất hiện trong giao diện hay log.</p>
                </div>
            </div>
        </div>
    </section>
</div>
