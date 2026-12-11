<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Support\ApiException;
use App\Support\Request;
use App\Support\Response;

final class ProfileController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function show(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);

        return Response::data($this->auth->profile((string) $context['user']['id']));
    }

    public function update(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        $result = $this->auth->updateProfile((string) $context['user']['id'], $request->json());

        return Response::data($result['user'], 200, [
            'emailVerificationSent' => $result['emailVerificationSent'],
        ]);
    }

    public function changePassword(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        $body = $request->json();
        $current = $body['currentPassword'] ?? null;
        $new = $body['newPassword'] ?? null;
        if (!is_string($current) || !is_string($new)) {
            throw ApiException::badRequest('Cần cung cấp mật khẩu hiện tại và mật khẩu mới.');
        }

        $this->auth->changePassword((string) $context['user']['id'], $context['tokenHash'], $current, $new);

        return Response::noContent();
    }
}
