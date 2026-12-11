<?php

declare(strict_types=1);

use Frontend\ApiClient;

require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'ApiClient.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'Session.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'helpers.php';

$settings = require __DIR__ . '/config/app.php';

date_default_timezone_set($settings['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', '0');

$apiBaseUrl = $settings['api_base_url'];

return [
    'app' => [
        'name' => $settings['name'],
        'environment' => $settings['environment'],
        'timezone' => $settings['timezone'],
    ],
    'api' => [
        'base_url' => $apiBaseUrl,
        'client' => new ApiClient($apiBaseUrl, 6),
    ],
];
