<?php

declare(strict_types=1);

use App\Support\Cli;
use App\Support\Database;

$config = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
$options = Cli::options($argv);

$displayHost = str_contains(strtolower((string) $config['db']['host']), 'supabase')
    ? 'Supabase (đã ẩn)'
    : (string) $config['db']['host'];

Cli::line('Môi trường: ' . $config['app']['env']);
Cli::line('Host: ' . $displayHost);
Cli::line('Database: ' . $config['db']['database']);
Cli::line('SSL mode: ' . $config['db']['sslmode']);

try {
    $database = new Database($config['db'], $config['app']['env']);
    $info = $database->check();
    $pdo = $database->pdo();

    $tableCount = (int) $pdo->query(
        "SELECT count(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'"
    )->fetchColumn();

    $migrationVersion = null;
    try {
        $migrationVersion = $pdo->query('SELECT max(version) FROM schema_migrations')->fetchColumn();
    } catch (Throwable) {
        $migrationVersion = null;
    }

    Cli::line('Kết nối: OK');
    Cli::line('SSL thực tế: ' . ($info['ssl'] ? 'có' : 'không'));
    Cli::line('PostgreSQL: ' . $info['server_version']);
    Cli::line('Giờ máy chủ (UTC): ' . $info['server_time']);
    Cli::line('Số bảng public: ' . $tableCount);
    Cli::line('Migration mới nhất: ' . (is_string($migrationVersion) && $migrationVersion !== '' ? $migrationVersion : 'chưa có'));

    exit(0);
} catch (Throwable $exception) {
    Cli::error('Kết nối: FAILED - ' . $exception::class);
    Cli::error($exception->getMessage());
    exit(1);
}
