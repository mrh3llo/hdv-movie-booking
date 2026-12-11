<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class ApiException extends RuntimeException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly mixed $details = null,
        public readonly array $headers = []
    ) {
        parent::__construct($message);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function notFound(string $message = 'Không tìm thấy tài nguyên.', mixed $details = null): self
    {
        return new self(404, 'NOT_FOUND', $message, $details);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function badRequest(string $message = 'Dữ liệu đầu vào không hợp lệ.', mixed $details = null): self
    {
        return new self(400, 'VALIDATION_ERROR', $message, $details);
    }

    public static function unauthenticated(string $message = 'Cần đăng nhập để tiếp tục.'): self
    {
        return new self(401, 'UNAUTHENTICATED', $message);
    }

    public static function forbidden(string $message = 'Bạn không có quyền thực hiện thao tác này.'): self
    {
        return new self(403, 'FORBIDDEN', $message);
    }

    public static function conflict(string $message = 'Dữ liệu đang xung đột với trạng thái hiện tại.', mixed $details = null): self
    {
        return new self(409, 'CONFLICT', $message, $details);
    }
}
