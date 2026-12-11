<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Support\ApiException;
use App\Support\Request;

final class AuthMiddleware
{
    /**
     * @return array{user: array<string, mixed>, tokenHash: string}
     */
    public static function requireUser(Request $request, AuthService $auth): array
    {
        $header = $request->header('authorization') ?? '';
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            throw ApiException::unauthenticated('Thông tin đăng nhập không hợp lệ hoặc phiên đã hết hạn.');
        }

        $context = $auth->authenticate($matches[1]);
        if ($context === null) {
            throw ApiException::unauthenticated('Thông tin đăng nhập không hợp lệ hoặc phiên đã hết hạn.');
        }

        return $context;
    }

    /**
     * @param array{user: array<string, mixed>, tokenHash: string} $context
     * @param list<string> $roles
     * @return array{user: array<string, mixed>, tokenHash: string}
     */
    public static function requireRole(array $context, array $roles): array
    {
        if (!in_array((string) $context['user']['role'], $roles, true)) {
            throw ApiException::forbidden();
        }

        return $context;
    }

    public static function requireCinema(array $context, string $cinemaId): array
    {
        self::requireRole($context, ['ADMIN', 'STAFF']);
        if ($context['user']['role'] !== 'ADMIN'
            && ($context['user']['cinema_id'] ?? null) !== $cinemaId) {
            throw ApiException::forbidden();
        }
        return $context;
    }
}
