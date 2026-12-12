<?php

declare(strict_types=1);

// Chỉ có cấu hình công khai; không đặt mật khẩu, token hoặc OAuth tại đây.
$scriptName = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$scriptDirectory = is_string($scriptName) ? str_replace('\\', '/', dirname($scriptName)) : '';
$detectedBasePath = in_array($scriptDirectory, ['', '.', '/'], true) ? '' : rtrim($scriptDirectory, '/');
$configuredBasePath = getenv('APP_BASE_PATH');
$configuredBaseUrl = getenv('APP_BASE_URL');
$apiConfiguration = \Frontend\ApiConfig::load(
    dirname(__DIR__),
    getenv('API_BASE_URL') === false ? null : (string) getenv('API_BASE_URL'),
    (string) (getenv('APP_ENV') ?: 'production')
);

return [
    'name' => getenv('APP_NAME') ?: 'Cinema Booking',
    'environment' => getenv('APP_ENV') ?: 'production',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Ho_Chi_Minh',
    'base_path' => $configuredBasePath !== false ? (string) $configuredBasePath : $detectedBasePath,
    'base_url' => $configuredBaseUrl !== false ? rtrim((string) $configuredBaseUrl, '/') : '',
    'api_base_url' => $apiConfiguration['url'],
    'api_configuration_error' => $apiConfiguration['error'],
];
