<?php
use Frontend\Session;

$token = Session::token();
$screeningId = isset($_GET['screeningId']) ? (string) $_GET['screeningId'] : '';
if ($token === null) {
    Session::flash('warning', 'Vui lòng đăng nhập để giữ ghế.');
    \Frontend\redirect('/login?next=' . rawurlencode('/seat-selection?screeningId=' . $screeningId));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $seatIds = isset($_POST['seatIds']) && is_array($_POST['seatIds']) ? array_values($_POST['seatIds']) : [];
    $hold = $config['api']['client']->post('api/v1/seat-holds', [
        'screeningId' => $screeningId,
        'seatIds' => $seatIds,
    ], $token);
    if (!($hold['ok'] ?? false)) {
        Session::flash('error', (string) ($hold['error']['message'] ?? 'Không thể giữ ghế.'));
        \Frontend\redirect('/seat-selection?screeningId=' . rawurlencode($screeningId));
    }

    $holdData = is_array($hold['data']) ? $hold['data'] : [];
    $booking = $config['api']['client']->post('api/v1/bookings', [
        'holdId' => $holdData['holdId'] ?? '',
        'contactName' => (string) (Session::user()['fullName'] ?? ''),
        'contactEmail' => (string) (Session::user()['email'] ?? ''),
    ], $token);
    if (!($booking['ok'] ?? false)) {
        Session::flash('error', (string) ($booking['error']['message'] ?? 'Không thể tạo đơn.'));
        \Frontend\redirect('/seat-selection?screeningId=' . rawurlencode($screeningId));
    }
    $bookingData = is_array($booking['data']) ? $booking['data'] : [];
    \Frontend\redirect('/checkout?bookingId=' . rawurlencode((string) $bookingData['id']) .
        '&holdExpiresAt=' . rawurlencode((string) ($bookingData['expiresAt'] ?? '')));
}

$screening = $screeningId !== ''
    ? $config['api']['client']->get('api/v1/screenings/' . rawurlencode($screeningId) . '/seats')
    : null;
$data = is_array($screening['data'] ?? null) ? $screening['data'] : null;
?>
<div class="container page-content">
    <ol class="booking-stepper" aria-label="Tiến trình đặt vé">
        <li class="is-active"><span class="step-dot">1</span><br>Suất chiếu</li>
        <li class="is-active"><span class="step-dot">2</span><br>Ghế</li>
        <li><span class="step-dot">3</span><br>Thanh toán</li>
        <li><span class="step-dot">4</span><br>Vé</li>
    </ol>
    <?php if ($data === null): ?>
        <div class="alert alert-warning">Không tìm thấy sơ đồ ghế.</div>
    <?php else: ?>
        <h1>Chọn ghế</h1>
        <p class="lead"><?= \Frontend\e((string) $data['movie_title']) ?> — <?= \Frontend\e((string) $data['cinema_name']) ?></p>
        <form method="post" action="<?= \Frontend\app_url('/seat-selection') ?>?screeningId=<?= rawurlencode($screeningId) ?>">
            <?= \Frontend\csrf_field() ?>
            <div class="seat-map" aria-label="Sơ đồ ghế">
                <div class="cinema-screen">Màn hình</div>
                <?php
                $rows = [];
                foreach (is_array($data['seats']) ? $data['seats'] : [] as $seat) {
                    $rows[(string) $seat['row_label']][] = $seat;
                }
                ksort($rows);
                ?>
                <?php foreach ($rows as $rowLabel => $rowSeats): ?>
                    <div class="seat-row">
                        <span class="seat-row-label" aria-hidden="true"><?= \Frontend\e($rowLabel) ?></span>
                        <?php foreach ($rowSeats as $seat): ?>
                            <?php
                            $status = strtolower((string) $seat['status']);
                            $seatType = strtolower((string) ($seat['seat_type'] ?? 'standard'));
                            $typeClass = str_contains($seatType, 'vip') ? 'is-vip' : (str_contains($seatType, 'couple') ? 'is-couple' : '');
                            $stateClass = $status === 'held' ? 'is-held' : ($status === 'sold' ? 'is-sold' : ($status === 'blocked' ? 'is-unavailable' : ''));
                            $disabled = $status !== 'available';
                            ?>
                            <label class="seat-toggle <?= $typeClass ?> <?= $stateClass ?> <?= $disabled ? 'disabled' : '' ?>" data-price="<?= (int) $seat['price'] ?>" data-seat="<?= \Frontend\e((string) $seat['row_label']) ?><?= \Frontend\e((string) $seat['seat_number']) ?>">
                                <input type="checkbox" name="seatIds[]" value="<?= \Frontend\e((string) $seat['seat_id']) ?>" <?= $disabled ? 'disabled' : '' ?>>
                                <span><?= \Frontend\e((string) $seat['seat_number']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="seat-legend" aria-label="Chú giải trạng thái ghế">
                <span class="seat-legend__item"><span class="seat-key is-standard"></span>Thường</span>
                <span class="seat-legend__item"><span class="seat-key is-vip"></span>VIP</span>
                <span class="seat-legend__item"><span class="seat-key is-couple"></span>Ghế đôi</span>
                <span class="seat-legend__item"><span class="seat-key is-selected"></span>Đang chọn</span>
                <span class="seat-legend__item"><span class="seat-key is-held"></span>Đang giữ</span>
                <span class="seat-legend__item"><span class="seat-key is-sold"></span>Đã bán</span>
            </div>
            <div class="booking-summary">
                <h2>Tóm tắt lựa chọn</h2>
                <p>Ghế đã chọn: <strong id="selected-seats">Chưa chọn</strong></p>
                <p>Tạm tính: <strong id="selected-total">0 ₫</strong></p>
                <p class="text-muted">Tối đa 8 ghế. Giá chính thức được trả từ API.</p>
            </div>
            <div class="text-right">
                <button id="hold-submit" type="submit" class="btn btn-primary btn-lg" data-loading>Giữ ghế và tiếp tục</button>
            </div>
        </form>
    <?php endif; ?>
</div>
