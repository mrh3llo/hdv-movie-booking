<?php

declare(strict_types=1);

namespace Frontend;

/**
 * Phiên website lưu Bearer token phía máy chủ. Token không bao giờ xuất hiện
 * trong HTML, URL hay localStorage.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);
        session_name('cinema_session');
        if (!@session_start()) {
            http_response_code(503);
            exit('Không tạo được phiên làm việc. Vui lòng thử lại sau.');
        }

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function csrfToken(): string
    {
        return (string) ($_SESSION['csrf_token'] ?? '');
    }

    public static function verifyCsrf(mixed $token): bool
    {
        return is_string($token)
            && $token !== ''
            && isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function token(): ?string
    {
        $token = $_SESSION['auth_token'] ?? null;

        return is_string($token) && $token !== '' ? $token : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'ADMIN';
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user, string $token): void
    {
        session_regenerate_id(true);
        $_SESSION['auth_token'] = $token;
        $_SESSION['user'] = $user;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function setUser(array $user): void
    {
        if (self::user() !== null) {
            $_SESSION['user'] = $user;
        }
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_token'], $_SESSION['user']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function takeFlashes(): array
    {
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);

        return is_array($flashes) ? $flashes : [];
    }

    public static function requireAuth(string $loginPath = '/login'): void
    {
        if (self::user() === null || self::token() === null) {
            self::flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
            $next = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            header('Location: ' . $loginPath . '?next=' . rawurlencode($next));
            exit;
        }
    }
}
