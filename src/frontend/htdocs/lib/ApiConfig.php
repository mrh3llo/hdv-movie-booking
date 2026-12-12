<?php

declare(strict_types=1);

namespace Frontend;

final class ApiConfig
{
    /**
     * @return array{url: string, error: string|null}
     */
    public static function load(string $documentRoot, ?string $environmentValue, string $environment): array
    {
        $apiBaseUrl = trim((string) $environmentValue);
        if ($apiBaseUrl === '') {
            $envPath = $documentRoot . DIRECTORY_SEPARATOR . '.env';
            if (!is_file($envPath)) {
                return self::invalid(
                    'Thiếu cấu hình API_BASE_URL. Hãy tạo tệp .env trong thư mục website với dòng API_BASE_URL=https://hdv-movie-booking.onrender.com.'
                );
            }
            if (!is_readable($envPath)) {
                return self::invalid('Không đọc được tệp .env trong thư mục website.');
            }

            $contents = file_get_contents($envPath);
            if ($contents === false) {
                return self::invalid('Không đọc được tệp .env trong thư mục website.');
            }

            $apiBaseUrl = trim(self::parse($contents)['API_BASE_URL'] ?? '');
            if ($apiBaseUrl === '') {
                return self::invalid('Tệp .env thiếu dòng API_BASE_URL=https://... .');
            }
        }

        $apiBaseUrl = rtrim(trim($apiBaseUrl, " \t\n\r\0\x0B\"'"), '/');
        $error = self::validationError($apiBaseUrl, $environment);
        if ($error !== null) {
            return self::invalid($error);
        }

        return ['url' => rtrim($apiBaseUrl, '/'), 'error' => null];
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $contents): array
    {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        $values = [];
        foreach (preg_split('/\r\n|\n|\r/', $contents) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $separator = strpos($line, '=');
            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));
            if ($key !== 'API_BASE_URL') {
                continue;
            }

            $value = trim(substr($line, $separator + 1));
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }
            $values[$key] = trim($value);
        }

        return $values;
    }

    public static function validationError(string $url, string $environment): ?string
    {
        $parts = parse_url($url);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
        $path = is_array($parts) ? (string) ($parts['path'] ?? '') : '';
        $localHttpAllowed = in_array($environment, ['local', 'test'], true)
            && in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);

        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || $host === ''
            || !in_array($scheme, ['https', 'http'], true)
            || $scheme !== 'https' && !$localHttpAllowed
            || !in_array($path, ['', '/'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return 'API_BASE_URL phải là URL HTTPS gốc của backend, không kèm đường dẫn /api hoặc /api/v1. Ví dụ: https://hdv-movie-booking.onrender.com.';
        }

        return null;
    }

    /**
     * @return array{url: string, error: string}
     */
    private static function invalid(string $message): array
    {
        return ['url' => '', 'error' => $message];
    }
}
