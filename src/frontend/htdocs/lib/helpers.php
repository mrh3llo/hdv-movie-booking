<?php

declare(strict_types=1);

namespace Frontend;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/');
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
    header('Location: ' . $path);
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
