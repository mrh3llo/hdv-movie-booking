<?php
use Frontend\Session;

$token = Session::token();
$api = $config['api']['client'];
$bookings = $token !== null ? $api->get('api/v1/admin/bookings', [], $token) : null;
$tickets = $token !== null ? $api->get('api/v1/admin/tickets', [], $token) : null;
?>
<section class="page-section">
<div class="container-fluid">
    <h1>Quản trị đơn đặt vé và vé điện tử</h1>
    <div class="row">
        <div class="col-md-7">
            <h2>Đơn đặt vé</h2>
            <?php foreach (is_array($bookings['data'] ?? null) ? $bookings['data'] : [] as $booking): ?>
                <article class="cinema-card">
                    <h3><?= \Frontend\e((string) $booking['code']) ?></h3>
                    <p><?= \Frontend\e((string) $booking['movie_title']) ?> · <?= \Frontend\e((string) $booking['status']) ?></p>
                    <p><?= number_format((int) $booking['total_amount'], 0, ',', '.') ?> đ</p>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="col-md-5">
            <h2>Vé điện tử</h2>
            <?php foreach (is_array($tickets['data'] ?? null) ? $tickets['data'] : [] as $ticket): ?>
                <article class="ticket-card">
                    <h3 class="ticket-card__code"><?= \Frontend\e((string) $ticket['code']) ?></h3>
                    <p><?= \Frontend\e((string) $ticket['movie_title']) ?> · Ghế <?= \Frontend\e((string) $ticket['row_label']) ?><?= \Frontend\e((string) $ticket['seat_number']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        </section>
    </div>
</div>
