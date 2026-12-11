<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Đọc tệp .env đơn giản, không phụ thuộc thư viện ngoài.
 *
 * Thứ tự ưu tiên:
 *   1. Biến môi trường thật của tiến trình (getenv) luôn thắng.
 *   2. Tệp .env.<profile> ghi đè .env.
 *   3. Tệp .env.
 *
 * Profile mặc định lấy từ APP_ENV. Profile "base" bỏ qua tệp ghi đè.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    private static bool $loaded = false;

    public static function load(string $basePath, ?string $profile = null): void
    {
        if (self::$loaded) {
            return;
        }

        $values = self::parseFile($basePath . DIRECTORY_SEPARATOR . '.env');

        $environment = getenv('APP_ENV');
        if ($environment === false || $environment === '') {
            $environment = $values['APP_ENV'] ?? 'local';
        }

        $profile ??= $environment;

        // Main là nguồn kết nối duy nhất; bỏ các lớp phủ Docker/local/test cũ.
        if ($profile !== '' && !in_array($profile, ['base', 'local', 'test'], true)) {
            foreach (self::parseFile($basePath . DIRECTORY_SEPARATOR . '.env.' . $profile) as $key => $value) {
                $values[$key] = $value;
            }
        }

        // Biến môi trường thật có quyền cao nhất.
        foreach (array_keys($values) as $key) {
            $real = getenv($key);
            if ($real !== false) {
                $values[$key] = $real;
            }
        }

        self::$values = $values;
        self::$loaded = true;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $real = getenv($key);
        $value = $real === false ? (self::$values[$key] ?? null) : $real;

        return $value === null || $value === '' ? $default : $value;
    }

    /**
     * Trả nguyên giá trị, kể cả chuỗi rỗng (dùng cho mật khẩu có thể để trống).
     */
    public static function raw(string $key, ?string $default = null): ?string
    {
        $real = getenv($key);
        return $real === false ? (self::$values[$key] ?? $default) : $real;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $parsed ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);
        if ($value === null || !is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::$values;
    }

    /**
     * @return array<string, string>
     */
    public static function parseFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return [];
        }

        $result = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $position = strpos($line, '=');
            if ($position === false) {
                continue;
            }

            $key = trim(substr($line, 0, $position));
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
                continue;
            }

            $value = trim(substr($line, $position + 1));
            $length = strlen($value);
            if ($length >= 2) {
                $first = $value[0];
                $last = $value[$length - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
