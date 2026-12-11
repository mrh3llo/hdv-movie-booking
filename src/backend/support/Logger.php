<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Logger ghi JSON Lines, tự động che các khóa nhạy cảm.
 * Không bao giờ ghi Authorization, mật khẩu, token hay chuỗi kết nối.
 */
final class Logger
{
    private const LEVELS = [
        'debug' => 10,
        'info' => 20,
        'warning' => 30,
        'error' => 40,
    ];

    private const SENSITIVE_PARTS = [
        'password',
        'passwd',
        'token',
        'authorization',
        'secret',
        'api_key',
        'apikey',
        'cookie',
        'dsn',
        'connection_string',
    ];

    private readonly int $threshold;

    public function __construct(
        private readonly string $directory,
        string $level = 'info'
    ) {
        $this->threshold = self::LEVELS[strtolower($level)] ?? self::LEVELS['info'];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $message, array $context = []): void
    {
        $level = strtolower($level);
        $priority = self::LEVELS[$level] ?? self::LEVELS['info'];
        if ($priority < $this->threshold) {
            return;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $record = [
            'ts' => $now->format('Y-m-d\TH:i:s.v\Z'),
            'level' => $level,
            'message' => $message,
            'context' => self::redact($context),
        ];

        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($line === false) {
            $line = '{"level":"error","message":"log_encode_failed"}';
        }

        try {
            if (!is_dir($this->directory)) {
                @mkdir($this->directory, 0775, true);
            }
            $file = $this->directory . DIRECTORY_SEPARATOR . 'app-' . $now->format('Y-m-d') . '.log';
            @file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // Không để lỗi ghi log làm hỏng phản hồi API.
            error_log('cinema-api: cannot write log file');
        }
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function redact(array $context): array
    {
        $result = [];
        foreach ($context as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (self::isSensitive($normalizedKey)) {
                $result[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $result[$key] = self::redact($value);
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private static function isSensitive(string $key): bool
    {
        foreach (self::SENSITIVE_PARTS as $part) {
            if (str_contains($key, $part)) {
                return true;
            }
        }

        return false;
    }
}
