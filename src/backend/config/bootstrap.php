<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$basePath = dirname(__DIR__);

$autoload = $basePath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    // Fallback tối giản khi chưa chạy composer install.
    spl_autoload_register(static function (string $class) use ($basePath): void {
        $prefixes = [
            'App\\Config\\' => DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR,
            'App\\Controllers\\' => DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR,
            'App\\Middleware\\' => DIRECTORY_SEPARATOR . 'middleware' . DIRECTORY_SEPARATOR,
            'App\\Repositories\\' => DIRECTORY_SEPARATOR . 'repositories' . DIRECTORY_SEPARATOR,
            'App\\Routes\\' => DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR,
            'App\\Services\\' => DIRECTORY_SEPARATOR . 'services' . DIRECTORY_SEPARATOR,
            'App\\Support\\' => DIRECTORY_SEPARATOR . 'support' . DIRECTORY_SEPARATOR,
        ];

        foreach ($prefixes as $prefix => $directory) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $file = $basePath . $directory . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
            if (is_file($file)) {
                require $file;

                return;
            }
        }
    });
}

$config = require $basePath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

date_default_timezone_set($config['app']['timezone']);

return $config;
