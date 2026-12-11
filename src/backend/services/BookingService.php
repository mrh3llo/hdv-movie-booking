<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Mail\Mailer;
use App\Support\ApiException;
use App\Support\Logger;
use PDO;
use Throwable;

final class BookingService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Mailer $mailer,
        private readonly Logger $logger
    ) {
    }

    public function createHold(string $userId, array $input): array
    {
        $this->releaseExpiredState();
        $screeningId = trim((string) ($input['screeningId'] ?? ''));
        $seatIds = $input['seatIds'] ?? null;
        if ($screeningId === '' || !is_array($seatIds) || $seatIds === []) {
            throw ApiException::badRequest('Thiếu suất chiếu hoặc danh sách ghế.');
        }
        $seatIds = array_values(array_unique(array_map('strval', $seatIds)));
        if (count($seatIds) > 8) {
            throw ApiException::badRequest('Mỗi lượt đặt tối đa 8 ghế.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec(
                "UPDATE screening_seats SET status='AVAILABLE', hold_id=NULL, hold_expires_at=NULL, updated_at=now()
                 WHERE status='HELD' AND hold_expires_at <= now()"
            );

            $screening = $this->pdo->prepare(
                "SELECT id, status, starts_at FROM screenings WHERE id=:id FOR UPDATE"
            );
            $screening->execute(['id' => $screeningId]);
            $row = $screening->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || $row['status'] !== 'OPEN'
                || strtotime((string) $row['starts_at']) <= time()) {
                throw ApiException::conflict('Suất chiếu không còn mở bán.');
            }

            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $statement = $this->pdo->prepare(
                "SELECT ss.seat_id, ss.price, ss.status
                 FROM screening_seats ss
                 WHERE ss.screening_id=? AND ss.seat_id IN ({$placeholders})
                 FOR UPDATE"
            );
            $statement->execute(array_merge([$screeningId], $seatIds));
            $seats = $statement->fetchAll(PDO::FETCH_ASSOC);
            if (count($seats) !== count($seatIds)) {
                throw ApiException::badRequest('Một hoặc nhiều ghế không thuộc suất chiếu.');
            }
            foreach ($seats as $seat) {
                if ($seat['status'] !== 'AVAILABLE') {
                    throw ApiException::conflict('Một hoặc nhiều ghế đã được giữ hoặc đã bán.');
                }
            }

            $total = array_sum(array_map(static fn (array $seat): int => (int) $seat['price'], $seats));
            $expires = (new \DateTimeImmutable('+10 minutes'))->format('Y-m-d H:i:sP');
            $hold = $this->pdo->prepare(
                "INSERT INTO seat_holds(user_id, screening_id, status, total_amount, expires_at)
                 VALUES (:user_id,:screening_id,'ACTIVE',:total,:expires) RETURNING id"
            );
            $hold->execute([
                'user_id' => $userId,
                'screening_id' => $screeningId,
                'total' => $total,
                'expires' => $expires,
            ]);
            $holdId = (string) $hold->fetchColumn();

            foreach ($seats as $seat) {
                $this->pdo->prepare(
                    "INSERT INTO seat_hold_items(hold_id,seat_id,price) VALUES (:hold_id,:seat_id,:price)"
                )->execute(['hold_id' => $holdId, 'seat_id' => $seat['seat_id'], 'price' => (int) $seat['price']]);
                $this->pdo->prepare(
                    "UPDATE screening_seats SET status='HELD',hold_id=:hold_id,
                     hold_expires_at=:expires,updated_at=now()
                     WHERE screening_id=:screening_id AND seat_id=:seat_id"
                )->execute([
                    'hold_id' => $holdId,
                    'expires' => $expires,
                    'screening_id' => $screeningId,
                    'seat_id' => $seat['seat_id'],
                ]);
            }
            $this->pdo->commit();
            return [
                'holdId' => $holdId,
                'screeningId' => $screeningId,
                'seatIds' => $seatIds,
                'totalAmount' => $total,
                'expiresAt' => $expires,
            ];
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function createBooking(string $userId, array $input): array
    {
        $this->releaseExpiredState();
        $holdId = trim((string) ($input['holdId'] ?? ''));
        $contactName = trim((string) ($input['contactName'] ?? ''));
        $contactEmail = trim((string) ($input['contactEmail'] ?? ''));
        if ($holdId === '' || $contactName === '' || filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw ApiException::badRequest('Thông tin người nhận vé không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $hold = $this->pdo->prepare(
                "SELECT id,user_id,screening_id,status,total_amount,expires_at
                 FROM seat_holds WHERE id=:id FOR UPDATE"
            );
            $hold->execute(['id' => $holdId]);
            $row = $hold->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || $row['user_id'] !== $userId || $row['status'] !== 'ACTIVE'
                || strtotime((string) $row['expires_at']) <= time()) {
                throw ApiException::conflict('Lượt giữ ghế không còn hiệu lực.');
            }

            $existing = $this->pdo->prepare('SELECT id FROM bookings WHERE hold_id=:id');
            $existing->execute(['id' => $holdId]);
            if ($existing->fetchColumn() !== false) {
                throw ApiException::conflict('Đơn đã được tạo từ lượt giữ này.');
            }

            $code = 'BK-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
            $booking = $this->pdo->prepare(
                "INSERT INTO bookings(code,user_id,screening_id,hold_id,status,subtotal_amount,
                 discount_amount,total_amount,contact_name,contact_email,expires_at)
                 VALUES (:code,:user_id,:screening_id,:hold_id,'PENDING_PAYMENT',
                 :total,0,:total,:contact_name,:contact_email,:expires)
                 RETURNING id,code,total_amount"
            );
            $booking->execute([
                'code' => $code,
                'user_id' => $userId,
                'screening_id' => $row['screening_id'],
                'hold_id' => $holdId,
                'total' => (int) $row['total_amount'],
                'contact_name' => $contactName,
                'contact_email' => $contactEmail,
                'expires' => $row['expires_at'],
            ]);
            $created = $booking->fetch(PDO::FETCH_ASSOC);
            $bookingId = (string) $created['id'];

            $items = $this->pdo->prepare(
                'SELECT seat_id,price FROM seat_hold_items WHERE hold_id=:id ORDER BY seat_id'
            );
            $items->execute(['id' => $holdId]);
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $this->pdo->prepare(
                    'INSERT INTO booking_items(booking_id,screening_id,seat_id,price)
                     VALUES (:booking_id,:screening_id,:seat_id,:price)'
                )->execute([
                    'booking_id' => $bookingId,
                    'screening_id' => $row['screening_id'],
                    'seat_id' => $item['seat_id'],
                    'price' => (int) $item['price'],
                ]);
            }
            $this->pdo->commit();
            return [
                'id' => $bookingId,
                'code' => $created['code'],
                'status' => 'PENDING_PAYMENT',
                'totalAmount' => (int) $created['total_amount'],
                'expiresAt' => $row['expires_at'],
            ];
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function simulatePayment(string $userId, string $bookingId, array $input): array
    {
        $this->releaseExpiredState();
        $idempotencyKey = trim((string) ($input['idempotencyKey'] ?? ''));
        if ($idempotencyKey === '') {
            throw ApiException::badRequest('Thiếu khóa idempotency.');
        }

        $emailDeliveryId = null;
        $this->pdo->beginTransaction();
        try {
            $booking = $this->pdo->prepare(
                'SELECT id,code,user_id,screening_id,status,total_amount,contact_name,contact_email,hold_id
                 FROM bookings WHERE id=:id FOR UPDATE'
            );
            $booking->execute(['id' => $bookingId]);
            $row = $booking->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || $row['user_id'] !== $userId) {
                throw ApiException::notFound('Không tìm thấy đơn đặt vé.');
            }
            if ($row['status'] === 'CONFIRMED') {
                $this->pdo->commit();
                return $this->bookingSummary($bookingId);
            }
            if ($row['status'] !== 'PENDING_PAYMENT') {
                throw ApiException::conflict('Đơn không còn ở trạng thái chờ thanh toán.');
            }

            $payment = $this->pdo->prepare(
                'SELECT id,status FROM payments
                 WHERE booking_id=:booking_id AND idempotency_key=:key'
            );
            $payment->execute(['booking_id' => $bookingId, 'key' => $idempotencyKey]);
            $existingPayment = $payment->fetch(PDO::FETCH_ASSOC);
            if (is_array($existingPayment)) {
                $this->pdo->commit();
                return array_merge(
                    $this->bookingSummary($bookingId),
                    ['paymentStatus' => $existingPayment['status']]
                );
            }

            $outcome = $this->simulatedPaymentOutcome($idempotencyKey);
            $paymentInsert = $this->pdo->prepare(
                "INSERT INTO payments(booking_id,provider,provider_ref,idempotency_key,amount,currency,status,failure_code,completed_at)
                 VALUES (:booking_id,'SIMULATED',:provider_ref,:key,:amount,'VND',:status,:failure_code,
                 :completed_at)
                 RETURNING id"
            );
            $providerRef = 'SIM-' . strtoupper(bin2hex(random_bytes(8)));
            $paymentInsert->execute([
                'booking_id' => $bookingId,
                'provider_ref' => $providerRef,
                'key' => $idempotencyKey,
                'amount' => (int) $row['total_amount'],
                'status' => $outcome,
                'failure_code' => $outcome === 'FAILED' ? 'SIMULATED_DECLINE' : null,
                'completed_at' => in_array($outcome, ['SUCCESS', 'FAILED', 'EXPIRED'], true) ? gmdate('Y-m-d H:i:sP') : null,
            ]);

            if ($outcome !== 'SUCCESS') {
                if ($outcome === 'FAILED') {
                    $this->pdo->prepare(
                        "UPDATE bookings SET status='FAILED',updated_at=now() WHERE id=:id"
                    )->execute(['id' => $bookingId]);
                    $this->pdo->prepare(
                        "UPDATE seat_holds SET status='RELEASED' WHERE id=:id"
                    )->execute(['id' => $row['hold_id']]);
                    $this->pdo->prepare(
                        "UPDATE screening_seats SET status='AVAILABLE',hold_id=NULL,hold_expires_at=NULL,updated_at=now()
                         WHERE hold_id=:hold_id"
                    )->execute(['hold_id' => $row['hold_id']]);
                }
                $this->pdo->commit();
                return array_merge($this->bookingSummary($bookingId), ['paymentStatus' => $outcome]);
            }

            $this->pdo->prepare(
                "UPDATE bookings SET status='CONFIRMED',confirmed_at=now(),updated_at=now()
                 WHERE id=:id"
            )->execute(['id' => $bookingId]);
            $this->pdo->prepare(
                "UPDATE seat_holds SET status='CONSUMED' WHERE id=:id"
            )->execute(['id' => $row['hold_id']]);

            $items = $this->pdo->prepare(
                'SELECT id,screening_id,seat_id,price FROM booking_items WHERE booking_id=:id'
            );
            $items->execute(['id' => $bookingId]);
            $ticketCount = 0;
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $this->pdo->prepare(
                    "UPDATE screening_seats SET status='SOLD',hold_id=NULL,hold_expires_at=NULL,updated_at=now()
                     WHERE screening_id=:screening_id AND seat_id=:seat_id"
                )->execute(['screening_id' => $item['screening_id'], 'seat_id' => $item['seat_id']]);

                $ticketCode = 'TK-' . strtoupper(substr(bin2hex(random_bytes(8)), 0, 16));
                $ticketInsert = $this->pdo->prepare(
                    "INSERT INTO tickets(booking_id,booking_item_id,screening_id,seat_id,code,qr_payload,status,issued_at)
                     VALUES (:booking_id,:booking_item_id,:screening_id,:seat_id,:code,:qr,'ISSUED',now())
                     ON CONFLICT DO NOTHING
                     RETURNING id"
                );
                $ticketInsert->execute([
                    'booking_id' => $bookingId,
                    'booking_item_id' => $item['id'],
                    'screening_id' => $item['screening_id'],
                    'seat_id' => $item['seat_id'],
                    'code' => $ticketCode,
                    'qr' => $ticketCode,
                ]);
                if ($ticketInsert->fetchColumn() !== false) {
                    $ticketCount++;
                }
            }
            if ($ticketCount < 1) {
                throw ApiException::conflict('Không thể phát hành vé cho đơn này.');
            }

            $delivery = $this->pdo->prepare(
                "INSERT INTO email_deliveries(user_id,booking_id,ticket_id,template,recipient_email,status,attempts)
                 VALUES (:user_id,:booking_id,NULL,'booking-confirmation',:email,'PENDING',0)
                 RETURNING id"
            );
            $delivery->execute([
                'user_id' => $userId,
                'booking_id' => $bookingId,
                'email' => $row['contact_email'],
            ]);
            $emailDeliveryId = (string) $delivery->fetchColumn();
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        $deliveryResult = $this->sendConfirmation($bookingId, $emailDeliveryId);
        return $this->bookingSummary($bookingId, $deliveryResult);
    }

    public function history(string $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT b.id,b.code,b.status,b.total_amount,b.confirmed_at,b.created_at,
                    m.title AS movie_title,c.name AS cinema_name,s.starts_at
             FROM bookings b
             JOIN screenings s ON s.id=b.screening_id
             JOIN movies m ON m.id=s.movie_id
             JOIN auditoriums a ON a.id=s.auditorium_id
             JOIN cinemas c ON c.id=a.cinema_id
             WHERE b.user_id=:user_id ORDER BY b.created_at DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tickets(string $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id,t.code,t.status,t.issued_at,b.code AS booking_code,
                    m.title AS movie_title,c.name AS cinema_name,a.name AS auditorium_name,
                    sc.starts_at,se.row_label,se.seat_number
             FROM tickets t
             JOIN bookings b ON b.id=t.booking_id
             JOIN screenings sc ON sc.id=t.screening_id
             JOIN movies m ON m.id=sc.movie_id
             JOIN auditoriums a ON a.id=sc.auditorium_id
             JOIN cinemas c ON c.id=a.cinema_id
             JOIN seats se ON se.id=t.seat_id
             WHERE b.user_id=:user_id ORDER BY t.issued_at DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function sendConfirmation(string $bookingId, ?string $emailDeliveryId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT b.code,b.total_amount,b.contact_name,b.contact_email,
                    m.title AS movie_title,c.name AS cinema_name,a.name AS auditorium_name,s.starts_at
             FROM bookings b
             JOIN screenings s ON s.id=b.screening_id
             JOIN movies m ON m.id=s.movie_id
             JOIN auditoriums au ON au.id=s.auditorium_id
             JOIN cinemas c ON c.id=au.cinema_id
             JOIN auditoriums a ON a.id=s.auditorium_id
             WHERE b.id=:id'
        );
        $statement->execute(['id' => $bookingId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return ['status' => 'FAILED'];
        }
        $seats = $this->pdo->prepare(
            'SELECT se.row_label,se.seat_number FROM booking_items bi
             JOIN seats se ON se.id=bi.seat_id WHERE bi.booking_id=:id
             ORDER BY se.row_label,se.seat_number'
        );
        $seats->execute(['id' => $bookingId]);
        $seatNames = array_map(
            static fn (array $seat): string => $seat['row_label'] . $seat['seat_number'],
            $seats->fetchAll(PDO::FETCH_ASSOC)
        );
        $subject = 'Xác nhận vé xem phim - ' . $row['code'];
        $text = "Xin chào {$row['contact_name']},\n"
            . "Mã đơn: {$row['code']}\n"
            . "Phim: {$row['movie_title']}\n"
            . "Rạp: {$row['cinema_name']} - {$row['auditorium_name']}\n"
            . "Suất: {$row['starts_at']}\n"
            . 'Ghế: ' . implode(', ', $seatNames) . "\n"
            . 'Tổng tiền: ' . number_format((int) $row['total_amount'], 0, ',', '.') . " đ";

        try {
            $this->mailer->send((string) $row['contact_email'], $subject, nl2br($text), $text);
            if ($emailDeliveryId !== null) {
                $this->pdo->prepare(
                    "UPDATE email_deliveries SET status='SENT',attempts=attempts+1,sent_at=now(),last_error=NULL
                     WHERE id=:id"
                )->execute(['id' => $emailDeliveryId]);
            }
            return ['status' => 'SENT'];
        } catch (Throwable $exception) {
            $this->logger->error('ticket_email_failed', ['bookingId' => $bookingId]);
            if ($emailDeliveryId !== null) {
                $this->pdo->prepare(
                    "UPDATE email_deliveries SET status='FAILED',attempts=attempts+1,
                     last_error=:error WHERE id=:id"
                )->execute(['error' => $exception->getMessage(), 'id' => $emailDeliveryId]);
            }
            return ['status' => 'FAILED'];
        }
    }

    private function releaseExpiredState(): void
    {
        $started = false;
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
            $started = true;
        }
        try {
            $this->pdo->exec(
                "UPDATE screening_seats ss SET status='AVAILABLE',hold_id=NULL,hold_expires_at=NULL,updated_at=now()
                 WHERE ss.status='HELD' AND ss.hold_expires_at <= now()"
            );
            $this->pdo->exec(
                "UPDATE seat_holds SET status='EXPIRED'
                 WHERE status='ACTIVE' AND expires_at <= now()"
            );
            $this->pdo->exec(
                "UPDATE bookings SET status='EXPIRED',updated_at=now()
                 WHERE status='PENDING_PAYMENT' AND expires_at <= now()"
            );
            if ($started) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($started) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function simulatedPaymentOutcome(string $idempotencyKey): string
    {
        $digest = strtolower(hash('sha256', $idempotencyKey));
        $bucket = hexdec(substr($digest, 0, 1));
        if ($bucket === 0) {
            return 'FAILED';
        }
        if ($bucket === 1) {
            return 'PENDING';
        }
        return 'SUCCESS';
    }

    private function bookingSummary(string $bookingId, ?array $delivery = null): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id,code,status,total_amount,confirmed_at,created_at FROM bookings WHERE id=:id'
        );
        $statement->execute(['id' => $bookingId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy đơn đặt vé.');
        }
        $result = [
            'id' => $row['id'],
            'code' => $row['code'],
            'status' => $row['status'],
            'totalAmount' => (int) $row['total_amount'],
            'confirmedAt' => $row['confirmed_at'],
            'createdAt' => $row['created_at'],
        ];
        if ($delivery !== null) {
            $result['emailDelivery'] = $delivery;
        }
        return $result;
    }
}
