<?php
$api = $config['api']['client'];
$movieId = isset($_GET['movieId']) ? (string) $_GET['movieId'] : '';
$cinemaId = isset($_GET['cinemaId']) ? (string) $_GET['cinemaId'] : '';
$date = isset($_GET['date']) ? (string) $_GET['date'] : '';
$screenings = $api->get('api/v1/screenings', array_filter([
    'movieId' => $movieId,
    'cinemaId' => $cinemaId,
    'date' => $date,
]));
?>
<div class="container page-content">
    <h1>Suất chiếu</h1>
    <form method="get" action="/screenings" class="well well-sm">
        <div class="row">
            <div class="col-sm-4"><label for="movieId">ID phim</label><input class="form-control" id="movieId" name="movieId" value="<?= \Frontend\e($movieId) ?>"></div>
            <div class="col-sm-4"><label for="cinemaId">ID rạp</label><input class="form-control" id="cinemaId" name="cinemaId" value="<?= \Frontend\e($cinemaId) ?>"></div>
            <div class="col-sm-4"><label for="date">Ngày</label><input type="date" class="form-control" id="date" name="date" value="<?= \Frontend\e($date) ?>"></div>
        </div>
        <button class="btn btn-primary" type="submit">Lọc</button>
    </form>
    <?php if (($screenings['data'] ?? []) === []): ?>
        <div class="empty-state"><h3>Không có suất chiếu</h3><p>Hãy chọn phim/rạp/ngày khác.</p></div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($screenings['data'] as $screening): ?>
                <div class="list-group-item">
                    <h3 class="list-group-item-heading"><?= \Frontend\e((string) $screening['movie_title']) ?></h3>
                    <p><?= \Frontend\e((string) $screening['cinema_name']) ?> — <?= \Frontend\e((string) $screening['auditorium_name']) ?></p>
                    <p><strong><?= \Frontend\e((string) $screening['starts_at']) ?></strong> · <?= \Frontend\e((string) $screening['format']) ?> · <?= number_format((int) $screening['base_price'], 0, ',', '.') ?> đ</p>
                    <a class="btn btn-primary" href="/seat-selection?screeningId=<?= rawurlencode((string) $screening['id']) ?>">Chọn ghế</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
