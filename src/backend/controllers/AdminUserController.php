<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Support\ApiException;
use App\Support\Request;
use App\Support\Response;

final class AdminUserController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function index(Request $request): Response
    {
        AuthMiddleware::requireRole(AuthMiddleware::requireUser($request, $this->auth), ['ADMIN']);
        $result = $this->auth->adminListUsers($request->query());

        return Response::data($result['items'], 200, $result['meta']);
    }

    public function show(Request $request, string $userId): Response
    {
        AuthMiddleware::requireRole(AuthMiddleware::requireUser($request, $this->auth), ['ADMIN']);

        return Response::data($this->auth->adminGetUser($userId));
    }

    public function update(Request $request, string $userId): Response
    {
        $context = AuthMiddleware::requireRole(AuthMiddleware::requireUser($request, $this->auth), ['ADMIN']);
        $body = $request->json();
        if ($body === []) {
            throw ApiException::badRequest('Nội dung cập nhật rỗng.');
        }

        return Response::data($this->auth->adminUpdateUser((string) $context['user']['id'], $userId, $body));
    }
}
