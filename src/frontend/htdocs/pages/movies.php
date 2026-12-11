<?php
$api = $config['api']['client'];
$status = isset($_GET['status']) ? (string) $_GET['status'] : 'NOW_SHOWING';
$search = isset($_GET['search']) ? (string) $_GET['search'] : '';
$genreId = isset($_GET['genreId']) ? (string) $_GET['genreId'] : '';
$movies = $api->get('api/v1/movies', array_filter([
    'status' => in_array($status, ['NOW_SHOWING', 'COMING_SOON', 'ENDED'], true) ? $status : 'NOW_SHOWING',
    'search' => $search,
    'genreId' => $genreId,
    'pageSize' => 24,
], static fn ($value): bool => $value !== '' && $value !== null));
$genres = $api->get('api/v1/genres');
?>
<div class="container page-content">
    <div class="section-heading">
        <h1>Phim</h1>
        <p class="text-muted">Tìm kiếm, lọc thể loại và xem chi tiết phim.</p>
    </div>
    <form method="get" action="/movies" class="well well-sm">
        <?= \Frontend\csrf_field() ?>
        <div class="row">
            <div class="col-sm-4">
                <label for="status">Trạng thái</label>
                <select class="form-control" id="status" name="status">
                    <option value="NOW_SHOWING" <?= $status === 'NOW_SHOWING' ? 'selected' : '' ?>>Đang chiếu</option>
                    <option value="COMING_SOON" <?= $status === 'COMING_SOON' ? 'selected' : '' ?>>Sắp chiếu</option>
                </select>
            </div>
            <div class="col-sm-4">
                <label for="genreId">Thể loại</label>
                <select class="form-control" id="genreId" name="genreId">
                    <option value="">Tất cả</option>
                    <?php foreach (is_array($genres['data']) ? $genres['data'] : [] as $genre): ?>
                        <option value="<?= \Frontend\e((string) $genre['id']) ?>" <?= $genreId === (string) $genre['id'] ? 'selected' : '' ?>><?= \Frontend\e((string) $genre['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label for="search">Tìm kiếm</label>
                <div class="input-group">
                    <input class="form-control" id="search" name="search" value="<?= \Frontend\e($search) ?>" placeholder="Tên phim">
                    <span class="input-group-btn"><button class="btn btn-primary" type="submit">Tìm</button></span>
                </div>
            </div>
        </div>
    </form>
    <?php if (!($movies['ok'] ?? false)): ?>
        <div class="alert alert-danger">Không tải được danh sách phim.</div>
    <?php elseif (($movies['data'] ?? []) === []): ?>
        <div class="empty-state"><h3>Không tìm thấy phim</h3><p>Hãy thay đổi bộ lọc hoặc từ khóa.</p></div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($movies['data'] as $movie): ?>
                <div class="col-sm-6 col-md-4">
                    <div class="panel panel-default">
                        <div class="panel-body">
                            <h3><?= \Frontend\e((string) $movie['title']) ?></h3>
                            <p class="text-muted"><?= \Frontend\e((string) ($movie['ageRating'] ?? '')) ?> · <?= \Frontend\e((string) ($movie['format'] ?? '')) ?></p>
                            <a class="btn btn-primary" href="/movie?id=<?= rawurlencode((string) $movie['id']) ?>">Chi tiết</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
