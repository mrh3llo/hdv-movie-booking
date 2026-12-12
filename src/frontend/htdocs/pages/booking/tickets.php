<?php
use Frontend\Session;
$token = Session::token();
$response = $token !== null ? $config['api']['client']->get('api/v1/me/tickets', [], $token) : null;
$items = is_array($response['data'] ?? null) ? $response['data'] : [];
?>
<div class="container page-content">
    <ol class="booking-stepper" aria-label="Tiến trình đặt vé">
        <li><span class="step-dot">1</span><br>Suất chiếu</li>
        <li><span class="step-dot">2</span><br>Ghế</li>
        <li><span class="step-dot">3</span><br>Thanh toán</li>
        <li class="is-active"><span class="step-dot">4</span><br>Vé</li>
    </ol>
    <h1>Vé điện tử</h1>
    <?php if ($items === []): ?>
        <div class="empty-state"><h3>Chưa có vé điện tử</h3></div>
    <?php else: ?>
        <?php foreach ($items as $ticket): ?>
            <article class="ticket-card">
                <div class="ticket-card__code"><?= \Frontend\e((string) $ticket['code']) ?></div>
                <div>
                    <p><strong><?= \Frontend\e((string) $ticket['movie_title']) ?></strong></p>
                    <p><?= \Frontend\e((string) $ticket['cinema_name']) ?> — <?= \Frontend\e((string) $ticket['auditorium_name']) ?></p>
                    <p>Suất: <?= \Frontend\e((string) $ticket['starts_at']) ?></p>
                    <p>Ghế: <?= \Frontend\e((string) $ticket['row_label']) ?><?= \Frontend\e((string) $ticket['seat_number']) ?></p>
                    <span class="label label-success"><?= \Frontend\e((string) $ticket['status']) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
