<?php

declare(strict_types=1);

use App\Services\DemoSeeder;
use App\Services\ProvinceSyncService;
use App\Support\Cli;
use App\Support\Database;
use App\Support\SchemaState;

$config = require __DIR__ . '/bootstrap.php';
$options = App\Support\Cli::options($argv);
if (!isset($options['apply'])) {
    Cli::line('Preview: không ghi dữ liệu. Chạy php bin/seed-mvp.php --env=base --apply.');
    exit(0);
}

try {
    $database = new Database($config['db'], $config['app']['env']);
    SchemaState::assertFrozen($database, $config['paths']['src'] . '/database');
    $catalog = ProvinceSyncService::fetchFromApi();
    $adminPassword = isset($options['admin-password'])
        ? (string) $options['admin-password']
        : bin2hex(random_bytes(18));
    if (strlen($adminPassword) < 12) {
        throw new RuntimeException('Mật khẩu admin demo phải có ít nhất 12 ký tự.');
    }

    $pdo = $database->pdo();
    $pdo->beginTransaction();
    try {
        (new ProvinceSyncService($pdo))->sync($catalog['data'], $catalog['source']);
        $counts = (new DemoSeeder($pdo, $adminPassword))->run();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $credentialPath = $config['logging']['dir'] . '/mvp-admin-bootstrap.txt';
    $credentialText = "Tài khoản admin demo: admin1@example.com\n"
        . "Mật khẩu: " . $adminPassword . "\n"
        . "Tệp bí mật này không được commit hoặc công khai.\n";
    if (file_put_contents($credentialPath, $credentialText, LOCK_EX) === false) {
        throw new RuntimeException('Đã seed dữ liệu nhưng không lưu được credential bootstrap an toàn.');
    }
    @chmod($credentialPath, 0600);

    Cli::line('Đã seed dữ liệu MVP idempotent trên Main.');
    Cli::line('Credential bootstrap nằm tại src/logs/mvp-admin-bootstrap.txt; tệp bị .gitignore loại trừ.');
    Cli::line('Số bản ghi chính: ' . json_encode($counts, JSON_UNESCAPED_UNICODE));
} catch (Throwable $exception) {
    Cli::error('Seed MVP dừng: ' . ($exception instanceof PDOException ? 'Lỗi PostgreSQL.' : $exception->getMessage()));
    exit(1);
}
