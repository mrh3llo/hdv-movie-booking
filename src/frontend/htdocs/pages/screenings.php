<?php
$api = $config['api']['client'];
$movieId = isset($_GET['movieId']) ? (string) $_GET['movieId'] : '';
$cinemaId = isset($_GET['cinemaId']) ? (string) $_GET['cinemaId'] : '';
$date = isset($_GET['date']) ? (string) $_GET['date'] : '';
$movies = $api->get('api/v1/movies', ['pageSize' => 100]);
$cinemas = $api->get('api/v1/cinemas');
$screenings = $api->get('api/v1/screenings', array_filter([
    'movieId' => $movieId,
    'cinemaId' => $cinemaId,
    'date' => $date,
]));
$apiFailures = array_values(array_filter(
    [$movies, $cinemas, $screenings],
    static fn (array $response): bool => !($response['ok'] ?? false)
));
?>
<div class="container page-content">
    <h1>Suất chiếu</h1>
    <form method="get" action="<?= \Frontend\app_url('/screenings') ?>" class="well well-sm">
        <div class="row">
            <div class="col-sm-4">
                <label for="movieId">Phim</label>
                <select class="form-control" id="movieId" name="movieId">
                    <option value="">Tất cả phim</option>
                    <?php foreach (is_array($movies['data']) ? $movies['data'] : [] as $movie): ?>
                        <option value="<?= \Frontend\e((string) $movie['id']) ?>" <?= $movieId === (string) $movie['id'] ? 'selected' : '' ?>><?= \Frontend\e((string) $movie['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label for="cinemaId">Rạp</label>
                <select class="form-control" id="cinemaId" name="cinemaId">
                    <option value="">Tất cả rạp</option>
                    <?php foreach (is_array($cinemas['data']) ? $cinemas['data'] : [] as $cinema): ?>
                        <option value="<?= \Frontend\e((string) $cinema['id']) ?>" <?= $cinemaId === (string) $cinema['id'] ? 'selected' : '' ?>><?= \Frontend\e((string) $cinema['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4"><label for="date">Ngày</label><input type="date" class="form-control" id="date" name="date" value="<?= \Frontend\e($date) ?>"></div>
        </div>
        <button class="btn btn-primary" type="submit">Lọc</button>
    </form>
    <?php if ($apiFailures !== []): ?>
        <div class="alert alert-danger" role="alert"><?= \Frontend\e(\Frontend\api_error_message($apiFailures[0], 'Không tải được dữ liệu suất chiếu.')) ?></div>
    <?php elseif (($screenings['data'] ?? []) === []): ?>
        <div class="empty-state"><h3>Không có suất chiếu</h3><p>Hãy chọn phim/rạp/ngày khác.</p></div>
    <?php else: ?>
        <div>
            <?php foreach ($screenings['data'] as $screening): ?>
                <article class="screening-card">
                    <h3><?= \Frontend\e((string) $screening['movie_title']) ?></h3>
                    <p><?= \Frontend\e((string) $screening['cinema_name']) ?> — <?= \Frontend\e((string) $screening['auditorium_name']) ?></p>
                    <p><strong><?= \Frontend\e(\Frontend\format_datetime((string) $screening['starts_at'])) ?></strong> · <?= \Frontend\e((string) $screening['format']) ?> · từ <?= \Frontend\e(\Frontend\format_money((int) $screening['base_price'])) ?></p>
                    <a class="screening-time" href="<?= \Frontend\app_url('/seat-selection') ?>?screeningId=<?= rawurlencode((string) $screening['id']) ?>"><?= \Frontend\e(substr((string) $screening['starts_at'], 11, 5)) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
