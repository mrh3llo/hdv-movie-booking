<?php
$api = $config['api']['client'];
$nowShowing = $api->get('api/v1/movies', ['status' => 'NOW_SHOWING', 'pageSize' => 8]);
$comingSoon = $api->get('api/v1/movies', ['status' => 'COMING_SOON', 'pageSize' => 8]);
$cinemas = $api->get('api/v1/cinemas');
$moviesForBooking = $api->get('api/v1/movies', ['status' => 'NOW_SHOWING', 'pageSize' => 100]);
$nowMovies = is_array($nowShowing['data']) ? $nowShowing['data'] : [];
$soonMovies = is_array($comingSoon['data']) ? $comingSoon['data'] : [];
$cinemaItems = is_array($cinemas['data']) ? $cinemas['data'] : [];
$bookingMovies = is_array($moviesForBooking['data']) ? $moviesForBooking['data'] : [];
$apiFailures = array_values(array_filter(
    [$nowShowing, $comingSoon, $cinemas, $moviesForBooking],
    static fn (array $response): bool => !($response['ok'] ?? false)
));
$apiUnavailable = $apiFailures !== [];
$apiErrorMessage = $apiUnavailable
    ? \Frontend\api_error_message($apiFailures[0], 'Không tải được dữ liệu từ API.')
    : '';
?>
<section class="hero-cinema">
    <div class="container">
        <?php if ($apiUnavailable): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Không thể tải dữ liệu.</strong> <?= \Frontend\e($apiErrorMessage) ?>
            </div>
        <?php endif; ?>
        <p class="hero-kicker">Rạp chiếu cùng bạn</p>
        <h1>Trải nghiệm điện ảnh<br>trên màn hình lớn.</h1>
        <p class="lead">Chọn phim, rạp và suất chiếu; giữ ghế trong 10 phút rồi thanh toán mô phỏng an toàn.</p>
        <a class="btn btn-primary btn-lg" href="<?= \Frontend\app_url('/movies') ?>">Khám phá phim</a>
        <a class="btn btn-default btn-lg" href="<?= \Frontend\app_url('/cinemas') ?>">Tìm rạp</a>
    </div>
</section>

<div class="container">
    <form class="quick-booking" method="get" action="<?= \Frontend\app_url('/screenings') ?>">
        <div class="row">
            <div class="col-sm-4">
                <label for="quick-movie">Phim</label>
                <select class="form-control" id="quick-movie" name="movieId">
                    <option value="">Tất cả phim</option>
                    <?php foreach ($bookingMovies as $movie): ?>
                        <option value="<?= \Frontend\e((string) $movie['id']) ?>"><?= \Frontend\e((string) $movie['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label for="quick-cinema">Rạp</label>
                <select class="form-control" id="quick-cinema" name="cinemaId">
                    <option value="">Tất cả rạp</option>
                    <?php foreach ($cinemaItems as $cinema): ?>
                        <option value="<?= \Frontend\e((string) $cinema['id']) ?>"><?= \Frontend\e((string) $cinema['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-2">
                <label for="quick-date">Ngày</label>
                <input class="form-control" type="date" id="quick-date" name="date">
            </div>
            <div class="col-sm-2">
                <label>&nbsp;</label>
                <button class="btn btn-primary btn-block" type="submit">Tìm suất</button>
            </div>
        </div>
    </form>

    <section class="section-heading">
        <h2>Phim đang chiếu</h2>
    </section>
    <?php if ($nowMovies === []): ?>
        <div class="empty-state"><h3>Chưa có phim đang chiếu</h3><p>Dữ liệu sẽ hiển thị khi API có phim được công bố.</p></div>
    <?php else: ?>
        <div class="movie-grid">
            <?php foreach ($nowMovies as $movie): ?>
                <article class="movie-card">
                    <img class="movie-card__poster" src="<?= \Frontend\e(\Frontend\poster_url($movie['posterUrl'] ?? null)) ?>" alt="Poster phim <?= \Frontend\e((string) $movie['title']) ?>">
                    <div class="movie-card__body">
                        <h3 class="movie-card__title"><?= \Frontend\e((string) $movie['title']) ?></h3>
                        <p class="movie-card__meta"><?= \Frontend\e((string) ($movie['ageRating'] ?? '')) ?> · <?= \Frontend\e((string) ($movie['format'] ?? '')) ?> · <?= \Frontend\e((string) ($movie['durationMinutes'] ?? '')) ?> phút</p>
                        <a class="btn btn-primary btn-block" href="<?= \Frontend\app_url('/movie') ?>?id=<?= rawurlencode((string) $movie['id']) ?>">Xem chi tiết</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="section-heading">
        <h2>Phim sắp chiếu</h2>
    </section>
    <?php if ($soonMovies === []): ?>
        <div class="empty-state"><h3>Chưa có lịch phim sắp chiếu</h3></div>
    <?php else: ?>
        <div class="movie-grid">
            <?php foreach ($soonMovies as $movie): ?>
                <article class="movie-card">
                    <img class="movie-card__poster" src="<?= \Frontend\e(\Frontend\poster_url($movie['posterUrl'] ?? null)) ?>" alt="Poster phim <?= \Frontend\e((string) $movie['title']) ?>">
                    <div class="movie-card__body">
                        <h3 class="movie-card__title"><?= \Frontend\e((string) $movie['title']) ?></h3>
                        <p class="movie-card__meta"><?= \Frontend\e((string) ($movie['releaseDate'] ?? '')) ?> · <?= \Frontend\e((string) ($movie['durationMinutes'] ?? '')) ?> phút</p>
                        <a class="btn btn-default btn-block" href="<?= \Frontend\app_url('/movie') ?>?id=<?= rawurlencode((string) $movie['id']) ?>">Xem chi tiết</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="section-heading">
        <h2>Hệ thống rạp</h2>
    </section>
    <?php if ($cinemaItems === []): ?>
        <div class="empty-state"><h3>Chưa có rạp được công bố</h3></div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($cinemaItems as $cinema): ?>
                <div class="col-sm-6">
                    <article class="cinema-card">
                        <h3><?= \Frontend\e((string) $cinema['name']) ?></h3>
                        <p class="text-muted"><?= \Frontend\e((string) ($cinema['province_name'] ?? '')) ?></p>
                        <p><?= \Frontend\e((string) ($cinema['address'] ?? '')) ?></p>
                        <a class="btn btn-primary" href="<?= \Frontend\app_url('/cinema') ?>?id=<?= rawurlencode((string) $cinema['id']) ?>">Xem rạp</a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
