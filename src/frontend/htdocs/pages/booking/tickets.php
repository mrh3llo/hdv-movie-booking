<?php
use Frontend\Session;
$token = Session::token();
$response = $token !== null ? $config['api']['client']->get('api/v1/me/tickets', [], $token) : null;
$items = is_array($response['data'] ?? null) ? $response['data'] : [];
?>
<div class="container page-content">
    <h1>Vé điện tử</h1>
    <?php if ($items === []): ?>
        <div class="empty-state"><h3>Chưa có vé điện tử</h3></div>
    <?php else: ?>
        <?php foreach ($items as $ticket): ?>
            <div class="panel panel-primary">
                <div class="panel-heading"><strong><?= \Frontend\e((string) $ticket['code']) ?></strong></div>
                <div class="panel-body">
                    <p><strong><?= \Frontend\e((string) $ticket['movie_title']) ?></strong></p>
                    <p><?= \Frontend\e((string) $ticket['cinema_name']) ?> — <?= \Frontend\e((string) $ticket['auditorium_name']) ?></p>
                    <p>Suất: <?= \Frontend\e((string) $ticket['starts_at']) ?></p>
                    <p>Ghế: <?= \Frontend\e((string) $ticket['row_label']) ?><?= \Frontend\e((string) $ticket['seat_number']) ?></p>
                    <span class="label label-success"><?= \Frontend\e((string) $ticket['status']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
