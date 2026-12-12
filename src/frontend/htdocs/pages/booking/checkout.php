<?php
use Frontend\Session;

$token = Session::token();
$bookingId = isset($_GET['bookingId']) ? (string) $_GET['bookingId'] : '';
if ($token === null) {
    \Frontend\redirect('/login');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $payment = $config['api']['client']->post('api/v1/bookings/' . rawurlencode($bookingId) . '/payment', [
        'idempotencyKey' => isset($_POST['idempotencyKey']) ? (string) $_POST['idempotencyKey'] : '',
    ], $token);
    if (!($payment['ok'] ?? false)) {
        Session::flash('error', (string) ($payment['error']['message'] ?? 'Thanh toán không thành công.'));
    } else {
        Session::flash('success', 'Thanh toán mô phỏng thành công. Vé điện tử đã được phát hành.');
    }
    \Frontend\redirect('/tickets');
}
?>
<div class="container page-content">
    <ol class="booking-stepper" aria-label="Tiến trình đặt vé">
        <li><span class="step-dot">1</span><br>Suất chiếu</li>
        <li><span class="step-dot">2</span><br>Ghế</li>
        <li class="is-active"><span class="step-dot">3</span><br>Thanh toán</li>
        <li><span class="step-dot">4</span><br>Vé</li>
    </ol>
    <h1>Thanh toán mô phỏng</h1>
    <div class="alert alert-info">Kết quả thanh toán do máy chủ quyết định. Không cần chuyển khoản hoặc nhập thẻ.</div>
    <?php $expiresAt = isset($_GET['holdExpiresAt']) ? (string) $_GET['holdExpiresAt'] : ''; ?>
    <?php if ($expiresAt !== ''): ?>
        <div class="alert alert-warning">Thời gian giữ ghế còn lại: <strong id="hold-countdown" data-expires-at="<?= \Frontend\e($expiresAt) ?>">--:--</strong></div>
    <?php endif; ?>
    <form method="post" action="<?= \Frontend\app_url('/checkout') ?>?bookingId=<?= rawurlencode($bookingId) ?>">
        <?= \Frontend\csrf_field() ?>
        <input type="hidden" name="idempotencyKey" value="demo-<?= bin2hex(random_bytes(8)) ?>">
        <button id="payment-submit" class="btn btn-success btn-lg" type="submit">Xác nhận thanh toán mô phỏng</button>
    </form>
</div>
