<?php

declare(strict_types=1);

namespace Frontend;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = '/', bool $absolute = false): string
{
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) === 1 || str_starts_with($path, '//')) {
        return $path;
    }

    $basePath = defined('APP_BASE_PATH') ? APP_BASE_PATH : '';
    $basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
    $path = '/' . ltrim($path, '/');

    if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
        $localUrl = $path;
    } else {
        $localUrl = $basePath . $path;
    }

    if (!$absolute) {
        return $localUrl;
    }

    $baseUrl = defined('APP_BASE_URL') ? rtrim(APP_BASE_URL, '/') : '';
    if ($baseUrl === '') {
        return $localUrl;
    }

    $baseUrlPath = (string) parse_url($baseUrl, PHP_URL_PATH);
    if ($baseUrlPath !== '' && ($path === $baseUrlPath || str_starts_with($path, rtrim($baseUrlPath, '/') . '/'))) {
        return $baseUrl . substr($path, strlen(rtrim($baseUrlPath, '/')));
    }

    return $baseUrl . $path;
}

function asset_url(string $path): string
{
    return app_url('/assets/' . ltrim($path, '/'));
}

function asset(string $path): string
{
    return asset_url($path);
}

/**
 * Tạo URL cùng origin cho endpoint proxy API của website.
 *
 * @param array<string, scalar|null> $query
 */
function api_proxy_url(string $path, array $query = []): string
{
    $query = ['path' => ltrim($path, '/')] + $query;

    return app_url('/api.php') . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

/**
 * Chỉ chấp nhận URL poster HTTPS hợp lệ; còn lại trả ảnh dự phòng cục bộ.
 */
function poster_url(?string $url): string
{
    if (is_string($url) && filter_var($url, FILTER_VALIDATE_URL) !== false) {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme === 'https') {
            return $url;
        }
    }

    return asset('img/poster-fallback.svg');
}

function format_money(int|float|string|null $amount): string
{
    if (is_string($amount) && !is_numeric($amount)) {
        return '—';
    }

    return number_format((float) $amount, 0, ',', '.') . ' ₫';
}

function format_datetime(?string $iso): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }

    try {
        $date = new \DateTimeImmutable($iso);
    } catch (\Throwable) {
        return '—';
    }

    return $date
        ->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))
        ->format('d/m/Y H:i');
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Chỉ cho phép đường dẫn nội bộ khi chuyển trang sau đăng nhập.
 */
function safe_next(mixed $next, string $default = '/profile'): string
{
    if (!is_string($next) || $next === '' || $next[0] !== '/' || str_starts_with($next, '//')
        || preg_match('/[\\\\\x00-\x20]/', rawurldecode($next)) === 1) {
        return $default;
    }

    return $next;
}

function api_error_message(array $result, string $fallback = 'Không thực hiện được yêu cầu.'): string
{
    $message = $result['error']['message'] ?? null;

    return is_string($message) && $message !== '' ? $message : $fallback;
}

/**
 * @return array<string, string>
 */
function api_field_errors(array $result): array
{
    $errors = [];
    $details = $result['error']['details'] ?? null;
    if (is_array($details)) {
        foreach ($details as $detail) {
            if (is_array($detail) && isset($detail['field'], $detail['message'])) {
                $errors[(string) $detail['field']] = (string) $detail['message'];
            }
        }
    }

    return $errors;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Session::csrfToken()) . '">';
}
