<?php

declare(strict_types=1);

// Đặt APP_ENV từ --env=... trước khi nạp cấu hình, để chọn đúng .env.<profile>.
foreach (array_slice($argv ?? [], 1) as $argument) {
    if (str_starts_with($argument, '--env=')) {
        $environment = substr($argument, 6);
        if ($environment !== '') {
            putenv('APP_ENV=' . $environment);
            $_ENV['APP_ENV'] = $environment;
            $_SERVER['APP_ENV'] = $environment;
        }
        break;
    }
}

$basePath = dirname(__DIR__);
$autoload = $basePath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (is_file($autoload)) {
    require $autoload;
}

return require $basePath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'bootstrap.php';
