<?php
use Frontend\Session;
$token = Session::token();
$response = $token !== null ? $config['api']['client']->get('api/v1/me/bookings', [], $token) : null;
$items = is_array($response['data'] ?? null) ? $response['data'] : [];
?>
<div class="container page-content">
    <h1>Lịch sử đặt vé</h1>
    <?php if ($items === []): ?>
        <div class="empty-state"><h3>Chưa có đơn đặt vé</h3></div>
    <?php else: ?>
        <?php foreach ($items as $booking): ?>
            <div class="panel panel-default">
                <div class="panel-heading"><strong><?= \Frontend\e((string) $booking['code']) ?></strong></div>
                <div class="panel-body">
                    <p><?= \Frontend\e((string) $booking['movie_title']) ?> — <?= \Frontend\e((string) $booking['cinema_name']) ?></p>
                    <p>Suất: <?= \Frontend\e((string) $booking['starts_at']) ?></p>
                    <p>Tổng: <?= number_format((int) $booking['total_amount'], 0, ',', '.') ?> đ</p>
                    <span class="label label-info"><?= \Frontend\e((string) $booking['status']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
