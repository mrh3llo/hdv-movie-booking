<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Support\Request;
use App\Support\Response;
use PDO;

final class AdminBookingController
{
    public function __construct(private readonly PDO $pdo, private readonly AuthService $auth)
    {
    }

    public function bookings(Request $request): Response
    {
        $this->admin($request);
        $status = $request->queryParam('status');
        $where = '';
        $params = [];
        if (is_string($status) && $status !== '') {
            $where = ' WHERE b.status=:status';
            $params['status'] = $status;
        }
        $statement = $this->pdo->prepare(
            'SELECT b.id,b.code,b.status,b.subtotal_amount,b.total_amount,b.contact_name,b.contact_email,
                    b.created_at,u.email AS user_email,m.title AS movie_title,s.starts_at
             FROM bookings b JOIN users u ON u.id=b.user_id
             JOIN screenings s ON s.id=b.screening_id JOIN movies m ON m.id=s.movie_id'
            . $where . ' ORDER BY b.created_at DESC LIMIT 100'
        );
        $statement->execute($params);
        return Response::data($statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function tickets(Request $request): Response
    {
        $this->admin($request);
        $statement = $this->pdo->query(
            'SELECT t.id,t.code,t.status,t.issued_at,b.code AS booking_code,
                    se.row_label,se.seat_number,m.title AS movie_title
             FROM tickets t JOIN bookings b ON b.id=t.booking_id
             JOIN screening_seats ss ON ss.screening_id=t.screening_id AND ss.seat_id=t.seat_id
             JOIN seats se ON se.id=t.seat_id
             JOIN screenings s ON s.id=t.screening_id JOIN movies m ON m.id=s.movie_id
             ORDER BY t.issued_at DESC LIMIT 100'
        );
        return Response::data($statement->fetchAll(PDO::FETCH_ASSOC));
    }

    private function admin(Request $request): void
    {
        AuthMiddleware::requireRole(AuthMiddleware::requireUser($request, $this->auth), ['ADMIN', 'STAFF']);
    }
}
