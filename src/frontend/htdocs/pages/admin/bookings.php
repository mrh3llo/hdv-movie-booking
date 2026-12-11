<?php
use Frontend\Session;

$token = Session::token();
$api = $config['api']['client'];
$bookings = $token !== null ? $api->get('api/v1/admin/bookings', [], $token) : null;
$tickets = $token !== null ? $api->get('api/v1/admin/tickets', [], $token) : null;
?>
<div class="container page-content">
    <h1>Quản trị đơn đặt vé và vé điện tử</h1>
    <div class="row">
        <div class="col-md-7">
            <h2>Đơn đặt vé</h2>
            <?php foreach (is_array($bookings['data'] ?? null) ? $bookings['data'] : [] as $booking): ?>
                <div class="panel panel-default">
                    <div class="panel-heading"><strong><?= \Frontend\e((string) $booking['code']) ?></strong></div>
                    <div class="panel-body">
                        <?= \Frontend\e((string) $booking['movie_title']) ?> · <?= \Frontend\e((string) $booking['status']) ?>
                        <br><?= number_format((int) $booking['total_amount'], 0, ',', '.') ?> đ
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="col-md-5">
            <h2>Vé điện tử</h2>
            <?php foreach (is_array($tickets['data'] ?? null) ? $tickets['data'] : [] as $ticket): ?>
                <div class="panel panel-primary">
                    <div class="panel-heading"><strong><?= \Frontend\e((string) $ticket['code']) ?></strong></div>
                    <div class="panel-body">
                        <?= \Frontend\e((string) $ticket['movie_title']) ?> ·
                        Ghế <?= \Frontend\e((string) $ticket['row_label']) ?><?= \Frontend\e((string) $ticket['seat_number']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
