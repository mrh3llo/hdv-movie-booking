<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Services\BookingService;
use App\Support\Request;
use App\Support\Response;

final class BookingController
{
    public function __construct(
        private readonly BookingService $booking,
        private readonly AuthService $auth
    ) {
    }

    public function hold(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        AuthMiddleware::requireRole($context, ['CUSTOMER', 'STAFF', 'ADMIN']);
        return Response::data($this->booking->createHold((string) $context['user']['id'], $request->json()), 201);
    }

    public function create(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        AuthMiddleware::requireRole($context, ['CUSTOMER', 'STAFF', 'ADMIN']);
        return Response::data($this->booking->createBooking((string) $context['user']['id'], $request->json()), 201);
    }

    public function payment(Request $request, array $params): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        AuthMiddleware::requireRole($context, ['CUSTOMER', 'STAFF', 'ADMIN']);
        $result = $this->booking->simulatePayment(
            (string) $context['user']['id'],
            (string) ($params['id'] ?? ''),
            $request->json()
        );
        return Response::data($result);
    }

    public function history(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        return Response::data($this->booking->history((string) $context['user']['id']));
    }

    public function tickets(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        return Response::data($this->booking->tickets((string) $context['user']['id']));
    }
}
