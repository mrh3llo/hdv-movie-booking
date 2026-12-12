<?php

declare(strict_types=1);

use Frontend\ApiClient;

require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'ApiConfig.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'ApiClient.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'Session.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'helpers.php';

$settings = require __DIR__ . '/config/app.php';

date_default_timezone_set($settings['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', '0');

if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', '/' . trim((string) $settings['base_path'], '/'));
}
if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', $settings['base_url']);
}

$apiBaseUrl = $settings['api_base_url'];

return [
    'app' => [
        'name' => $settings['name'],
        'environment' => $settings['environment'],
        'timezone' => $settings['timezone'],
        'base_path' => APP_BASE_PATH === '/' ? '' : APP_BASE_PATH,
        'base_url' => APP_BASE_URL,
    ],
    'api' => [
        'base_url' => $apiBaseUrl,
        'client' => new ApiClient($apiBaseUrl, 75, $settings['api_configuration_error']),
    ],
];
