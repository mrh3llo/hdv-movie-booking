<?php
$id = isset($_GET['id']) ? (string) $_GET['id'] : '';
$response = $id !== '' ? $config['api']['client']->get('api/v1/movies/' . rawurlencode($id)) : null;
$movie = is_array($response['data'] ?? null) ? $response['data'] : null;
?>
<div class="container page-content">
    <?php if ($movie === null): ?>
        <div class="alert alert-warning">Không tìm thấy phim.</div>
    <?php else: ?>
        <div class="row">
            <div class="col-sm-4">
                <img class="movie-card__poster" src="<?= \Frontend\e(\Frontend\poster_url($movie['posterUrl'] ?? null)) ?>" alt="Poster phim <?= \Frontend\e((string) $movie['title']) ?>">
            </div>
            <div class="col-sm-5">
                <h1><?= \Frontend\e((string) $movie['title']) ?></h1>
                <p class="lead"><?= \Frontend\e((string) ($movie['synopsis'] ?? '')) ?></p>
                <dl class="dl-horizontal">
                    <dt>Thời lượng</dt><dd><?= \Frontend\e((string) ($movie['durationMinutes'] ?? '')) ?> phút</dd>
                    <dt>Phân loại</dt><dd><?= \Frontend\e((string) ($movie['ageRating'] ?? '')) ?></dd>
                    <dt>Định dạng</dt><dd><?= \Frontend\e((string) ($movie['format'] ?? '')) ?></dd>
                    <dt>Ngôn ngữ</dt><dd><?= \Frontend\e((string) ($movie['language'] ?? '')) ?></dd>
                </dl>
            </div>
            <div class="col-sm-3">
                <a class="btn btn-primary btn-lg btn-block" href="<?= \Frontend\app_url('/screenings') ?>?movieId=<?= rawurlencode((string) $movie['id']) ?>">Chọn suất chiếu</a>
            </div>
        </div>
    <?php endif; ?>
</div>
