<?php

declare(strict_types=1);

use App\Support\Database;
use App\Support\SchemaState;

putenv('APP_ENV=test');
$_ENV['APP_ENV'] = 'test';
$_SERVER['APP_ENV'] = 'test';

$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$GLOBALS['test_config'] = $config;
$GLOBALS['test_config']['mail']['provider'] = 'fake';

if (getenv('RUN_MAIN_INTEGRATION') !== '1') {
    $GLOBALS['test_db_error'] = 'Chưa bật RUN_MAIN_INTEGRATION=1; unit không kết nối Main. Integration cần danh tính và schema đã freeze.';
    return;
}

try {
    $database = new Database($config['db'], 'test');
    $pdo = $database->pdo();
    SchemaState::assertFrozen($database, $config['paths']['src'] . '/database');

    $GLOBALS['test_pdo'] = $pdo;
} catch (Throwable $exception) {
    $GLOBALS['test_db_error'] = $exception->getMessage();
}
