<?php
$id = isset($_GET['id']) ? (string) $_GET['id'] : '';
$result = $id !== '' ? $config['api']['client']->get('api/v1/cinemas/' . rawurlencode($id)) : null;
$cinema = is_array($result['data'] ?? null) ? $result['data'] : null;
?>
<div class="container page-content">
    <?php if ($cinema === null): ?>
        <div class="empty-state"><h1>Không tìm thấy rạp</h1><p>Rạp có thể đã ngừng hoạt động hoặc ID không hợp lệ.</p></div>
    <?php else: ?>
        <div class="section-heading">
            <h1><?= \Frontend\e((string) $cinema['name']) ?></h1>
            <p class="text-muted"><?= \Frontend\e((string) ($cinema['province_name'] ?? '')) ?></p>
        </div>
        <div class="row">
            <div class="col-md-8">
                <article class="cinema-card">
                    <h2>Thông tin rạp</h2>
                    <p><?= \Frontend\e((string) ($cinema['description'] ?? '')) ?></p>
                    <p><strong>Địa chỉ:</strong> <?= \Frontend\e((string) ($cinema['address'] ?? '')) ?></p>
                    <p><strong>Điện thoại:</strong> <?= \Frontend\e((string) ($cinema['phone'] ?? '—')) ?></p>
                    <h3>Phòng chiếu</h3>
                    <?php if (($cinema['auditoriums'] ?? []) === []): ?>
                        <p class="text-muted">Chưa có phòng chiếu được công bố.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($cinema['auditoriums'] as $auditorium): ?>
                                <li><?= \Frontend\e((string) $auditorium['name']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
                <?php if (($cinema['policies'] ?? []) !== []): ?>
                    <article class="cinema-card">
                        <h2>Quy định rạp</h2>
                        <?php foreach ($cinema['policies'] as $policy): ?>
                            <section>
                                <h3><?= \Frontend\e((string) $policy['title']) ?></h3>
                                <p><?= \Frontend\e((string) $policy['content']) ?></p>
                            </section>
                        <?php endforeach; ?>
                    </article>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <a class="btn btn-primary btn-lg btn-block" href="<?= \Frontend\app_url('/screenings') ?>?cinemaId=<?= rawurlencode((string) $cinema['id']) ?>">Xem suất chiếu</a>
            </div>
        </div>
    <?php endif; ?>
</div>
