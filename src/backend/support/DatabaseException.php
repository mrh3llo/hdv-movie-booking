<?php

declare(strict_types=1);

namespace App\Support;

use PDOException;
use RuntimeException;
use Throwable;

final class DatabaseException extends RuntimeException
{
    public const CONFIG_MISSING = 'DB_CONFIG_MISSING';
    public const CONFIG_INVALID = 'DB_CONFIG_INVALID';
    public const DRIVER_MISSING = 'DB_DRIVER_MISSING';
    public const DNS_FAILURE = 'DB_DNS_FAILURE';
    public const CONNECTION_TIMEOUT = 'DB_CONNECTION_TIMEOUT';
    public const AUTH_FAILED = 'DB_AUTH_FAILED';
    public const TLS_FAILURE = 'DB_TLS_FAILURE';
    public const CONNECTION_FAILED = 'DB_CONNECTION_FAILED';
    public const QUERY_FAILED = 'DB_QUERY_FAILED';

    /**
     * @param array<string, mixed> $diagnostic
     */
    public function __construct(
        public readonly string $category,
        string $message,
        private readonly array $diagnostic = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * @return array<string, mixed>
     */
    public function diagnosticContext(): array
    {
        $previous = $this->getPrevious();

        return array_merge([
            'category' => $this->category,
            'originalExceptionClass' => $previous === null ? self::class : $previous::class,
        ], $this->diagnostic);
    }

    public static function fromPdoException(PDOException $exception, bool $connectionFailure): self
    {
        $sqlState = self::sqlState($exception);
        $message = strtolower($exception->getMessage());

        if (!$connectionFailure) {
            $category = self::QUERY_FAILED;
        } elseif (preg_match('/resolve|translate host|name resolution|could not resolve|no such host|unknown host|getaddrinfo/i', $message) === 1) {
            $category = self::DNS_FAILURE;
        } elseif (preg_match('/timeout|timed out|time-out/i', $message) === 1) {
            $category = self::CONNECTION_TIMEOUT;
        } elseif (preg_match('/certificate|ssl|tls/i', $message) === 1) {
            $category = self::TLS_FAILURE;
        } elseif (preg_match('/password authentication|authentication failed|invalid password/i', $message) === 1) {
            $category = self::AUTH_FAILED;
        } else {
            $category = self::CONNECTION_FAILED;
        }

        $diagnostic = ['originalExceptionClass' => $exception::class];
        if ($sqlState !== null) {
            $diagnostic['sqlState'] = $sqlState;
        }

        return new self(
            $category,
            $connectionFailure ? 'Không thể kết nối PostgreSQL.' : 'Truy vấn PostgreSQL thất bại.',
            $diagnostic,
            $exception
        );
    }

    private static function sqlState(PDOException $exception): ?string
    {
        $sqlState = is_array($exception->errorInfo ?? null)
            ? ($exception->errorInfo[0] ?? null)
            : $exception->getCode();

        return is_string($sqlState) && preg_match('/^[0-9A-Z]{5}$/', $sqlState) === 1
            ? $sqlState
            : null;
    }
}
