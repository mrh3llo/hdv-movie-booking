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
    <?php if ($data === null): ?>
        <div class="alert alert-warning">Không tìm thấy sơ đồ ghế.</div>
    <?php else: ?>
        <h1>Chọn ghế</h1>
        <p class="lead"><?= \Frontend\e((string) $data['movie_title']) ?> — <?= \Frontend\e((string) $data['cinema_name']) ?></p>
        <form method="post" action="/seat-selection?screeningId=<?= rawurlencode($screeningId) ?>">
            <?= \Frontend\csrf_field() ?>
            <div class="panel panel-default">
                <div class="panel-body text-center">
                    <?php foreach (is_array($data['seats']) ? $data['seats'] : [] as $seat): ?>
                        <?php $disabled = $seat['status'] !== 'AVAILABLE'; ?>
                        <label class="seat-toggle <?= $disabled ? 'disabled' : '' ?>">
                            <input type="checkbox" name="seatIds[]" value="<?= \Frontend\e((string) $seat['seat_id']) ?>" <?= $disabled ? 'disabled' : '' ?>>
                            <?= \Frontend\e((string) $seat['row_label']) ?><?= \Frontend\e((string) $seat['seat_number']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="btn btn-primary btn-lg" type="submit">Giữ ghế và tạo đơn</button>
        </form>
    <?php endif; ?>
</div>
